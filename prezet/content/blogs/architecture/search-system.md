---
title: "Search index: Độ mới, phân trang và chuyển index khi đang có ghi"
excerpt: "Theo dõi độ trễ từ DB tới kết quả tìm kiếm và một lần reindex có update đồng thời, tombstone và điểm cutover."
date: 2026-04-27
category: architecture
image: /prezet/img/ogimages/blogs-laravel-index.webp
tags: [search]
---

Một bài vừa đổi tiêu đề. Trang chi tiết đọc DB đã thấy bản mới nhưng kết quả tìm kiếm vẫn hiện bản cũ. Search phục vụ truy vấn và filter do người dùng chọn. Hợp đồng cần nêu độ mới, thứ tự và cách báo kết quả thiếu. [Recommendation](/blogs/architecture/recommend-system) chủ động chọn mục ứng với ngữ cảnh.

## Từ commit đến có thể tìm được

Đo ba mốc độc lập là DB commit, indexer ghi thành công và query tìm thấy phiên bản mới. Refresh giúp thay đổi index nhìn thấy được qua search, với thời điểm phụ thuộc cấu hình và trạng thái thực tế. Nếu màn hình quản trị cần đọc ngay sau ghi, lấy bản mới từ DB hoặc hiển thị trạng thái đang cập nhật index. Kết quả search có thể dùng điểm tương đồng văn bản rồi thêm trọng số theo mục tiêu đã định. Tập truy vấn kiểm thử nên có cả từ khóa chính xác, có filter và trường hợp lỗi chính tả. So top K theo nhóm truy vấn, thay vì nhìn một điểm relevance chung.

## Reindex có ghi đồng thời

Chọn cơ chế snapshot nhất quán kèm vị trí CDC tương ứng của nó. Ghi snapshot vào index B, trong khi A vẫn phục vụ và nhận update. Replay update lẫn delete sau checkpoint sang B. Ví dụ snapshot ghi bài 42 ở revision 8, sau đó replay revision 9, rồi tombstone revision 10. Bản ghi 8 đến chậm hoặc event 9 đến lại phải giữ nguyên việc xóa ở 10. Giữ version/tombstone đủ lâu cho toàn bộ khoảng replay hoặc dùng cơ chế bảo vệ tương đương.

Trước cutover, đưa cả A và B tới mốc nguồn đo được, xác nhận B đã refresh và so ID, dữ liệu cập nhật, dữ liệu xóa cùng tập query chuẩn. Trong lúc chuyển alias đọc, indexer tiếp tục áp dụng thay đổi vào cả A và B với checkpoint riêng. Alias chỉ đổi đích đọc. Công bố SLO freshness lúc chuyển và kiểm độ trễ thực của B. Nếu cần cam kết kết quả không lùi phiên bản khi đọc xuyên thời điểm chuyển, dùng một điểm dừng ghi ngắn để hai index cùng bắt kịp và refresh trước khi đổi alias. Muốn rollback về A cần giữ A cập nhật hoặc catch up trước. Nếu không ghép được snapshot và checkpoint tương ứng, có thể dựng snapshot trong cửa sổ dừng ghi. [Elasticsearch aliases](https://www.elastic.co/docs/manage-data/data-store/aliases)

| Ca lỗi | Hành vi và chủ phục hồi |
| --- | --- |
| Ghi theo lô chỉ thành công một phần | Indexer phân loại lỗi từng document, retry bản tạm thời với cùng ID/version và backoff. Đội search đối soát document lỗi trước cutover |
| Query timeout hoặc shard không phản hồi | API chọn fail hoặc đánh dấu kết quả thiếu theo contract. Đội search đo timeout và số shard lỗi, tránh coi 200 là đủ dữ liệu |
| Cập nhật trễ hoặc trùng | Ràng buộc version giữ document mới và tombstone. Đội indexer theo dõi tuổi thay đổi sớm nhất chưa hiển thị |
| Có ghi mới giữa hai trang | Cho truy vấn cần duyệt ổn định, dùng PIT và `search_after` với cùng query, sort có tie-breaker ổn định và bộ giá trị sort của hàng cuối. Khi PIT hết hạn, bắt đầu lượt duyệt mới theo contract |

Kiểm cơ chế PIT, refresh, lỗi shard và alias theo phiên bản cluster. Đo dung lượng trên mapping, dữ liệu và số replica thật. [Elasticsearch pagination](https://www.elastic.co/docs/reference/elasticsearch/rest-apis/paginate-search-results)

## Khi index của DB đã đủ

Bắt đầu bằng truy vấn có index cho filter và full-text của DB nếu đáp ứng relevance, freshness và tải. Index riêng có giá trị khi cần khả năng phân tích text hoặc cơ chế truy vấn mà DB không đáp ứng được trong SLO. Chi phí là một luồng đồng bộ, một bản sao có thể cũ và quy trình reindex có thể phục hồi.
