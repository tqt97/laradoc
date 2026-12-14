---
title: "Facade Pattern: API đơn giản tại ranh giới subsystem"
excerpt: "Đơn giản hóa use case mà không biến facade thành god object hoặc che giấu lỗi và policy quan trọng."
date: 2026-04-18
category: Design pattern
image: /prezet/img/ogimages/blogs-design-pattern-facade-pattern.webp
tags: [design-patterns, structural, architecture]
---

Facade cung cấp một entry point có ý nghĩa nghiệp vụ cho subsystem gồm nhiều collaborator. Mục tiêu là giảm coupling của caller với thứ tự phối hợp nội bộ, không phải “một class bao mọi class”. Một facade tốt giữ orchestration ở đúng boundary và để dependency/error contract nhìn thấy được.

```php
final class PublishArticle
{
    public function __construct(
        private ArticleRepository $articles,
        private SearchIndexer $indexer,
        private EventPublisher $events,
    ) {}

    public function publish(ArticleId $id): void
    {
        $article = $this->articles->get($id);
        $article->publish();
        $this->articles->save($article);
        $this->events->publish(new ArticlePublished($id));
    }
}
```

Đây là orchestration boundary cho một use case; nếu event phải chỉ xuất hiện sau commit, dùng after-commit/outbox phù hợp thay vì phát trước khi transaction bền vững. Facade không tự tạo atomicity giữa repository, search index và broker.

## Ranh giới với pattern khác

- **Adapter** chuyển interface của collaborator sang contract caller mong đợi.
- **Facade** gom nhiều thao tác thành API cấp cao hơn.
- **Mediator** điều phối tương tác giữa peer objects, thường giảm tham chiếu trực tiếp giữa chúng.
- **Service layer/use case** tổ chức hành động ứng dụng; nhiều service layer có thể đóng vai trò facade nhưng mục đích kiến trúc không hoàn toàn đồng nhất.

Laravel Facades là cơ chế truy cập static-looking tới service được resolve từ container; chúng không phải bằng chứng rằng mọi class `*Facade` trong ứng dụng đều có thiết kế tốt. Dùng facade khi nó thật sự làm call site rõ và phù hợp conventions của framework. Nếu caller cần dependency rõ, test isolated hoặc nhiều implementation, constructor injection thường minh bạch hơn.

Facade trở thành god object khi có nhiều thao tác không liên quan, nhiều cờ chế độ, policy ẩn hoặc caller buộc phải phụ thuộc một bề mặt quá rộng. Giữ facade nhỏ theo capability/use case; tách subsystem khi ownership và lý do thay đổi khác nhau. Đừng bắt exception tổng quát rồi trả success giả để làm API trông đơn giản.
