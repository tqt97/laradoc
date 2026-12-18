# Metadata nội dung và liên kết biên tập

Các trường dưới đây là tùy chọn, có thể thêm vào YAML frontmatter của Markdown:

```yaml
laravel_version: "12"
verified_at: "2026-12-18"
examples_verified_at: "2026-12-18"
prerequisites:
  - /blogs/laravel/laravel-fundamentals-overview
outcomes:
  - Thiết kế được luồng xử lý phù hợp
related:
  - /blogs/laravel/laravel-queue
replaces: /blogs/laravel/old-queue-guide
```

- `laravel_version`, `verified_at` và `examples_verified_at` hiển thị phiên bản Laravel, ngày rà soát nội dung và ngày kiểm tra ví dụ code. Chỉ khai báo ngày kiểm chứng ví dụ khi code đã được chạy hoặc kiểm tra tương đương.
- `prerequisites` nhận đường dẫn nội bộ bắt đầu bằng `/` hoặc URL đầy đủ; các giá trị được hiển thị thành liên kết.
- `related` nhận URL nội bộ đầy đủ, ví dụ `/blogs/laravel/laravel-queue` hoặc `/knowledge/laravel-security`; tài liệu cùng loại được ưu tiên trong danh sách liên quan.
- `replaces` nhận đường dẫn nội bộ hoặc URL của bài cũ.
- Trên file `index.md` của series, `prerequisites` mô tả kiến thức nền và `outcomes` là danh sách kết quả học tập; các kết quả được hiển thị trên thẻ series.

Khi tạo bài bằng `php artisan prezet:make`, chọn tìm tài liệu liên quan để nhận gợi ý. Có thể chạy lại thủ công:

```bash
php artisan content:suggest-links prezet/content/blogs/example.md
```

Lệnh chỉ gợi ý theo mức trùng từ khóa; người biên tập cần kiểm tra tính phù hợp trước khi đưa đường dẫn vào metadata. Chạy `php artisan content:validate` để kiểm tra metadata và nội dung.

Sau khi triển khai migration mới, chạy `php artisan migrate` và `composer prezet-index` để dựng lại chỉ mục tìm kiếm nội dung. Dùng `composer prezet-index` sau khi cập nhật Markdown để nội dung tìm kiếm được làm mới.
