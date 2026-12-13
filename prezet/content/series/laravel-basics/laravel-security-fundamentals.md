---
title: "Bảo mật ứng dụng Laravel: Threat Model, Boundary và Phòng thủ nhiều lớp"
excerpt: "Rà soát bảo mật Laravel theo trust boundary: session/CSRF, authorization, input/output, SQL, SSRF, upload, secrets, rate limit và logging."
date: 2026-07-20
order: 11
category: Laravel
tags: [laravel, security, csrf, xss, ssrf, authorization]
---

Bảo mật không phải một middleware hay một gói cài thêm; nó là các quyết định ở mỗi ranh giới nơi dữ liệu hoặc danh tính đi vào hệ thống. Hãy bắt đầu bằng threat model: tài sản cần bảo vệ, actor/đối thủ, entrypoint, trust assumption, tác động và lớp giảm thiểu. Bài này là checklist tổng hợp; auth, validation, form, upload và API vẫn có bài riêng về cơ chế chi tiết.

## Xác định trust boundary

Input không đáng tin gồm URL, query/body, header, cookie, webhook, file, queue payload, environment và response từ provider. User đã đăng nhập vẫn có thể gửi ID/role/tenant khác; service nội bộ vẫn có thể bị compromise; dữ liệu từ DB có thể chứa nội dung do user tạo trước đó.

Vẽ data flow cho use case nhạy cảm: browser/API → middleware → authorization → application service → database/storage/provider → response/log. Tại từng mũi tên ghi ai kiểm soát value, cách xác thực/integrity, quyền tối thiểu, timeout và nơi dữ liệu nhạy cảm có thể được lưu.

## Identity và authorization ở object boundary

Middleware `auth` chứng minh có principal; nó không chứng minh principal được truy cập mọi model. Mỗi read/write/export cần policy hoặc query scope theo owner/tenant/state. Không tin ID khó đoán, hidden form field hoặc frontend route guard. List endpoints cũng cần scope query trước pagination/aggregation để không lộ số lượng record ngoài tenant.

```php
Route::patch('/projects/{project}', UpdateProjectController::class)
    ->middleware(['auth', 'can:update,project']);
```

MFA/re-authentication nên bảo vệ thao tác rủi ro cao; token có scope/expiry/revocation và lưu an toàn. Rate limit login, password reset, OTP, invite, search và tốn phí endpoint theo identity/IP/device phù hợp. Khóa tài khoản cần tránh tạo denial-of-service có chủ đích.

## CSRF, XSS, SQL injection và mass assignment

CSRF nhắm cookie-authenticated browser request; giữ middleware và token cho state-changing web form. CORS chỉ điều khiển browser đọc response cross-origin, không thay authorization/CSRF. Bearer-token API có threat model khác nhưng vẫn cần bảo vệ token khỏi XSS, log và storage không an toàn.

Trong Laravel 13, middleware này có tên `PreventRequestForgery` và bổ sung request-origin verification qua `Sec-Fetch-Site`; các alias tên cũ còn deprecated để tương thích. Khi nâng cấp, xem các route/tests có reference class cũ. Không bypass origin/CSRF check toàn cục để sửa một request cross-site; xác định đúng client flow, domain và cách gửi credential.

Blade `{{ }}` escape HTML context thông thường; raw HTML cần sanitize theo allowlist và đúng context. Không nội suy user input vào JavaScript/CSS/HTML attribute tùy tiện. SQL query dùng parameter binding cho value; column/table identifier và `orderBy` cần allowlist vì binding không áp dụng cho identifier. `fillable`/`guarded` giảm mass assignment nhưng không thay DTO/allowlist payload và policy.

## SSRF, redirect và outbound HTTP

Khi backend fetch URL do user cung cấp, allowlist scheme/host, block private/link-local/loopback IP, xử lý DNS rebinding/redirect, đặt connect/read timeout và giới hạn bytes. Không dựa vào validate URL syntax để kết luận destination an toàn. Không forward bearer token/cookie khi redirect sang host khác. Tốt nhất nhận ID từ danh sách nguồn đã cấu hình thay vì URL tùy ý.

