---
title: "Rate Limiting: Quota, burst và quyết định khi bộ đếm lỗi"
excerpt: "Dùng một quota theo tài khoản để kiểm ranh giới cửa sổ, tính nguyên tử và lựa chọn khi Redis timeout hoặc failover."
date: 2026-04-27
category: architecture
image: /prezet/img/ogimages/blogs-laravel-index.webp
tags: [ratelimit]
---

Endpoint export nhận quota theo tài khoản. Cần định nghĩa giới hạn tuyệt đối hay mục tiêu giới hạn gần đúng khi nhiều replica cùng phục vụ. [Circuit breaker](/blogs/architecture/circuit-breaker-pattern) quyết định khi nào ngừng gọi dependency theo tín hiệu lỗi. Limiter ở đây quyết định phần tải được nhận trước khi tạo job.

## Chọn điều khoản quota trước thuật toán

Với fixed window 100 lượt/phút, 100 lượt ngay cuối phút rồi 100 lượt đầu phút sau có thể qua. Nếu yêu cầu thực là 100 lượt trong bất kỳ 60 giây nào, cần sliding window. Log chính xác giữ một entry cho mỗi lượt tính phí trong khoảng cần xét. Counter gần đúng tốn ít state hơn nhưng phải ghi rõ sai số. Token bucket với capacity 20 và refill 2 mỗi giây cho tối đa 20 lượt ngay khi đầy, sau đó hồi 2 token mỗi giây. Muốn làm mượt tốc độ xử lý, dùng hàng đợi hữu hạn và drain rate riêng.

Một phép kiểm fixed window minh họa dùng Redis với key gồm account, route và mốc cửa sổ. Tất cả instance dùng một quy ước thời gian đã chốt, TTL dài đủ để key không hết hạn khi cửa sổ còn được tính. Script dưới đây giả định key chuyên dụng, limit và TTL nguyên dương đã kiểm. Bộ đếm chỉ tăng khi cấp lượt.

```lua
local limit = tonumber(ARGV[1])
local ttl = tonumber(ARGV[2])
local count = tonumber(redis.call('GET', KEYS[1]) or '0')

if count >= limit then
    return 0
end

count = redis.call('INCR', KEYS[1])
if count == 1 then
    redis.call('EXPIRE', KEYS[1], ttl)
end
return 1
```

Script cùng key đưa kiểm đếm và ghi thành một lượt thực thi trên Redis node đó. Đây là bước hỗ trợ tính nguyên tử khi xử lý request đồng thời. Nếu xuất có thao tác ghi, dùng khóa chống trùng của export để ngăn tạo hai job. Quy định riêng việc retry HTTP có tính thêm quota hay không.

| Ca kiểm | Hành vi và chủ phục hồi |
| --- | --- |
| Hai request tranh lượt thứ 100 | Chỉ một request nhận lượt trên cùng store khỏe. Request kia trả 429 với thời gian thử lại nếu tính được |
| Redis timeout sau khi chạy script | Gateway có thể chưa biết lượt đã bị tính. Với quota cứng, dừng nhận và trả lỗi phụ thuộc, chẳng hạn 503. Tránh retry mù nếu cần đếm chính xác từng lượt |
| Shared store mất hoặc failover | Quota mềm có thể chuyển sang bộ đếm local trong phạm vi sai số đã chấp nhận. Quota cứng đóng admission cho key bị ảnh hưởng nếu chưa xác định được số lượt đã cấp |
| Một account thành hot key | Đội API đo tải từng key và latency store. Cùng một account gắn cùng hậu tố vẫn chỉ tới một key. Chia quota thành phần có thể giảm tranh chấp nhưng thay điều khoản fairness |

**Quota mềm.** Giả sử shared counter đã cấp 100 lượt trong phút hiện tại rồi ngừng cấp. Ba instance đều bắt đầu bộ đếm local ở 0 và mỗi instance có thể cấp thêm 100 lượt trong phần còn lại của phút. Tối đa có 400 lượt trong cùng cửa sổ, gồm 100 lượt đã cấp và 300 lượt fallback. Con số này giả định đúng ba instance cấp lượt xuyên suốt fallback, bộ đếm local giữ nguyên đến hết cửa sổ và shared store không cấp song song. Restart làm reset counter, autoscaling hoặc hai phía cùng cấp có thể đẩy tổng lên cao hơn.

**Quota cứng.** Đóng admission cho cửa sổ bị ảnh hưởng và ngăn nguồn cũ tiếp tục cấp lượt. Mở lại trong cùng cửa sổ chỉ khi khôi phục được số lượt đã cấp hoặc một cận trên đáng tin cậy, gồm các lượt có thể đã được tính trước khi mất ACK. Khởi tạo store mới theo số đã đối soát rồi chỉ cấp phần còn lại. Nếu số cũ vẫn chưa xác định được, coi cửa sổ hiện tại đã hết quota. Mở ở cửa sổ mới khi mốc thời gian dùng chung đã chuyển và chỉ một nguồn có quyền cấp lượt cho cửa sổ đó.

Quota giới hạn tốc độ nhận. Concurrency cap giới hạn số job đang chạy. Queue age cho biết job đang chờ bao lâu. Để chặn backlog tăng vô hạn, đặt trần số job đang chờ và kiểm tra sức chứa ngay tại bước enqueue. Khi queue đầy, endpoint có thể từ chối tạm thời với 503 và thời điểm thử lại theo hợp đồng. Cô lập slot/queue giữa các dependency là [Bulkhead](/blogs/architecture/bulkhead-isolation), một cơ chế khác với quota. Theo dõi p95 quyết định quota, số lần từ chối, độ tuổi job và traffic dùng fallback. Kiểm TTL, eviction và failover theo topology thật.

## Khi bộ đếm local đã đủ

Một instance hoặc hệ thống chấp nhận quota theo instance có thể dùng bộ đếm local hoặc cache đã có sẵn. Đặt bộ đếm dùng chung khi có cam kết quota toàn cụm. Trước khi chạy, tái hiện lượt cuối ở hai request đồng thời, hai lượt quanh ranh giới cửa sổ và timeout từ store.
