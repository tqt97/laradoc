---
title: "Filesystem và Upload File trong Laravel: Disk, Quyền truy cập và Bảo mật"
excerpt: "Chọn disk phù hợp, validate upload và kiểm soát quyền đọc file; hiểu lỗi partial write, URL công khai và khác biệt local với object storage."
date: 2026-02-11
order: 8
category: Laravel
tags: [laravel, filesystem, upload, storage, security]
---

Filesystem abstraction cho phép ứng dụng dùng chung API với local disk, SFTP hoặc object storage như S3. Abstraction giúp đổi driver, nhưng không làm các backend có cùng độ trễ, tính nhất quán, quyền truy cập hay khả năng rollback.

## Disk, path và visibility

Disk là cấu hình driver và root/credentials; path là vị trí tương đối bên trong disk. Dùng `Storage` facade thay vì ghép đường dẫn máy chủ. Tách disk private và public theo loại dữ liệu, không theo tiện lợi của controller.

```php
use Illuminate\Support\Facades\Storage;

$path = $request->file('document')->store("users/{$user->id}/documents", 'private');

Storage::disk('private')->exists($path);
```

File chứa thông tin riêng tư nên ở disk private và chỉ được tải sau khi server xác thực, authorize và cấp stream/download. `storage:link` đưa nội dung public disk ra web; file ở đó nên được xem là công khai. URL khó đoán không phải authorization.

## Validate và đặt tên an toàn

Validate loại nội dung, kích cỡ, số lượng và quyền sở hữu trước khi xử lý file. Client gửi filename và MIME type không đáng tin; không dùng trực tiếp filename làm path hoặc tên file tin cậy. Tạo tên ngẫu nhiên/UUID, lưu metadata cần thiết vào DB, giới hạn extension và xử lý format bằng parser phù hợp.

```php
$validated = $request->validate([
    'document' => ['required', 'file', 'mimes:pdf,png,jpg', 'max:10240'],
]);

$path = $validated['document']->store("users/{$user->id}/documents", 'private');
```

Rule `mimes` kiểm tra loại nội dung theo cơ chế Laravel/PHP; nó không chứng minh file vô hại. Với ảnh, cân nhắc giải mã/re-encode; với file cần quét virus, đưa qua pipeline riêng và chỉ cho tải sau khi đạt trạng thái an toàn. Không cho upload thực thi code vào web root.

## Lưu file và DB không phải một transaction

Database transaction không rollback object storage. Nếu upload thành công nhưng insert DB thất bại, có thể còn orphan file; nếu DB commit trước rồi upload lỗi, record có thể trỏ tới file không tồn tại. Thiết kế trạng thái pending/ready, quy trình cleanup và retry; tránh giả định hai hệ thống commit nguyên tử.

Khi thay file, lưu path mới và cập nhật DB theo trình tự có thể phục hồi, sau đó xóa file cũ qua job/reconciler. Không xóa file cũ trước khi DB chắc chắn trỏ sang file mới. Job cleanup nên idempotent và kiểm tra file còn được tham chiếu hay không.

## Local và object storage khác nhau

Local disk nằm trên filesystem của một instance, có thể mất khi container thay thế hoặc không chia sẻ giữa nhiều node. Object storage thường bền và chia sẻ được, nhưng có độ trễ, lỗi mạng, eventual visibility tùy provider, chi phí request/egress và policy riêng. Signed URL cho phép cấp quyền tạm thời; TTL, scope và lộ URL đều cần được cân nhắc.

Không lưu absolute local path vào database; lưu disk/key và metadata, hoặc một identifier domain. Khi cần chuyển provider, di chuyển dữ liệu và cập nhật tham chiếu theo chiến lược có thể retry. Tránh tạo URL công khai cho object private chỉ để frontend tiện tải.

## Download private và signed URL

Endpoint download phải resolve file từ record thuộc tenant hiện tại, authorize policy rồi mới trả stream. Không nhận path/disk tùy ý từ query string: điều đó có thể mở đường path traversal hoặc đọc file của tenant khác. Signed URL phù hợp khi browser tải trực tiếp từ private object storage; URL là bearer capability cho đến khi hết hạn, nên TTL ngắn và không ghi vào analytics/log. Nếu cần revoke ngay, dùng endpoint authorize hoặc provider policy thay cho URL dài hạn.

```php
public function download(PrivateDocument $document)
{
    $this->authorize('view', $document);

    abort_unless(Storage::disk($document->disk)->exists($document->path), 404);

    return Storage::disk($document->disk)->download(
        $document->path,
        $document->download_name,
        ['Content-Type' => $document->safe_mime_type],
    );
}
```

## Luồng upload production và reconciliation

Luồng có thể gồm: authenticate → authorize upload cho resource → validate size/content → ghi file private → quét malware/re-encode → lưu metadata với trạng thái `pending_scan` → đánh dấu `ready` → cấp quyền tải. File chưa scan không nên public. Giới hạn quota theo user/tenant để giảm storage abuse.

Với upload lớn, tránh đọc toàn bộ nội dung vào memory; dùng streamed API và giới hạn ở reverse proxy/PHP lẫn validator. Lưu metadata như size, checksum, MIME đã xác nhận, disk/key, uploader và retention; không dùng `original_name` làm path. Vì DB và disk không cùng transaction, chạy reconciliation tìm record pending quá lâu, file orphan, record trỏ file mất và file hết hạn. Cleanup phải idempotent và kiểm tra file còn được reference hay không.

## Kiểm thử và vận hành

`Storage::fake()` giúp test hành vi upload, file tồn tại và đường dẫn mà không ghi vào disk thật. Kiểm tra thêm authorization, file sai định dạng/quá lớn, lỗi lưu và cleanup. Fake không kiểm chứng IAM, bucket policy, CORS, signed URL thật hay eventual consistency; các phần đó cần kiểm tra cấu hình/integration ở môi trường phù hợp.

Test download của user đúng/sai tenant, record hoặc object không tồn tại, và tên download được sanitize. Mock scanner để chắc file không chuyển `ready` khi scan fail. Thêm smoke test với bucket sandbox để kiểm tra credentials, permission, encryption và lifecycle policy; tránh chạy test có khả năng xóa dữ liệu trên production.

Theo dõi dung lượng, lỗi upload, thời gian lưu, file orphan và kết quả antivirus. Có chính sách retention/xóa dữ liệu và backup phù hợp; xóa record DB không tự xóa file liên quan.

## Checklist ôn tập

1. Chọn disk public/private cho avatar, hóa đơn và tài liệu cá nhân.
2. Viết upload endpoint không tin filename, không cho bypass authorization.
3. Vẽ các trạng thái khi upload thành công nhưng DB fail và ngược lại.
4. Viết cleanup idempotent và test bằng `Storage::fake()`.

Tham khảo: [File Storage](https://laravel.com/docs/13.x/filesystem), [Validation](https://laravel.com/docs/13.x/validation), [Signed URLs](https://laravel.com/docs/13.x/urls#signed-urls).
