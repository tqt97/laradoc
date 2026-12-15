---
title: "HTTP API Contract: method semantics, compatibility và versioning"
excerpt: "Thiết kế resource, retry, precondition và thay đổi tương thích dựa trên hành vi client thực tế thay vì URL style."
date: 2026-04-18
category: API
image: /prezet/img/ogimages/blogs-api-restful-design-versioning.webp
tags: [api, rest, versioning, best-practices]
---

## Resource contract quan trọng hơn URL style

URI đặt tên resource ổn định (`/orders/{id}`); method/status/body cùng xác định semantics. `GET` safe và idempotent; `PUT` thay representation theo contract và thường idempotent; `PATCH` phụ thuộc patch format/contract; `POST` mặc định không idempotent nhưng có thể hỗ trợ idempotency key cho tạo đơn/thanh toán. Không retry POST mù khi timeout vì server có thể đã commit.

`201 Created` nên chỉ ra resource mới nếu có URI; `202 Accepted` nghĩa là xử lý còn tiếp diễn; `204 No Content` không có body. Dùng `401` cho thiếu/không hợp lệ credential và `403` khi đã xác thực nhưng không được phép theo contract; `404` có thể được dùng để không tiết lộ sự tồn tại resource nếu policy nhất quán. Validation status và error schema phải ổn định cho client. Mô hình retry và status phải thống nhất: timeout không chứng minh request chưa commit.

Với tài nguyên có cập nhật đồng thời, `ETag`/`If-Match` có thể biểu diễn precondition để phát hiện lost update; mismatch trả lỗi precondition thay vì ghi đè phiên bản mới. Phần đọc cache và validator nằm trong [bài ETag](/blogs/api/api-caching-etag); server mapping status/body nằm trong [bài exception contract](/blogs/api/global-exception-handler).

## Versioning theo compatibility policy

Breaking change là thay đổi contract mà client hiện hữu không thể tiếp tục hiểu đúng: xóa field, đổi meaning, siết validation hoặc đổi authorization semantics. Thêm field optional thường tương thích với client tolerant, nhưng không tuyệt đối nếu client reject unknown fields. URI version (`/v1`) dễ quan sát và cache; media type/header version có thể phù hợp khi tổ chức đã có tooling. Không có một cách duy nhất “chuẩn REST” cho versioning.

Method semantics cũng giới hạn cách client retry: `GET` safe/idempotent, `PUT` và `DELETE` idempotent theo hiệu ứng được định nghĩa, còn `POST` thường không idempotent. `PATCH` phụ thuộc patch document và phép áp dụng; không mặc định retry được. Idempotency key là application contract: scope theo principal/operation, fingerprint payload, lưu kết quả đủ retry window và xử lý cùng key với payload khác một cách tường minh.

Trước version mới, thử additive change, consumer contract và telemetry để biết client nào dùng field/endpoint cũ. Công bố deprecation window, ngày hỗ trợ kết thúc, migration guide và contact; chỉ duy trì phiên bản theo năng lực support và cam kết sản phẩm, không bắt buộc luôn có đúng hai phiên bản. Xóa version khi traffic client đã di chuyển và có owner chịu trách nhiệm decommission. Dùng header deprecation/sunset theo chuẩn hiện hành của hệ thống thay vì copy một header cảnh báo lịch sử.

## Contract cần bảo vệ

Tách API Resource khỏi schema DB; dùng pagination giới hạn, error envelope có mã máy đọc được, correlation ID và field visibility theo quyền. Cursor/keyset cần sort key ổn định, tie-breaker duy nhất và quy định khi record bị sửa trong lúc client đi qua các trang; ký/encode cursor không thay authorization.

Với endpoint tạo tài nguyên có retry, nhận idempotency key scope theo principal/operation, lưu fingerprint payload và kết quả đủ lâu theo retry window; cùng key nhưng payload khác phải bị từ chối. Unique constraint/atomic claim phải bảo vệ hai request đầu tiên chạy đồng thời; request replay đọc hoặc chờ cùng kết quả đã lưu, không chạy side effect lần nữa. Xác định retention dài hơn thời gian client được retry và policy cho `pending`/timeout. Test thêm/bỏ field, retry sau timeout, cùng key đồng thời, payload khác, pagination boundary, authz và client cũ trước khi phát hành.
