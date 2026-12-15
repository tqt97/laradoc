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
  string idempotency_key = 1;
  string sku = 2;
  int32 quantity = 3;
}

message ReserveStockReply {
  oneof outcome {
    Reservation reservation = 1;
    OutOfStock out_of_stock = 2;
  }
}

message Reservation {
  string reservation_id = 1;
}

message OutOfStock {
  int32 available_quantity = 1;
}
```

`idempotency_key` là khóa nghiệp vụ ổn định cho lần giữ hàng, không phải trace ID. Inventory lấy tenant/account từ identity đã xác thực trong context/metadata do kênh tin cậy thiết lập, không tin account ID do caller tự khai trong message. Server kiểm `quantity > 0`, authorization theo SKU/tenant và giới hạn theo policy. `available_quantity` là quan sát tại thời điểm quyết định, không phải reservation hay bảo đảm hàng sẽ còn khi client dùng nó. Hết hàng là kết quả nghiệp vụ dự kiến; sai input, thiếu quyền và dependency unavailable là lỗi RPC riêng. Tách hai loại lỗi giúp caller không retry lỗi nghiệp vụ như lỗi mạng.

Trong Inventory, claim khóa duy nhất theo `(tenant, operation, idempotency_key)` cùng fingerprint của request đã chuẩn hóa. Hai request đồng thời chỉ một request tạo được claim; request kia đọc kết quả đã lưu hoặc chờ trong giới hạn. Cùng key nhưng SKU/quantity khác bị từ chối. Nếu timeout sau commit, client tra trạng thái theo key qua RPC do Inventory sở hữu, không sinh key mới. Lưu trạng thái pending/completed và kết quả đủ lâu hơn retry window; cleanup không được xóa key khi caller vẫn có thể replay.

| Quan sát | Hành vi và chủ phục hồi |
| --- | --- |
| Caller còn 180 ms trong deadline của cả checkout | Checkout truyền deadline tương ứng tới Inventory, dành budget cho phần sau. Inventory quan sát hủy nếu có thể. Hủy RPC không đảo ngược lần đã commit |
| `DEADLINE_EXCEEDED` sau khi gửi lệnh ghi | Checkout đánh dấu kết quả chưa rõ và tra cứu. Inventory trả trạng thái đã commit theo idempotency key. Không sinh key mới cho cùng thao tác chỉ vì timeout |
| Lỗi kết nối tạm thời | Kiểm chính sách retry của stub, proxy và caller. Chỉ một nơi chủ động retry, có backoff, giới hạn và đủ deadline. Lệnh ghi cần hợp đồng chống trùng |
| Client cũ gặp server mới | Đội sở hữu schema chạy contract test hai chiều. Khi xóa field, dành lại số và tên đã bỏ để tránh tái sử dụng |

RPC này đồng bộ và trả xác nhận giữ hàng theo contract. Các projection chậm sau đó có freshness riêng. HTTP/2 multiplexing cho nhiều stream trên một kết nối; TCP loss vẫn có thể làm chậm các stream dùng chung connection. Protobuf/codegen không thay validation hoặc compatibility testing. Khi thêm một outcome mới, client cũ có thể không nhận ra `oneof` nào được set; client cần xử lý outcome chưa biết như lỗi có thể quan sát, không mặc định thành success.

Retry chỉ dành cho status/operation được phân loại, có budget và deadline còn lại; `UNAVAILABLE` không tự chứng minh lệnh ghi chưa commit. Đặt authentication metadata qua interceptor/channels có kiểm soát, không nhét credential vào message hoặc log. So gRPC với HTTP JSON trên cùng payload, TLS, connection reuse, concurrency và lỗi mạng; ghi p50/p95/p99, CPU, byte truyền và tỷ lệ lỗi. [gRPC deadlines](https://grpc.io/docs/guides/deadlines/), [gRPC status codes](https://grpc.io/docs/guides/status-codes/)

## Khi HTTP JSON phù hợp hơn

API dùng bởi browser và nhiều đối tác có thể hưởng lợi từ HTTP JSON khi hạ tầng proxy và công cụ debug đã hỗ trợ. Nếu cân nhắc gRPC-Web, kiểm giới hạn streaming và proxy với client thật. Với import cần hoàn thành sau nhiều phút, một job và API tra cứu trạng thái tránh giữ RPC mở suốt thời gian xử lý.
