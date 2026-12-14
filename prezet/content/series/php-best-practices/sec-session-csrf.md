---
title: "Session, Cookie và CSRF – Bảo vệ trạng thái đăng nhập trên web"
excerpt: "Thiết kế session PHP an toàn qua cookie flags, session fixation, CSRF token, SameSite và ranh giới xác thực; kèm checklist triển khai và failure modes."
category: PHP Best Practices
date: 2025-09-29
order: 16
image: /prezet/img/ogimages/series-php-best-practices-sec-session-csrf.webp
---

HTTP không giữ trạng thái giữa các request. Ứng dụng web thường dùng cookie chứa session identifier (SID); server dùng SID để tra session data. SID vì thế là bearer credential: ai sở hữu SID có thể được xem như người dùng cho tới khi session hết hạn hoặc bị thu hồi.

Thiết kế session an toàn cần đồng thời bảo vệ tính bí mật của SID, chống fixation và replay, giới hạn thời gian sử dụng, chống request giả mạo từ origin khác, và kiểm soát nơi lưu session. `HttpOnly` hay CSRF token riêng lẻ không giải quyết tất cả các rủi ro này.

## 1. Thiết lập cookie trước khi bắt đầu session

Cấu hình phải được áp dụng trước `session_start()`. Production nên chạy HTTPS toàn bộ; `Secure` chỉ gửi cookie qua HTTPS, `HttpOnly` ngăn JavaScript đọc cookie, còn `SameSite` hạn chế cookie được gửi trong một số cross-site request.

```php
session_name('__Host-app_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',       // __Host- yêu cầu không có Domain
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Lax',
]);

if (!session_start()) {
    throw new RuntimeException('Could not start session');
}
```

Prefix `__Host-` được browser áp dụng khi cookie có `Secure`, `Path=/` và không có `Domain`; nó giúp ngăn một số kiểu cookie tossing từ subdomain. Chỉ dùng khi deployment đáp ứng đúng điều kiện. Nếu hệ thống cần cross-site cookie, thường phải dùng `SameSite=None; Secure` và thiết kế CSRF defense rõ ràng.

Không dựa vào giá trị mặc định của PHP hoặc browser. Kiểm tra header `Set-Cookie` thật trên môi trường production, gồm domain, path, flags, expiry và hành vi sau proxy/TLS termination. Nếu TLS kết thúc tại load balancer, cấu hình ứng dụng/proxy phải xác định HTTPS một cách đáng tin cậy; không tin `X-Forwarded-Proto` từ client tùy ý.

## 2. Chống session fixation và quản lý vòng đời

Trước khi xác thực, attacker có thể cố khiến nạn nhân dùng một SID attacker biết. Sau khi xác thực thành công hoặc nâng quyền, rotate SID:

```php
if (!password_verify($password, $storedHash)) {
    throw new AuthenticationFailed();
}

if (!session_regenerate_id(true)) {
    throw new RuntimeException('Could not rotate session id');
}

$_SESSION['user_id'] = $user->id;
$_SESSION['authenticated_at'] = time();
```

Chỉ ghi trạng thái đã đăng nhập sau khi rotate thành công. Rotate SID khi login, đổi quyền/tenant hoặc thực hiện step-up authentication; logout phải xóa dữ liệu session phía server và gửi cookie hết hạn với cùng path/domain/flags. `session_destroy()` không tự xóa cookie trên browser.

Session cần idle timeout và absolute lifetime được kiểm tra ở server. Cookie `lifetime=0` chỉ có nghĩa cookie theo phiên browser; nó không đặt expiry cho record phía server và không đảm bảo session bị thu hồi. Cập nhật `last_activity` có thể gây ghi session mỗi request và race giữa các tab; chọn tần suất, locking và semantics theo mức rủi ro. Với thay đổi mật khẩu, khóa tài khoản hoặc thu hồi toàn bộ thiết bị, lưu session version/revocation state ngoài session để invalidation có hiệu lực xuyên nhiều worker.

Tránh session fixation qua URL (`session.use_trans_sid=0`), bật strict mode (`session.use_strict_mode=1`) và dùng storage/session handler có access control, TTL và hành vi locking được hiểu rõ. Trong hệ thống nhiều instance, local file session thường không chia sẻ giữa nodes; cần shared backend hoặc sticky routing có chủ đích, đồng thời xét encryption-at-rest, network boundary, availability và eviction.

## 3. CSRF: browser tự gửi credential thay người dùng

Cross-Site Request Forgery xảy ra khi browser gửi request tới ứng dụng cùng cookie đăng nhập trong lúc người dùng đang authenticated, nhưng request được khởi tạo từ site khác. Attacker thường không cần đọc response; họ chỉ cần khiến nạn nhân gửi một hành động có side effect.

Mọi thao tác thay đổi trạng thái phải dùng method không an toàn như `POST`, `PUT`, `PATCH`, `DELETE`; `GET` phải idempotent và không gây thay đổi nghiệp vụ. Kiểm tra quyền truy cập vẫn bắt buộc: CSRF token xác nhận request có bằng chứng do ứng dụng phát, không chứng minh người dùng có quyền sửa resource.

