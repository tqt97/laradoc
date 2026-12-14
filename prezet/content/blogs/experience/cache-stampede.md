---
title: "Cache Stampede: Khi Database sập vì Cache hết hạn"
excerpt: "Hiện tượng hàng ngàn request cùng đổ xô vào Database khi một key Cache hết hạn. Cách khắc phục bằng 'Locking' hoặc 'Jitter'."
date: 2026-04-18
category: Experience
image: /prezet/img/ogimages/blogs-experience-cache-stampede.webp
tags: [cache, performance, database, redis, architecture]
---

## Xác định loại miss trước khi chọn giải pháp

Stampede xảy ra khi nhiều request cùng cần tái tạo key hết hạn/mất và cùng chạy tác vụ đắt. Jitter làm lệch thời điểm hết hạn của nhiều key; nó không ngăn stampede của một hot key. Single-flight/lock chỉ cho một worker tái tạo tại một thời điểm, nhưng request còn lại vẫn cần policy: phục vụ stale value, chờ có deadline, trả degraded response hay từ chối có kiểm soát.

## Stale-while-revalidate cho dữ liệu có thể cũ ngắn hạn

Lưu payload cùng `fresh_until` và `stale_until`. Trước `fresh_until`, trả fresh. Trong khoảng stale, trả bản cũ ngay và cố giành lock để một worker refresh nền. Sau `stale_until`, không được coi dữ liệu là stale hợp lệ; chờ có giới hạn hoặc báo lỗi/degraded theo nghiệp vụ. Payment balance và quyền truy cập thường không phù hợp với stale response tùy tiện.

## Single-flight và giới hạn của lease lock

Lock Laravel/Redis thường là lease có thời hạn, không phải mutex vĩnh viễn. Nếu tính toán lâu hơn TTL, lock hết hạn và worker khác có thể cùng chạy. Lock owner token giúp worker chỉ release lock của chính nó, nhưng không tự chặn worker cũ ghi cache sau khi lease mất. Với refresh idempotent, chấp nhận duplicate compute có thể đủ; nếu ghi kết quả không thể đảo, cần version/fencing token hoặc compare-and-set khi commit.

```text
miss -> đọc lại cache
     -> thử acquire lock ngắn
          -> thắng: đọc lại cache, refresh, ghi version mới, release trong finally
          -> thua: trả stale nếu còn hạn; nếu không, wait ngắn có jitter rồi đọc lại
     -> timeout: degraded response hoặc lỗi có kiểm soát
```

Luôn double-check cache sau khi lấy lock vì worker khác có thể đã refresh giữa lần đọc đầu và lúc acquire. Dùng TTL có jitter cho nhiều key độc lập; giới hạn số refresh đồng thời và bảo vệ nguồn bằng timeout/bulkhead. Cache có thể mất hoặc Redis có thể unavailable nên origin vẫn cần capacity limit.

## Vận hành và kiểm chứng

Đo miss rate theo key, thời gian refresh, lock contention, stale age, origin QPS và lỗi. Reproduce bằng cách làm hết hạn một hot key rồi phát burst đồng thời; oracle là số refresh bị giới hạn, response policy đúng và key mới được ghi trước stale deadline. Test thêm worker crash, refresh vượt lock TTL, origin lỗi và release lock sau exception. Đừng gọi `Cache::get()` falsy là miss nếu `0`, `false` hoặc empty payload là giá trị hợp lệ; phân biệt bằng sentinel/has semantics.
