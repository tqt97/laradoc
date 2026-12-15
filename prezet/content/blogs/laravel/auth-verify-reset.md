---
title: "Laravel Email Verification và Password Reset: token lifecycle"
excerpt: "Phân biệt signed verification URL với reset token broker; kiểm expiry, enumeration, single-use behavior và session/token revocation."
date: 2026-04-18
category: Laravel
image: /prezet/img/ogimages/blogs-laravel-auth-verify-reset.webp
tags: [laravel, auth, security, email, password-reset]
---

Email verification và password reset là hai flow khác nhau. Verification chứng minh quyền kiểm soát địa chỉ email theo một challenge đã gửi; reset cấp quyền đổi credential cho tài khoản đã định danh. Không dùng chung semantics hoặc token store chỉ vì cả hai gửi email.

## Email verification

Laravel verification flow thường yêu cầu user đã authenticated, link được ký và có expiry, sau đó handler đánh dấu email verified theo user/ID và hash/address dự kiến. Signature bảo vệ query/route parameters khỏi bị sửa; nó không thay authentication, authorization, rate limiting hoặc bảo vệ mailbox. Đổi email cần xóa/reset verification state rồi gửi challenge mới; không tin `email_verified` từ client.

## Password broker

Broker tạo token ngẫu nhiên, lưu representation/hash ở token repository theo cấu hình, gửi raw token qua notification và xác minh token khi user đặt mật khẩu mới. Token có expiry/throttle policy. Chi tiết table, hashing, single-use và cleanup phụ thuộc Laravel version/config; không khẳng định reset token dựa vào `APP_KEY`. `APP_KEY` liên quan signed URL/encryption ở các flow tương ứng, còn password broker dùng token repository riêng.

Reset endpoint nên phản hồi đủ generic để hạn chế account enumeration, throttle theo account/IP và không log token. Khi thành công, validate password theo policy, lưu bằng password hasher, xóa reset token và quyết định revoke session/remember token/API token theo threat model. Gửi notification xác nhận sau reset nhưng không gửi password mới.

## Ma trận kiểm thử

- Email/link hết hạn, signature sai, user chưa đăng nhập, email đã đổi và click lặp.
- Reset token đúng, sai, hết hạn, replay sau thành công, token của user khác và request bị throttle.
- Response không tiết lộ tài khoản có tồn tại; mail chỉ gửi tới address hiện tại đã xác minh theo policy.
- Session cũ/API token sau password reset tuân đúng quyết định revoke; log/analytics không lưu token thô.

Kiểm middleware, route name và broker config trên Laravel version của ứng dụng. Signed link là bearer capability trong thời hạn; reset token cũng vậy. Bảo vệ inbox, HTTPS, log và response/cache của link quan trọng ngang việc kiểm hash.