### Synchronizer token cho ứng dụng dùng server-side session

Sinh token bằng CSPRNG, gắn vào session và so sánh constant-time. Token phải được gửi trong hidden field hoặc custom request header, không đặt trong URL, log, analytics hay referer.

```php
function csrfToken(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function assertValidCsrfToken(?string $submitted): void
{
    $expected = $_SESSION['csrf_token'] ?? null;
    if (!is_string($expected) || !is_string($submitted)
        || !hash_equals($expected, $submitted)) {
        http_response_code(419);
        throw new RuntimeException('Invalid CSRF token');
    }
}
```

Render token trong form và kiểm tra trước khi thực thi side effect. Token per-session thường cân bằng tốt giữa khả năng dùng nhiều tab và độ đơn giản; token per-request có thể làm hỏng back button, tab song song và retry nếu không có thiết kế hỗ trợ. Sau khi rotate session hoặc hoàn tất login, bảo đảm token thuộc đúng session mới.

### API và cookie authentication

API dùng bearer token do client gắn vào `Authorization` header thường có threat model CSRF khác cookie authentication, nhưng vẫn cần chống XSS, token theft, replay và kiểm tra CORS đúng. SPA dùng cookie vẫn có CSRF risk vì browser tự gửi cookie; custom header kết hợp CORS allowlist có thể là một phần defense, nhưng không thay authorization và cấu hình origin sai có thể vô hiệu hóa bảo vệ.

Double-submit cookie chỉ an toàn khi token không thể bị attacker set qua subdomain/cookie injection và cách so sánh ràng buộc token với phiên hoặc secret server-side. Nếu không kiểm soát được domain topology, dùng synchronizer token hoặc signed double-submit có ràng buộc cryptographic.

## 4. SameSite, Origin và Fetch Metadata là lớp bổ sung

`SameSite=Lax` thường giảm CSRF cho form cross-site nhưng không phải thay thế token: behavior phụ thuộc browser, luồng đăng nhập, subdomain và integration bên ngoài. Với endpoint nhạy cảm, có thể kiểm tra `Origin` (hoặc `Referer` theo policy) so với allowlist origin chính xác; không dùng suffix matching ngây thơ như `endsWith("example.com")`. Fetch Metadata headers (`Sec-Fetch-Site`, `Sec-Fetch-Mode`) hỗ trợ từ chối request cross-site ở các endpoint browser-facing, nhưng phải có fallback và kiểm thử các client hợp lệ.

CORS không phải CSRF defense phổ quát. CORS chủ yếu kiểm soát việc browser cho JavaScript đọc response; một số request vẫn được gửi mà không cần preflight. Đặc biệt, endpoint state-changing không được dựa vào việc “response bị chặn đọc” để suy ra request không xảy ra.

## 5. Các lỗi triển khai thường gặp

- Đặt CSRF token trong query string: token có thể rò qua history, access log, analytics hoặc `Referer`.
- Chỉ ẩn nút trên frontend: attacker gọi endpoint trực tiếp.
- Dùng GET để xóa/chuyển tiền: link preview, crawler hoặc cross-site navigation có thể kích hoạt.
- Bật `HttpOnly` rồi nghĩ đã chống CSRF: flag này giảm khả năng đọc cookie qua JavaScript, không ngăn browser gửi cookie tự động.
- Chỉ rotate SID sau khi ghi `user_id`: race hoặc lỗi rotate có thể để credential cũ tiếp tục hợp lệ.
- Xóa cookie với path/domain khác cookie lúc tạo: browser giữ lại cookie cũ.
- Kiểm tra CSRF nhưng quên authorization, idempotency, re-authentication cho thao tác nhạy cảm.
- Tin session file local trong deployment nhiều node mà chưa kiểm tra routing và storage.

## 6. Checklist kiểm chứng

1. Login thành công làm SID đổi; SID cũ không còn đại diện phiên authenticated.
2. Cookie có `Secure`, `HttpOnly`, `SameSite` và scope hẹp như dự kiến; kiểm tra trên HTTPS thật.
3. Request state-changing thiếu token hoặc token sai bị từ chối; token hợp lệ không vượt qua authorization.
4. GET không gây side effect; retry của thao tác tài chính/đơn hàng có idempotency phù hợp.
5. Logout, đổi password và revoke session vô hiệu hóa session ở mọi application node.
6. Origin lạ, subdomain không tin cậy, browser flow qua OAuth/SSO và webhook/API client được kiểm thử riêng.
7. Session store có TTL, access control, capacity/eviction policy, observability và kế hoạch khi backend lỗi.

## Kết luận

Session ID là credential; bảo vệ nó bằng cookie flags, rotation và vòng đời phía server. CSRF là vấn đề của credential browser tự gửi; dùng token phù hợp với kiến trúc, thêm SameSite/Origin/Fetch Metadata như defense-in-depth, và giữ authorization độc lập. Kiểm chứng bằng request/response thực tế và topology triển khai, vì một dòng cấu hình trong PHP chưa chứng minh cookie ngoài production đã an toàn.
