---
title: "Laravel Hash và Crypt: lưu one-way secret, đọc lại dữ liệu mã hóa"
excerpt: "Chọn password hashing hay authenticated encryption theo nhu cầu; tính đến cost, APP_KEY lifecycle, rotation và dữ liệu đã mã hóa."
date: 2026-04-18
category: Laravel
image: /prezet/img/ogimages/blogs-laravel-security-hashing-encryption.webp
tags: [laravel, security, hashing, encryption, key-management]
---

Hashing và encryption không thay thế nhau. Password cần xác minh nhưng không cần đọc lại thì dùng password hashing có salt và cost thích nghi. Dữ liệu phải giải mã để sử dụng cần encryption với key được quản lý riêng. Hashing không bảo vệ dữ liệu nếu ứng dụng vẫn lưu plaintext ở log/cache; encryption không giúp nếu attacker lấy được cả ciphertext lẫn key từ cùng boundary.

## Password hashing

Laravel `Hash` cung cấp API như `Hash::make()` và `Hash::check()`. Driver/algorithm/cost phụ thuộc cấu hình và runtime; không khẳng định mọi ứng dụng luôn dùng bcrypt hoặc Argon2id. Chọn algorithm được hỗ trợ, đặt cost theo latency budget và benchmark trên production-class hardware. Rehash password sau login khi cost policy thay đổi nếu hệ thống hỗ trợ.

Không tự hash bằng MD5/SHA-1 hoặc encrypt password có thể đảo ngược. Rate limit login, bảo vệ reset flow và log không chứa password vẫn cần thiết; slow hash chỉ làm tăng chi phí mỗi lần đoán.

## Encryption và key lifecycle

`Crypt` mã hóa/giải mã dữ liệu bằng key/cipher theo cấu hình ứng dụng. Cơ chế authenticated encryption/format chi tiết phụ thuộc Laravel/PHP/OpenSSL version và cấu hình; không tự triển khai AES hoặc sửa ciphertext string. Mất key có thể khiến dữ liệu cũ không đọc được, nhưng câu “không bao giờ đổi APP_KEY” cũng quá tuyệt đối: rotation cần chiến lược đọc key cũ, ghi bằng key mới và migrate ciphertext theo từng loại dữ liệu.

Trước rotation, inventory cookie/session, encrypted casts, queued payload hoặc cột dữ liệu ứng dụng; không phải mọi dữ liệu có cùng compatibility window. Backup key không được để cạnh ciphertext với quyền truy cập tương đương. Dùng secret manager/KMS theo kiến trúc, phân quyền, audit, backup/recovery và quy trình revoke khi compromise.

Với data-at-rest encryption trong DB, attacker có DB dump nhưng không có application key có thể bị chặn đọc nội dung, song application compromise/runtime key access vẫn có thể giải mã. Giảm dữ liệu nhạy cảm lưu trữ và giới hạn quyền đọc trước khi dựa vào encryption.

## Chọn công cụ và kiểm tra

Password → Hash facade; dữ liệu cần phục hồi → Crypt/encrypted cast hoặc envelope encryption phù hợp; token cần verify không cần reveal → hash/digest theo protocol. Kiểm key rotation, ciphertext cũ, sai key, tampering, backup restore và log redaction. Cấu hình sai `APP_KEY` trên production có thể ảnh hưởng session/cookie và dữ liệu mã hóa; rollout cần canary, rollback key-compatible và fixture phục hồi đã thử.