Webhook cần xác minh signature trên raw payload theo tài liệu provider, timestamp/replay window, constant-time compare và durable deduplication key. Không chỉ dựa IP allowlist hoặc CSRF exemption rộng. Lưu event ID trước khi xử lý side effect; cùng event được gửi lại phải idempotent.

## Upload, storage và serialized data

Giới hạn size/count, kiểm tra loại nội dung ở server, đổi tên file, lưu private theo mặc định, authorize download và scan/transform trước khi public. Client filename/MIME không đáng tin. Signed URL là bearer capability và cần TTL/permissions phù hợp. Database transaction không bao object storage nên cần cleanup/reconciliation.

Queue/job/cache/session serialized data cũng là trust/lifecycle boundary. Không deserialize object từ client; payload queue cần version, kích thước nhỏ, không chứa secret và idempotent. Không dùng cache key thiếu tenant/user scope cho dữ liệu quyền riêng tư.

## Secrets, crypto, logs và production configuration

`.env`/secret manager không commit vào Git; tách quyền theo môi trường, rotation có kế hoạch và hạn chế credential blast radius. Dùng `APP_KEY` ổn định và bảo vệ như secret; thay key đột ngột có thể làm dữ liệu encrypted/cookie không giải mã được. Hash password một chiều bằng Laravel Hash; encryption chỉ khi cần khôi phục plaintext và phải quản lý key.

Tắt `APP_DEBUG` production. Redact token, session, password, payment payload và PII khỏi logs/errors/APM. Log correlation ID, actor/resource ID tối thiểu cần điều tra; giới hạn quyền, retention và export log. Không gửi stack trace/SQL/provider response thô ra client.

## Dependency, headers và vận hành

Giữ PHP/Laravel/packages được hỗ trợ, cập nhật security fixes qua lockfile và rà advisory trước release. Dùng TLS, secure cookie flags, security headers/CSP phù hợp ứng dụng, least-privilege DB/storage credentials, network egress rules và backup encryption. Security headers không sửa authorization sai; scanner cũng không thay review business logic.

Lập quy trình incident: rotate credential/revoke token, xác định cửa sổ và dữ liệu ảnh hưởng, giữ evidence, deploy fix, kiểm tra persistence, thông báo theo nghĩa vụ, và ghi lại nguyên nhân/guardrail. Thử khôi phục/rotation trên staging để tránh thao tác khẩn cấp làm mất dữ liệu.

## Security review có bằng chứng

Với mỗi threat, ghi test/evidence: actor A không đọc/sửa resource tenant B; request thiếu CSRF token bị chặn; XSS payload được render như text; sort/filter chỉ nhận allowlist; webhook replay không tạo side effect lần hai; URL SSRF bị từ chối; private file cần authorization; response lỗi không chứa secret. Kết hợp unit/feature/integration test, dependency scanning, static analysis và review thủ công. Không coi một lần pass scanner là chứng minh hệ thống an toàn.

## Checklist ôn tập

1. Chọn một endpoint nhạy cảm, vẽ data flow và threat boundary.
2. Thử IDOR/cross-tenant qua detail, list, export và nested relation.
3. Kiểm tra CSRF/XSS/SQL identifier/SSRF bằng input có chủ đích.
4. Kiểm tra secret/log/error/upload/queue payload và cách revoke/rotate.
5. Viết evidence test cho từng lớp giảm thiểu và runbook khi bị lộ credential.

Tham khảo: [CSRF Protection](https://laravel.com/docs/13.x/csrf), [Authentication](https://laravel.com/docs/13.x/authentication), [Rate Limiting](https://laravel.com/docs/13.x/rate-limiting), [Encryption](https://laravel.com/docs/13.x/encryption), [Validation](https://laravel.com/docs/13.x/validation).
