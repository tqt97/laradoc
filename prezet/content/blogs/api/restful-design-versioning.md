---
title: "API Design: Từ RESTful đến Versioning chuyên nghiệp"
excerpt: "Bí kíp thiết kế API nhất quán, dễ dùng và cách Versioning không gây 'đứt gãy' hệ thống cũ."
date: 2026-04-18
category: API
image: /prezet/img/ogimages/blogs-api-restful-design-versioning.webp
tags: [api, rest, versioning, best-practices]
---

## Resource contract quan trọng hơn URL style

URI đặt tên resource ổn định (`/orders/{id}`); method/status/body cùng xác định semantics. `GET` safe và idempotent; `PUT` thay representation theo contract và thường idempotent; `PATCH` phụ thuộc patch format/contract; `POST` mặc định không idempotent nhưng có thể hỗ trợ idempotency key cho tạo đơn/thanh toán. Không retry POST mù khi timeout vì server có thể đã commit.

`201 Created` nên chỉ ra resource mới nếu có URI; `202 Accepted` nghĩa là xử lý còn tiếp diễn; `204 No Content` không có body. Dùng `401` cho thiếu/không hợp lệ credential và `403` khi đã xác thực nhưng không được phép theo contract; `404` có thể được dùng để không tiết lộ sự tồn tại resource nếu policy nhất quán. Validation status và error schema phải ổn định cho client.

## Versioning theo compatibility policy

Breaking change là thay đổi contract mà client hiện hữu không thể tiếp tục hiểu đúng: xóa field, đổi meaning, siết validation hoặc đổi authorization semantics. Thêm field optional thường tương thích với client tolerant, nhưng không tuyệt đối nếu client reject unknown fields. URI version (`/v1`) dễ quan sát và cache; media type/header version có thể phù hợp khi tổ chức đã có tooling. Không có một cách duy nhất “chuẩn REST” cho versioning.

Trước version mới, thử additive change, consumer contract và telemetry để biết client nào dùng field/endpoint cũ. Công bố deprecation window, ngày hỗ trợ kết thúc, migration guide và contact; chỉ duy trì phiên bản theo năng lực support và cam kết sản phẩm, không bắt buộc luôn có đúng hai phiên bản. Dùng header deprecation/sunset theo chuẩn hiện hành của hệ thống thay vì copy một header cảnh báo lịch sử.

## Contract cần bảo vệ

Tách API Resource khỏi schema DB; dùng pagination giới hạn, error envelope có mã máy đọc được, correlation ID và field visibility theo quyền. Với endpoint tạo tài nguyên có retry, nhận idempotency key gắn với principal/operation, lưu kết quả và payload fingerprint đủ lâu theo retry window; cùng key nhưng payload khác phải bị từ chối. Test thêm, bỏ field, retry sau timeout, pagination boundary, authz và client cũ trước khi phát hành.
