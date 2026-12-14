---
title: "Multi-tenancy trong Laravel: cô lập dữ liệu, context và vận hành"
excerpt: "Thiết kế multi-tenancy an toàn trong Laravel 13: chọn mô hình lưu trữ, resolve tenant, cô lập query/cache/job, migration và test chống rò rỉ dữ liệu."
date: 2026-11-22
category: Advanced Laravel
image: /prezet/img/ogimages/series-laravel-advanced-multi-tenancy.webp
tags: [laravel, multi-tenancy, security, database, architecture]
order: 17
---

Multi-tenancy cho nhiều khách hàng dùng chung một ứng dụng nhưng dữ liệu cần được cô lập. Tenant isolation là ranh giới bảo mật: lỗi scope có thể làm lộ dữ liệu chéo khách hàng. Laravel cung cấp middleware, container, Eloquent scopes, policies, queues và migrations để triển khai; framework không tự đảm bảo mọi query đều đúng tenant.

## 1. Chọn mô hình dữ liệu

| Mô hình | Ưu điểm | Chi phí/rủi ro |
|---|---|---|
| Shared schema, `tenant_id` | Chi phí thấp, query/report thuận | Cần enforce scope/constraint ở mọi đường truy cập |
| Database/schema mỗi tenant | Isolation và backup theo tenant rõ hơn | Connection, migrations, pooling và vận hành phức tạp |
| Hybrid | Linh hoạt cho tenant lớn/regulated | Nhiều đường đi và kiểm thử hơn |

Chọn theo isolation/compliance, số tenant, kích thước lệch nhau, backup/restore, query chéo tenant và khả năng vận hành. Đừng chọn chỉ vì số lượng tenant dự kiến.

## 2. Resolve context một lần, tin cậy

Tenant có thể được xác định từ verified domain/subdomain hoặc membership đã xác thực; không lấy `tenant_id` từ body rồi tin. Middleware resolve tenant, xác minh user là thành viên và gắn immutable `TenantId` vào request context. Route model binding phải scope trong tenant; trả 404 hoặc 403 theo policy nhất quán để tránh enumeration.

```php
Route::middleware(['auth', ResolveTenant::class])->group(function () {
    Route::get('/projects/{project}', [ProjectController::class, 'show']);
});

// Query có scope rõ, đồng thời policy vẫn kiểm tra actor/action.
$project = Project::query()
    ->where('tenant_id', $tenantId->value)
    ->findOrFail($id);
$this->authorize('view', $project);
```

Global scope giảm quên filter nhưng có thể bị bỏ qua bởi raw SQL, `withoutGlobalScopes()`, maintenance command hoặc query builder. Dùng nhiều lớp: repository/query boundary, policy, DB constraints và tenant-aware test. Không xem scope là authorization duy nhất.

## 3. Constraint và transaction

Trong shared schema, cân nhắc unique key composite `(tenant_id, external_id)` và foreign key/unique composite để quan hệ không thể nối nhầm tenant. Mọi transaction ghi phải dùng tenant đã resolve; không cho client chuyển tenant giữa các bước. Với database-per-tenant, chọn connection theo context có kiểm soát, đảm bảo connection được reset giữa request/job và không giữ tenant connection trong singleton.

## 4. Cache, queue, files và search

Tenant dimension phải có trong cache key, lock key, rate-limit key, search index/document, storage path và idempotency scope. Job chứa `tenant_id` rõ ràng, khôi phục context khi handle và xác minh record thuộc tenant; không trông chờ HTTP middleware chạy trong queue worker. Scheduled jobs phải iterate tenant có giới hạn, checkpoint và isolation phù hợp.

```php
Cache::remember("tenant:{$tenantId}:project:{$projectId}", 300, fn () =>
    Project::where('tenant_id', $tenantId)->findOrFail($projectId)
);
```

## 5. Migration và lifecycle tenant

Shared schema migration thường áp dụng toàn bộ tenant một lần; large backfill chạy theo batch và có thể resume. Database-per-tenant cần registry phiên bản schema, migration concurrency limit, retry, theo dõi tenant thất bại và chiến lược tenant mới. Provisioning, suspension, data export/delete, backup/restore và tenant domain changes là use case cần audit.

## 6. Test rò rỉ chéo tenant

Tạo ít nhất hai tenant với ID dữ liệu trùng/đan xen. Test list, detail, nested route, search, export, bulk update/delete, queue, cache invalidation và file download từ tenant A không đọc/ghi được tenant B. Test admin/support impersonation có audit trail, hết hạn và phạm vi rõ. Thử raw queries và model scope bypass trong review.

## 7. Tài liệu tham khảo

* [Authorization](https://laravel.com/docs/13.x/authorization)
* [Database](https://laravel.com/docs/13.x/database)
* [Queues](https://laravel.com/docs/13.x/queues)

## 8. Tenant context trong mọi entry point

Tenant context không chỉ đến từ HTTP: CLI commands, scheduler, queue, webhook, broadcast authorization, console/admin tools và import/export đều cần một quy tắc resolve. Webhook nên map provider account/domain sang tenant qua record đã xác thực, không tin custom header gửi từ client. Artisan command bắt buộc chọn tenant rõ ràng hoặc iterate danh sách tenant có phân trang; thao tác không có tenant context phải fail closed.

Nếu dùng package multi-tenancy, xem cách package chuyển DB connection, cache prefix, filesystem, queue context và transaction. Kiểm tra cleanup khi exception/worker reuse. Middleware không bao phủ callback chạy ngoài request. Ghi tenant ID vào audit event, nhưng không dùng giá trị do người dùng nhập làm authorization proof.

## 9. Tenant lifecycle và data governance

Provisioning cần state machine (`provisioning`, `active`, `suspended`, `deleting`) để request không tới tenant DB chưa sẵn sàng. Suspension cần policy cho job đang chạy, webhook, signed URLs và login. Offboarding gồm export, retention, deletion/anonymization, backup expiry và chứng cứ audit; backup restore theo tenant cần kiểm tra tránh phục hồi nhầm dữ liệu chéo tenant.

## 10. Tác động lên query và observability

Mọi index/query hot path cần `tenant_id` theo predicate/order. Composite index bắt đầu từ key pattern thực tế; cardinality tenant phân bố lệch có thể gây hot tenant. Capacity/limits cần per-tenant fairness để một khách hàng không chiếm hết workers/DB. Metrics dùng tenant tier/plan hữu hạn thay tenant ID thô để tránh cardinality explosion; log/trace giữ tenant identifier đã kiểm soát truy cập.

## 11. Quyết định isolation

Shared DB giảm chi phí nhưng blast radius cao; DB riêng giảm một số rủi ro và tiện backup, nhưng connection/migration/monitoring tăng theo tenant. Schema-per-tenant có thể chạm giới hạn catalogue/migration. Thiết kế cần nêu compliance boundary, encryption/key strategy, restore objective và support access. Rà soát bằng threat model và thử restore, không chỉ dựa vào kiến trúc diagram.
