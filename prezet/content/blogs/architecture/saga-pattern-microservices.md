---
title: "Saga đặt hàng: Giữ hàng, xác thực thanh toán và bù trừ"
excerpt: "Theo dõi một saga qua timeout chưa rõ kết quả, callback trễ, bù trừ lặp và đối soát do từng service sở hữu."
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-saga-pattern-microservices.webp
tags: [architecture, microservices, saga-pattern, distributed-systems, transactions]
---

Checkout tạo đơn qua Orders, Inventory và Payments. Mỗi service commit trong DB riêng. Khách cần biết khi nào đơn được chấp nhận để xử lý và khi nào mới có xác nhận hoàn tất. Saga lưu tiến độ và quy tắc bù trừ cho từng lần đặt. [CQRS và Event Sourcing](/blogs/architecture/cqrs-event-sourcing) bàn về mô hình đọc/ghi và lưu lịch sử để dựng lại state. Saga giải quyết một luồng thay đổi nghiệp vụ qua nhiều chủ dữ liệu.

## Hợp đồng một lần đặt

Giả sử hệ thống giữ hàng rồi yêu cầu authorization. Authorization giữ hạn mức ở cổng, còn capture là bước thu tiền riêng. Sau khi authorization được xác nhận, Orders yêu cầu Inventory chốt reservation thành phân bổ cho đơn. Inventory chỉ chốt nếu reservation chưa hết hạn và còn ở trạng thái giữ. Bước chốt và tác vụ hết hạn tranh cùng một chuyển trạng thái nguyên tử tại Inventory. Orders xác nhận đơn sau khi có kết quả chốt, còn capture thuộc workflow sau.

```text
pending -> inventory_reserved -> authorizing -> finalizing_stock -> confirmed
pending -> cancelled                         (hết hàng)
authorizing -> payment_unknown               (hết thời gian chờ)
payment_unknown -> finalizing_stock           (đã authorize)
authorizing/payment_unknown -> cancelling    (đã xác minh không thể tiếp tục)
finalizing_stock -> cancelling                (Inventory xác nhận không chốt được)
cancelling -> cancelled                      (xác nhận hoàn tất bù trừ cần thiết)
```

Orders trả trạng thái pending, ví dụ HTTP 202 kèm URL tra cứu nếu xử lý nền. Inventory bảo vệ số lượng có thể giữ bằng thao tác ghi có điều kiện. Payment owner lưu attempt ID và tham chiếu provider. Khi authorization đến sau lúc reservation hết hạn, giải phóng giữ hàng còn tồn tại và void authorization theo contract của provider. Nếu dòng tiền đã capture, refund là thao tác khác, có vòng đời và điều kiện riêng. Nếu đã bắt đầu hủy trong lúc authorization chưa rõ, giữ `cancelling` cho đến khi xác minh không còn khoản giữ hoặc đã bù trừ. Hết retry budget chuyển quyền xử lý sang đối soát.

| Sự cố | Quyết định và chủ phục hồi |
| --- | --- |
| Ghi giữ hàng xong rồi publisher crash | Inventory ghi reservation và outbox trong cùng local transaction. Publisher gửi lại message cùng ID nếu crash trước khi ghi nhận publish |
| Authorization timeout rồi webhook tới trễ | Payments đối chiếu bằng attempt ID. Nếu đã authorize và workflow còn tiếp tục, orchestrator dùng kết quả chốt từ Inventory để quyết định. Nếu workflow đang hủy, kết quả authorize đến muộn phải đi vào luồng void |
| Lệnh chốt tồn kho timeout | Giữ `finalizing_stock`. Đọc kết quả theo mã lệnh tại Inventory trước khi xác nhận đơn hoặc bù trừ. Timeout không chứng minh reservation đã hết hạn |
| Hai message giống nhau hoặc message cũ tới sau | Mỗi participant kiểm ID ổn định và chuyển trạng thái có điều kiện theo saga ID, bước và version. Lưu tác động và dấu đã xử lý trong cùng transaction khi cùng DB |
| Void hoặc release thất bại | Retry lỗi tạm thời theo deadline nghiệp vụ, dùng backoff, jitter và giữ cùng khóa. Khi hết budget, đội Payments hoặc Inventory nhận mục đối soát, Orders giữ `cancelling` tới khi có kết quả |

Orchestration lưu máy trạng thái và tiến độ tại một chủ workflow, có thể phục hồi worker từ state bền. Choreography phù hợp hơn khi chỉ vài phản ứng ngắn và quyền sở hữu chuyển trạng thái vẫn rõ. Trong cả hai cách, trạng thái trung gian có thể được thấy. Theo dõi tuổi của `payment_unknown`, `cancelling`, outbox chưa publish và số compensation còn mở.

## Khi dùng transaction cục bộ

Nếu Orders và Inventory cùng chủ sở hữu và cùng DB, giữ chúng trong transaction cục bộ khi có thể. Nếu chỉ còn một cổng ngoài, bắt đầu với một bảng payment attempt, khóa idempotency và đối soát. Kiểm trực tiếp điều kiện authorize, void, refund, TTL và status lookup của provider trước khi áp dụng ca minh họa này.
