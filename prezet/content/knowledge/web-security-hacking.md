---
title: "Bảo mật Web & Ethical Hacking: Tư duy Phòng thủ"
description: "Đi sâu vào các lỗ hổng bảo mật web, cách hacker khai thác và các kỹ thuật bảo mật thực chiến để bảo vệ ứng dụng PHP/Laravel."
date: 2026-02-18
tags: [security, hacking, cyber-security, laravel, xss, sql-injection, owasp]
image: /prezet/img/ogimages/knowledge-web-security-hacking.webp
---

> Học cách tấn công để nhận diện trust boundary và failure mode; chỉ thực hành trên hệ thống bạn sở hữu hoặc được ủy quyền. Phòng thủ cần nhiều lớp và được kiểm chứng bằng threat model, logs và kiểm thử phù hợp.

## Người mới bắt đầu (Beginner)

<details>
  <summary>Q1: 3 nguyên tắc cơ bản của Bảo mật thông tin là gì?</summary>

  **Trả lời:**
  Mô hình **CIA**:

  1. **Confidentiality (Tính bảo mật):** Chỉ người có quyền mới được xem dữ liệu.
  2. **Integrity (Tính toàn vẹn):** Dữ liệu không bị chỉnh sửa trái phép.
  3. **Availability (Tính sẵn sàng):** Hệ thống luôn hoạt động khi cần.

</details>

<details>
  <summary>Q2: Lỗ hổng SQL Injection (SQLi) là gì?</summary>

  **Trả lời:**
  SQLi xảy ra khi input không tin cậy bị diễn giải như một phần của SQL syntax thay vì chỉ là data. Parameterized queries tách value khỏi câu lệnh, nhưng không bind được identifier như tên cột/table; dynamic sort/filter cần allowlist mapping. Prepared statement cũng không thay thế least-privilege DB account và kiểm soát quyền theo tenant/row.
</details>

<details>
  <summary>Q3: Tại sao cần HTTPS?</summary>

  **Trả lời:**
  HTTPS mã hóa dữ liệu truyền giữa trình duyệt và server, ngăn chặn kẻ tấn công nghe lén (Sniffing) hoặc giả mạo dữ liệu trên đường truyền (Man-in-the-middle attack).
</details>

## Trung cấp (Intermediate)

<details>
  <summary>Q1: XSS (Cross-Site Scripting) hoạt động như thế nào? Phân biệt Stored và Reflected XSS.</summary>

  **Trả lời:**
  XSS là việc dữ liệu không tin cậy được đưa vào execution context của browser mà không được encode/sanitize theo context.

- **Reflected XSS:** Mã độc nằm trong URL (ví dụ `?search=<script>...`).
- **Stored XSS:** Mã độc được lưu vào DB (ví dụ trong comment) và hiện ra cho mọi người xem.
  **Hậu quả:** Script có thể thao tác DOM, gửi request dưới quyền phiên hiện tại hoặc lấy dữ liệu mà trang được phép đọc. `HttpOnly` chặn JS đọc cookie trực tiếp nhưng không chặn script XSS sử dụng phiên để thực hiện hành động. Phòng thủ chính là context-aware output encoding, template auto-escape và sanitizer allowlist cho HTML chủ động cho phép; CSP là defense-in-depth.

</details>

<details>
  <summary>Q2: Giải thích cơ chế tấn công CSRF (Cross-Site Request Forgery).</summary>

  **Trả lời:**
  Kẻ tấn công khiến browser gửi một state-changing request tới origin mà người dùng đã đăng nhập; browser có thể tự đính kèm cookie ambient. Anti-CSRF token/custom request validation xác nhận caller có token gắn với session/origin flow; SameSite cookie là lớp bổ sung nhưng không thay thế đánh giá mọi browser, subdomain và flow. CSRF khác XSS: XSS chạy trong origin tin cậy và có thể đọc token trên trang.
</details>

<details>
  <summary>Q3: Lỗ hổng "Broken Access Control" là gì?</summary>

  **Trả lời:**
  Xảy ra khi user có thể truy cập dữ liệu của người khác chỉ bằng cách đổi ID trên URL (IDOR). Ví dụ: user 1 sửa URL từ `/profile/1` thành `/profile/2` và xem được thông tin user 2.
</details>

## Nâng cao (Advanced)

<details>
  <summary>Q1: Tấn công RCE (Remote Code Execution) qua Unserialization nguy hiểm như thế nào?</summary>

  **Trả lời:**
  PHP Object Injection xảy ra khi deserialize dữ liệu không tin cậy thành object và ứng dụng/dependency có gadget chain tận dụng magic methods hoặc behavior khác. Điều này có thể dẫn đến file operation, SSRF, data tampering hoặc RCE tùy gadget; `unserialize()` không tự động cho mọi payload quyền thực thi mã. Tránh PHP serialization ở trust boundary; nếu buộc phải dùng, giới hạn class nghiêm ngặt và xác thực nguồn/integrity, nhưng không coi `allowed_classes` là thay thế cho schema an toàn.
