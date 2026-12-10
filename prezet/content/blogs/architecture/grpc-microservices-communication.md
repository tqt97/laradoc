---
title: "gRPC giữa hai service: Deadline, lỗi và thay đổi schema"
excerpt: "Dùng một RPC giữ hàng để so gRPC và HTTP JSON theo deadline, kết quả ghi chưa rõ, schema và khả năng vận hành."
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-grpc-microservices-communication.webp
tags: [architecture, microservices, grpc, http2, performance]
---

Checkout gọi Inventory để giữ hàng. Hai service triển khai độc lập và cần biết cách xử lý khi client đã hết thời gian chờ nhưng Inventory có thể đã ghi. Lợi ích đầu tiên của gRPC trong ca này là schema và stub sinh từ một hợp đồng RPC. Hành vi đúng vẫn phụ thuộc vào cách định nghĩa từng kết quả và kiểm tra input.

## Hợp đồng ReserveStock

```proto
syntax = "proto3";

service Inventory {
  rpc ReserveStock (ReserveStockRequest) returns (ReserveStockReply);
}

message ReserveStockRequest {
  string request_id = 1;
  string sku = 2;
  int32 quantity = 3;
}

message ReserveStockReply {
  string reservation_id = 1;
}
```

Server kiểm `quantity > 0` và giới hạn theo tài khoản. Hợp đồng riêng định nghĩa kết quả hết hàng và phạm vi duy nhất của request ID. Cùng ID và payload phải đọc được kết quả đã lưu. Cùng ID với payload khác bị từ chối. Sau timeout, client có thể đọc trạng thái theo ID qua một RPC tra cứu do đội Inventory định nghĩa.

| Quan sát | Hành vi và chủ phục hồi |
| --- | --- |
| Caller còn 180 ms trong deadline của cả checkout | Checkout truyền deadline tương ứng tới Inventory, dành budget cho phần sau. Inventory quan sát hủy nếu có thể. Hủy RPC không đảo ngược lần đã commit |
| `DEADLINE_EXCEEDED` sau khi gửi lệnh ghi | Checkout đánh dấu kết quả chưa rõ và tra cứu. Inventory trả trạng thái đã commit theo ID. Không sinh ID mới cho cùng thao tác chỉ vì timeout |
| Lỗi kết nối tạm thời | Kiểm chính sách retry của stub, proxy và caller. Chỉ một nơi chủ động retry, có backoff, giới hạn và đủ deadline. Lệnh ghi cần hợp đồng chống trùng |
| Client cũ gặp server mới | Đội sở hữu schema chạy contract test hai chiều. Khi xóa field, dành lại số và tên đã bỏ để tránh tái sử dụng |

RPC này đồng bộ và trả xác nhận giữ hàng theo contract. Các projection chậm sau đó có freshness riêng. HTTP/2 multiplexing cho nhiều stream trên một kết nối. Mất gói trên TCP vẫn có thể làm chậm các stream dùng chung kết nối. Protobuf và codegen không thay kiểm tra giá trị hay kiểm rollout schema. So cả hai lựa chọn trên cùng payload, TLS, connection reuse, concurrency và lỗi mạng. Ghi p50/p95/p99, CPU, byte truyền và tỷ lệ lỗi. [gRPC deadlines](https://grpc.io/docs/guides/deadlines/), [gRPC status codes](https://grpc.io/docs/guides/status-codes/)

## Khi HTTP JSON phù hợp hơn

API dùng bởi browser và nhiều đối tác có thể hưởng lợi từ HTTP JSON khi hạ tầng proxy và công cụ debug đã hỗ trợ. Nếu cân nhắc gRPC-Web, kiểm giới hạn streaming và proxy với client thật. Với import cần hoàn thành sau nhiều phút, một job và API tra cứu trạng thái tránh giữ RPC mở suốt thời gian xử lý.
