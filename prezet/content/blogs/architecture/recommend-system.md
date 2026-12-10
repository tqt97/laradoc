---
title: "Recommendation: Từ baseline phổ biến đến xếp hạng cá nhân hóa"
excerpt: "Thiết kế ô gợi ý với baseline, độ mới của feature, ngân sách độ trễ và phép thử đủ để quyết định có cần ANN."
date: 2026-04-27
category: architecture
image: /prezet/img/ogimages/blogs-laravel-index.webp
tags: [recommendation, ranking, system-design]
---

Trang chủ cần chọn 10 nội dung khi người dùng chưa nhập truy vấn. Tiêu chí là nội dung phù hợp và đủ đa dạng, với độ trễ UI chấp nhận được. [Search](/blogs/architecture/search-system) trả lời một truy vấn có điều kiện lọc và ý định do người dùng thể hiện.

## Đặt baseline và chỉ thêm tầng khi thấy thiếu

Bắt đầu bằng nội dung phổ biến theo nhóm ngôn ngữ trong bảy ngày, lọc dữ liệu người dùng không có quyền thấy. Dùng baseline cho người mới và khi feature cá nhân thiếu. Nếu tập ứng viên quá lớn mới thử retrieval theo embedding. So ANN với tìm láng giềng chính xác trên cùng vector và filter để đo độ giữ được các láng giềng top K. Đo thêm recall của ứng viên trên tập outcome đã chọn. Hai phép đo trả lời hai câu hỏi khác nhau. ANN giữ tốt láng giềng vẫn có thể bỏ sót nội dung hữu ích nếu embedding không phù hợp.

Giả sử ô gợi ý có 120 ms. Dành trần 45 ms cho retrieval rồi tối đa 50 ms cho ranker, giữ 25 ms cho filter và phản hồi. Ranking chỉ xếp lại mục đã lấy được. Reranker có thể giới hạn các mục cùng tác giả và áp dụng điều kiện hiển thị. Candidate thiếu trước khi xếp hạng sẽ không được khôi phục bằng ranker tốt hơn.

## Feature có thời điểm

Lượt xem phát event sau khi nhận, còn bộ tổng hợp feature cập nhật nền. Click ở request trước có thể chưa ảnh hưởng request kế tiếp. Lưu mốc event time hoặc phiên bản, đo độ cũ và có cutoff để dùng baseline khi feature quá cũ. Khi train, dựng feature theo thông tin có tại thời điểm impression để giảm leakage. Khi serve, đối chiếu phiên bản phép biến đổi và default. Dùng một feature store vẫn cần kiểm hai điều kiện này.

| Ca lỗi | Hành vi và chủ phục hồi |
| --- | --- |
| Retrieval hoặc model quá deadline | Serving trả baseline còn đủ quyền hiển thị. Chủ recommender đo tỷ lệ fallback và p95 theo từng stage |
| Event xem bài đến trùng hoặc sai thứ tự | Data owner dùng event ID ổn định và định nghĩa thứ tự/phiên bản cho feature có thể ghi đè. Giữ tuổi dữ liệu hiển thị trong metric |
| Cache đề xuất có mục vừa bị gỡ hoặc đổi quyền | Kiểm điều kiện hiển thị tại đường trả kết quả. Chủ catalog chịu trạng thái nguồn và vô hiệu hóa cache theo policy |
| CTR tăng nhưng tỷ lệ ẩn bài cũng tăng | Đội sản phẩm kiểm guardrail đã chốt, exposure và cỡ mẫu. Rollback phiên bản model nếu vi phạm điều kiện dừng |

Dùng phân nhóm A/B ổn định theo người dùng và log impression thật. Đọc CTR kèm coverage, tỷ lệ ẩn, p95 và tỷ lệ fallback. Chi phí ANN, recall và thay đổi KPI cần đo trên dữ liệu và hành vi của sản phẩm.

## Khi danh sách biên tập đã đủ

Catalog nhỏ hoặc ô giới thiệu khóa học ít thay đổi có thể dùng danh sách biên tập theo ngôn ngữ và kiểm quyền trước khi trả. Với lịch sử ít, baseline phổ biến theo nhóm là bước tiếp theo có chi phí thấp. Chỉ thêm model, streaming feature hoặc ANN khi đã ghi nhận thiếu sót cụ thể của baseline.
