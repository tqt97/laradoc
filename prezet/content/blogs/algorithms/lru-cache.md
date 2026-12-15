---
title: "LRU Cache: cấu trúc O(1), invariants và chính sách eviction"
excerpt: "Thiết kế LRU từ hash map và doubly linked list; phân biệt thuật toán eviction với TTL, concurrency và cache consistency."
date: 2026-04-18
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-lru-cache.webp
tags: [algorithms, cache, linked-list, data-structures]
---

LRU (Least Recently Used) loại bỏ entry có lần truy cập gần nhất xa nhất khi vượt capacity. Đây là chính sách eviction, không phải bảo đảm cache hit cao hay dữ liệu còn mới. LRU thường phù hợp workload có temporal locality; scan tuần tự lớn có thể đẩy khỏi cache các entry nóng.

## Cấu trúc và invariants

Dùng hash map `key → node` để tìm entry và doubly linked list để giữ thứ tự gần đây. Sentinel `head`/`tail` loại bỏ nhánh đặc biệt ở biên. Quy ước: node ngay sau head là MRU, node ngay trước tail là LRU.

- `get(k)`: lookup map; nếu có, unlink node và insert sau head.
- `put(k,v)`: nếu tồn tại, cập nhật value và đưa lên MRU; nếu mới, tạo node, thêm map/list.
- Khi size vượt capacity, xóa node trước tail và xóa đúng key khỏi map.
- Mọi node trong map phải xuất hiện đúng một lần trong list; mọi node trong list phải có map entry tương ứng.

Với capacity 2, chuỗi `put(A), put(B), get(A), put(C)` phải loại B: `get(A)` đưa A lên MRU nên B thành LRU. FIFO sẽ loại A trong cùng chuỗi và vì vậy không thể thay cho LRU. `get` làm thay đổi thứ tự, nên API đọc cũng là mutation; nếu cấu trúc được chia sẻ giữa thread/process, map và list cần đồng bộ như một thao tác nguyên tử.

```text
get(k):       O(1) average map lookup + O(1) unlink/link
put(k, v):    O(1) average map update + O(1) unlink/link
space:        O(capacity)
```

Độ phức tạp lookup là average-case của hash map; implementation cụ thể còn chịu chi phí allocator, object layout và contention. Mảng PHP là ordered hash table nhưng không có public primitive để unlink/move arbitrary entry với semantics doubly-linked-list O(1) rõ ràng; benchmark bằng associative array không tương đương benchmark cấu trúc chuẩn.

## Các quyết định thường bị bỏ qua

- Capacity 0/âm: reject hoặc định nghĩa cache luôn miss.
- `null` là value hợp lệ? Nếu có, `get()` cần phân biệt miss với cached null.
- Cache key có cần normalize type/tenant/locale không? PHP array tự cast một số key; domain key nên có encoding rõ.
- LRU thuần không hết hạn. TTL/freshness và invalidation là policy riêng; entry còn gần đây vẫn có thể stale.
- Trong concurrent process, map/list update phải atomic nếu cache dùng chung. Một local LRU trên mỗi worker không tạo consistency toàn cụm.

LRU chính xác cần cập nhật recency mỗi lần hit, tạo write amplification khi nhiều reader cùng truy cập. Approximate LRU, segmented LRU hoặc admission policy có thể phù hợp hơn ở tải cao. Chọn theo hit ratio, memory, churn và chi phí miss; so với LFU/ARC hoặc cache segmented trên trace đại diện, không chỉ microbenchmark lookup.

Capacity theo số entry chỉ hợp khi kích thước value tương đối đồng đều. Với object/payload có kích thước biến thiên, dùng weighted capacity theo bytes ước lượng và tính chi phí metadata; nếu không, một entry lớn có thể chiếm phần lớn RAM dù cache chưa đạt giới hạn count. LRU cũng không chống cache pollution: một scan một lần có thể đẩy hot set ra ngoài; admission policy hoặc segmented cache có thể giảm tác động.
