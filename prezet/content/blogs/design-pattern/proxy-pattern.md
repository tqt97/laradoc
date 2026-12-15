---
title: "Proxy Pattern: kiểm soát truy cập tới collaborator"
excerpt: "Phân biệt lazy, protection, caching và remote proxy; giữ semantics, lỗi và security policy rõ ở boundary."
date: 2026-04-18
category: Design pattern
image: /prezet/img/ogimages/blogs-design-pattern-proxy-pattern.webp
tags: [design-patterns, php, structural, security]
---

Proxy implement cùng subject contract với object thật và thay mặt caller điều khiển cách truy cập. Có thể trì hoãn khởi tạo (virtual proxy), kiểm soát quyền (protection proxy), cache kết quả hoặc đại diện service từ xa. Proxy thường nên giữ semantics observable của subject; thêm cache/retry/authorization có thể thay đổi consistency, latency và failure behavior nên cần thể hiện trong contract.

```php
interface DocumentReader { public function read(DocumentId $id): string; }

final class AuthorizedDocumentReader implements DocumentReader
{
    public function __construct(
        private DocumentReader $inner,
        private Authorization $authorization,
        private CurrentActor $actor,
    ) {}

    public function read(DocumentId $id): string
    {
        $this->authorization->assertCanRead($this->actor->id(), $id);
        return $this->inner->read($id);
    }
}
```

Protection proxy giúp đặt policy tại boundary này, nhưng không thay authorization ở mọi access path. Nếu cùng dữ liệu còn được đọc qua export/job/alternate API, policy phải được áp dụng ở đúng domain/resource boundary chứ không chỉ một decorator tình cờ.

## Các biến thể và chi phí

- **Virtual/lazy proxy:** tạo resource nặng khi lần đầu dùng; phải xử lý concurrent initialization, exception retry và object lifecycle.
- **Caching proxy:** xác định key, TTL, invalidation, tenant/permission dimension và stale behavior; cache có thể trả dữ liệu đã revoke nếu key/policy sai.
- **Remote proxy:** che transport call nhưng không làm network thành local call; timeout, retry, serialization, partial failure và idempotency vẫn lộ qua behavior.
- **Protection proxy:** kiểm quyền trước operation; phải tránh time-of-check/time-of-use khi quyền hoặc resource có thể đổi.

Proxy khác Adapter: Adapter chuyển interface, Proxy chủ yếu kiểm soát access qua interface tương thích. Proxy khác Decorator ở ý đồ; Decorator thường thêm behavior compositionally, còn proxy thường giữ reference/identity/creation control cho subject. Ranh giới không tuyệt đối trong implementation.

Lazy-loading ORM proxy không chứng minh mọi service provider deferred loading là Proxy pattern; cần chỉ ra object thay thế, subject contract và access interception thực tế. Dùng proxy khi caller cần contract thống nhất nhưng việc tạo/gọi/kiểm soát subject cần trì hoãn hoặc quản lý. Nếu nó che network trip, hidden query hay side effect, đặt observability và API đủ tường minh.
