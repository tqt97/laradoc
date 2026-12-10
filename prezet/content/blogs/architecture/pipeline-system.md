---
title: "Analytics Pipeline: Event trễ, checkpoint và kết quả có thể sửa"
excerpt: "Dùng một cửa sổ doanh thu để kiểm duplicate, dữ liệu đến trễ và worker crash giữa ghi sink với commit offset."
date: 2026-04-27
category: architecture
image: /prezet/img/ogimages/blogs-laravel-index.webp
tags: [pipeline]
---

Bảng điều khiển hiển thị doanh thu theo phút. Đội nghiệp vụ muốn xem sớm và chấp nhận số liệu thay đổi đến một mốc công bố. Chủ hệ thống phải ghi rõ lúc nào cột doanh thu còn tạm thời và khi nào chỉ sửa qua backfill. [Bài Kafka](/blogs/architecture/event-driven-kafka-concepts) giải thích log và tiến độ của từng nhóm đọc.

## Fixture cho một phút doanh thu

Chọn cửa sổ event time `[10:00, 10:01)`. Giả định engine phát bản tạm thời khi watermark tới cuối cửa sổ và giữ state cập nhật đến watermark 10:03. Watermark là mốc do pipeline suy ra theo nguồn và cấu hình. Một partition đứng có thể làm chậm tiến độ tùy engine. Số thời gian dưới đây là policy minh họa, không phải mặc định của sản phẩm.

| Đầu vào | Kỳ vọng |
| --- | --- |
| Event A lúc 10:00:05, số tiền 30. Event B lúc 10:00:40, số tiền 70 | Bản tạm thời 100 khi watermark tới 10:01 |
| A được đọc lại sau khi sink đã ghi | Tổng vẫn 100 với cùng event ID |
| C lúc 10:00:58, số tiền 25, đến khi watermark 10:02 | Cập nhật cùng khóa cửa sổ lên 125 |
| D lúc 10:00:59 đến khi watermark đã qua 10:03 | Giữ kết quả realtime. Lưu D vào luồng đối soát, chỉnh qua backfill nếu hợp đồng cho phép |

Chọn một DB sink cho fixture. Trong một transaction, insert event ID có unique constraint và chỉ cộng vào aggregate nếu insert thực sự tạo hàng. Commit offset sau transaction, theo tiến độ liên tục của partition. Crash giữa hai commit khiến event đọc lại, nhưng tổng không tăng lần hai. Nếu state đã hết hạn, luồng replay/backfill cần chỗ giữ khóa hoặc dựng kết quả riêng và thay theo phiên bản. Với sink không có transaction, cần cơ chế ghi idempotent phù hợp với dạng dữ liệu và kiểm nguy cơ retry ghi đè revision mới.

## Failure matrix và quyền khôi phục

| Sự cố | Hành vi và chủ phục hồi |
| --- | --- |
| Sink timeout, chưa rõ đã commit | Worker đọc lại cùng event ID sau backoff có giới hạn. Data owner kiểm sink và trạng thái checkpoint trước khi reset offset |
| Một partition chậm, dashboard vẫn trả 200 | Data owner theo dõi tuổi dữ liệu và watermark theo nguồn, ghi freshness lên bảng. Giới hạn đệm hoặc tạm dừng nhận thêm khi sink nghẽn |
| Schema lạ hoặc thiếu dữ liệu | Cách ly event theo policy, có log nguồn/offset và cảnh báo về số liệu thiếu. Data owner đổi parser hoặc backfill. Không công bố số cuối như thể dữ liệu đã đủ |
| Replay lớn tranh tài nguyên live | Chạy ở luồng tách biệt, giới hạn tốc độ, so tổng và phiên bản kết quả trước khi thay bản đang phục vụ |

Đưa exactly-once vào hợp đồng chỉ khi chỉ rõ ranh giới từ đọc nguồn, checkpoint tới sink, phạm vi failover và thời gian giữ khóa. Partition có thể tăng độ song song trong một group. Tăng group tạo kết quả độc lập. Khi sizing, đo skew, tốc độ ghi sink, kích thước state theo số cửa sổ và thời gian checkpoint/replay. Các số throughput cần chạy trên workload đã mô tả.

## Khi batch định kỳ đáp ứng được

Nếu báo cáo chịu được chậm vài phút và DB chứa lịch sử đầy đủ, một job tính lại mỗi cửa sổ theo khóa cố định có thể dễ kiểm và vận hành hơn streaming. Chọn streaming khi freshness ngắn có giá trị đủ lớn để duy trì state, watermark, replay và luồng hiệu chỉnh.
