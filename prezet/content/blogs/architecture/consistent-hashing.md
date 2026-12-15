---
title: "Consistent Hashing: Đo key remap và tải sau khi đổi node cache"
excerpt: "Theo dõi key đổi chủ trên vòng hash để dự đoán cache miss, hot key và rủi ro khi client giữ hai revision membership."
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-consistent-hashing.webp
tags: [architecture, sharding, distributed-systems, hashing]
---

Thêm node cache có thể đẩy lượt đọc về database gốc trong lúc cache lạnh. Hai đại lượng cần đo là tỷ lệ key đổi chủ và tỷ lệ request thuộc về tập key đó.

## Tính một lần thêm node

Dùng vòng giả lập 0–99. A, B, C ở 10, 45, 80. Key đi tới token đầu tiên theo chiều tăng, tính cả điểm trùng token, và quay vòng khi vượt token cuối. Thêm D ở 60, giữ nguyên token khác.

| Hash key | Chủ trước | Chủ sau |
| ---: | --- | --- |
| 5 | A | A |
| 25 | B | B |
| 45 | B | B |
| 50 | C | D |
| 60 | C | D |
| 68 | C | C |
| 95 | A | A |

D nhận khoảng (45, 60], gồm 15 trong 100 vị trí. Hai trong bảy key mẫu đổi chủ. Với hash phân bố đều, 15% là kỳ vọng theo độ dài khoảng của fixture này. Modulo theo số node thay đổi phép chia nên có thể chuyển cả key nằm ngoài khoảng trên. Virtual node giúp chia khoảng đều hơn. Một key nóng vẫn tập trung ở một chủ nếu thiếu cache tầng trước hoặc khả năng chia lượt đọc.

Trường hợp một token/node chỉ cho D đúng 15% không gian, thấp hơn mức trung bình 25% khi chia đều 4 node; đây là ví dụ tải lệch do vị trí token, không phải bảo đảm mỗi node nhận bằng nhau. Với token và key hash đều, thêm một node vào n node thường chuyển khoảng `1/(n+1)` key-space sang node mới theo kỳ vọng. Nhiều virtual node giảm phương sai của phần không gian mỗi physical node nhận; số token có thể tỷ lệ với capacity, nhưng vẫn phải đo request-weighted load vì key popularity thường lệch. Virtual node làm tăng metadata, rebalance work và số segment phải theo dõi.

| Sự cố | Hành vi và chủ phục hồi |
| --- | --- |
| Node mới lạnh hoặc node cũ timeout | Cache owner đặt deadline đọc cache, giới hạn lượt rơi về DB, dùng single-flight theo key để giảm việc nạp trùng |
| Hai client dùng hai revision membership | Hai chủ có thể giữ giá trị khác nhau. Cache owner theo dõi revision và tuổi kết quả. Lượt đọc cần nhất quán ngay sau ghi lấy từ nguồn gốc hoặc kiểm version |
| Mất node đang giữ hot key | Đội vận hành xem request theo key và tải DB, giới hạn tốc độ warm-up, tránh retry cache đồng loạt |
| Tác vụ nạp cache cũ hoàn tất sau một update | Giá trị cũ có thể được ghi lại. Đội ứng dụng dùng version có điều kiện hoặc TTL phù hợp độ cũ cho phép |

Đo key-remap ratio và request-weighted remap riêng; một phần nhỏ key có thể gánh phần lớn request. Theo dõi hit rate theo membership revision, cold-load QPS, DB fallback, hot-key skew và thời gian warm-up. Đổi route xảy ra trước khi cache ấm. Nếu dữ liệu ở đây là dữ liệu chính, consistent hashing chỉ định tuyến; vẫn cần replication, quorum/ownership, chuyển quyền ghi và đối soát.

## Khi routing có sẵn đã đủ

Một cache nhỏ, ít thay đổi thành viên có thể dùng routing sẵn của client hoặc một node với trần tải khi cold start. Redis Cluster dùng hash slot và phân công slot cho node. Client đã hỗ trợ Redis Cluster nên dùng cơ chế slot và resharding của cụm. [Redis Cluster specification](https://redis.io/docs/latest/operate/oss_and_stack/reference/cluster-spec/)