</details>

<details>
  <summary>Q2: Giải thích về "SSRF" (Server-Side Request Forgery).</summary>

  **Trả lời:**
  SSRF khiến backend fetch một target do attacker ảnh hưởng, có thể chạm loopback/private/link-local/metadata hoặc service nội bộ. Chặn theo allowlist scheme/host khi có thể; sau DNS resolution phải kiểm tra IP đã resolve, xử lý IPv4/IPv6/redirect và DNS rebinding, đồng thời áp dụng egress firewall/proxy policy. Chỉ validate chuỗi URL hoặc chặn `localhost` là chưa đủ.
</details>

<details>
  <summary>Q3: Kỹ thuật "SQL Injection blind" là gì?</summary>

  **Trả lời:**
  Blind SQLi khai thác khác biệt quan sát được dù response không hiện query result: boolean response, timing hoặc side channel khác. Phòng thủ vẫn là parameter binding, allowlist cho identifiers, least privilege và test trên staging có kiểm soát; không bật verbose SQL errors ở public response. Log có thể ghi truy vấn an toàn ở server-side nhưng cần redact secrets/PII.
</details>

## Kiến trúc sư (Architect)

<details>
  <summary>Q1: Thiết kế kiến trúc "Defense in Depth" (Phòng thủ đa tầng).</summary>

  **Trả lời:**
  Không tin tưởng vào 1 lớp bảo vệ duy nhất.

  1. **Tầng mạng:** WAF, Firewall.
  2. **Tầng App:** Filter input, Escape output, Token CSRF.
  3. **Tầng Data:** Encrypt dữ liệu nhạy cảm, dùng Prepared Statements.
  4. **Tầng OS:** Giới hạn quyền user chạy PHP, dùng SELinux/AppArmor.

</details>

<details>
  <summary>Q2: Làm thế nào để lưu trữ mật khẩu an toàn tuyệt đối?</summary>

  **Trả lời:**
  Dùng password hashing function thích hợp (Argon2id hoặc bcrypt với cost được benchmark trên production-class hardware). Salt riêng được thuật toán/library sinh và lưu trong encoded hash. Pepper là tùy chọn, phải giữ ngoài password DB qua secret manager/KMS, có kế hoạch rotation/recovery và không được hard-code; không có cách lưu mật khẩu "an toàn tuyệt đối".
</details>

## Câu hỏi Phỏng vấn (Interview Style)

<details>
  <summary>Q: JWT có an toàn hơn Session không?</summary>

  **Trả lời:**
  Không loại nào an toàn hơn tự thân. Signed JWT thường stateless ở phần xác minh nhưng vẫn cần expiry, issuer/audience validation, key rotation và cơ chế revoke khi nghiệp vụ cần; session cần state store nhưng dễ invalidate tập trung. Verifier phải pin thuật toán/key theo cấu hình tin cậy, không chọn thuật toán chỉ từ untrusted header; `alg=none` là rủi ro khi implementation chấp nhận cấu hình không an toàn, không phải hành vi mặc định của mọi JWT library.
</details>

<details>
  <summary>Q: Bạn sẽ làm gì nếu database bị lộ (Data Breach)?</summary>

  **Xử lý:**

  1. Kích hoạt incident response, preserve logs/evidence và giới hạn phạm vi truy cập; tránh phá hủy bằng chứng khi cô lập.
  2. Xác định dữ liệu/credential bị ảnh hưởng và containment, thu hồi/rotate credential có bằng chứng hoặc khả năng bị lộ theo thứ tự ưu tiên.
  3. Kiểm tra persistence, exfiltration, lateral movement và blast radius; vá root cause rồi xác nhận recovery.
  4. Thông báo người dùng/cơ quan liên quan theo nghĩa vụ và risk đã xác định; bắt reset credential khi credential/password data có thể bị ảnh hưởng.
  5. Ghi timeline, quyết định, owner và follow-up controls; diễn tập runbook định kỳ.

</details>

## Mẹo và thủ thuật bảo mật

- **Content Security Policy (CSP):** Defense-in-depth; nonce/hash-based strict policy có thể giảm khả năng khai thác một số XSS, nhưng không thay output encoding/sanitization và policy yếu (`unsafe-inline`, broad allowlist) giảm hiệu quả. Triển khai report-only, inventory scripts rồi enforce để hạn chế breakage.
- **Strict-Transport-Security (HSTS):** Trình duyệt ép HTTPS trong thời hạn khai báo. Chỉ bật sau khi xác minh toàn bộ host/subdomain, TLS và rollback expectations; preload/includeSubDomains có blast radius dài.
- **Cookie flags:** `HttpOnly` ngăn script đọc cookie; `Secure` chỉ gửi qua HTTPS; `SameSite` giảm một số cross-site request. Chọn theo transport/SPA flow, cookie flags không ngăn XSS dùng session để gọi endpoint.
