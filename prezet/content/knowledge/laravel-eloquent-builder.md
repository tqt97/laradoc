---
title: "Laravel Eloquent & Builder: Chinh phục ORM"
description: "Đi sâu vào mã nguồn của Eloquent, cơ chế hoạt động của Query Builder, các kỹ thuật quan hệ phức tạp và tối ưu hóa truy vấn trong Laravel"
date: 2026-02-17
tags: [laravel, eloquent, orm, database, sql, architecture]
image: /prezet/img/ogimages/knowledge-laravel-eloquent-builder.webp
---

> Eloquent là Active Record ORM với query builder và lifecycle riêng. Cú pháp ngắn không đảm bảo SQL tốt: cần hiểu query, model events, scopes, hydration và transaction boundary.

## Người mới bắt đầu (Beginner)

<details>
  <summary>Q1: Eloquent Model thực chất là gì?</summary>

  **Trả lời:**
  Là một class implement mẫu thiết kế **Active Record**. Mỗi instance của Model đại diện cho một hàng trong table, và class Model chứa các method để thao tác với table đó.
</details>

<details>
  <summary>Q2: Phân biệt `get()` và `all()`.</summary>

  **Trả lời:**
  - `all()`: convenience API lấy toàn bộ row khớp global scopes hiện hành; vẫn có thể tốn RAM/latency lớn và không phù hợp bảng lớn.
  - `get()`: execute Builder sau khi áp điều kiện/projection; vẫn materialize kết quả thành Eloquent Collection. Dùng pagination/keyset/chunking khi cần giới hạn memory.
</details>

## Trung cấp (Intermediate)

<details>
  <summary>Q1: "Magic Methods" đóng vai trò gì trong Eloquent?</summary>

  **Trả lời:**
  Model magic access phân giải attribute, cast, accessor hoặc relation theo framework behavior. `$user->name` không luôn là column lookup; relation access có thể trigger lazy query và accessor/cast có thể thực hiện conversion/cost. Khi debug, phân biệt raw attributes, cast value và loaded relation; đừng dùng magic access để che I/O trong loop.
</details>

<details>
  <summary>Q2: Giải thích cơ chế "Local Scopes" và "Global Scopes".</summary>

  **Trả lời:**
  - **Local Scope:** Method bắt đầu bằng `scope`, dùng để gom nhóm các điều kiện query hay dùng (ví dụ: `scopeActive`). Gọi: `User::active()->get()`.
  - **Global Scope:** tự áp điều kiện cho query áp dụng scope đó, trừ khi được remove/disable rõ; `SoftDeletes` là ví dụ. Đây là implicit filter, nên review `withoutGlobalScopes()`/raw query và xác nhận tenant/security scope không bị bypass.
</details>

<details>
  <summary>Q3: Quan hệ "Has Many Through" dùng khi nào?</summary>

  **Trả lời:**
  Dùng để truy cập quan hệ từ xa qua một model trung gian. Ví dụ: `Project` -> `Environment` -> `Deployment`. Để lấy tất cả deployments của một project, ta dùng `hasManyThrough`.
</details>

## Nâng cao (Advanced)

<details>
  <summary>Q1: Eloquent khởi tạo Query Builder như thế nào? (Internals)</summary>

  **Trả lời:**
  Khi bạn gọi một method static (ví dụ `User::where(...)`), magic method `__callStatic` sẽ được kích hoạt. Nó khởi tạo một instance của model, gọi `newQuery()`, và forward lời gọi tới đối tượng `Eloquent\Builder`.
</details>

<details>
  <summary>Q2: Phân tích hiệu năng của Polymorphic Relationships (Quan hệ đa hình).</summary>

  **Trả lời:**
  Polymorphic relation dùng cặp type/id (hoặc morph map) để một child liên kết nhiều parent type. Schema đó thường không thể dùng một FK thông thường tham chiếu nhiều parent tables; cân nhắc orphan cleanup, type migration và integrity ở app/DB design. Index theo `(morph_type, morph_id)`/query shape và kiểm tra cardinality; performance không mặc định chậm hơn bảng riêng. Morph map giúp ổn định type value thay vì lưu PHP class name như data contract.
</details>

<details>
  <summary>Q3: Kỹ thuật "Custom Casts" (PHP 8 Attribute style).</summary>

  **Trả lời:**
  Custom cast encapsulate mapping attribute ↔ PHP value; accessor/mutator dùng `Attribute` là cơ chế riêng cho property behavior. Cân nhắc null/invalid legacy data, dirty tracking, serialization, query predicates và mutable cast objects. Cast lúc đọc không tự validate raw SQL writes.
</details>

## Kiến trúc sư (Architect)

<details>
  <summary>Q1: Khi nào nên kế thừa `Eloquent\Builder` để viết Custom Builder?</summary>

  **Trả lời:**
  Custom Eloquent Builder hữu ích khi một nhóm query operation ổn định, model-specific và có nhiều callers; local scopes có thể đủ cho query nhỏ. Tách Builder không tự làm đúng SRP hay tối ưu SQL; giữ return/query semantics rõ và test query shape.
</details>

<details>
  <summary>Q2: Thiết kế hệ thống "Auditing" tự động lưu vết thay đổi model dùng Eloquent Observers.</summary>

  **Trả lời:**
  Observer/model events có thể ghi audit cho save lifecycle, nhưng bulk query, raw SQL, DB cascade và path không hydrate model có thể không phát model event. Xác định nguồn audit authoritative, transaction consistency, actor/context, sensitive-field redaction, integrity và retention. Dùng dirty/change APIs đúng lifecycle/version; không giả định `getOriginal()` trong mọi event luôn là snapshot pre-update, hãy test old/new values theo framework lifecycle.
</details>

## Câu hỏi Phỏng vấn (Interview Style)

<details>
  <summary>Q: Tại sao không nên dùng `Model::count()` bên trong vòng lặp?</summary>

  **Trả lời:**
  Nếu gọi `Model::count()` trong loop thì mỗi lần thường phát query COUNT riêng; 1000 iteration có thể thành 1000 round-trips. Nếu cần relation counts cho collection, `withCount()`/aggregate query thường phù hợp; chỉ load rows rồi count in-memory khi data đó vốn đã cần và bounded.
</details>

<details>
  <summary>Q: Làm thế nào để thực hiện query "Subquery select" bằng Eloquent?</summary>

  **Trả lời:**
  Dùng method `addSelect()` truyền vào một closure hoặc một đối tượng Builder khác. Ví dụ: lấy tên bài viết mới nhất ngay trong query danh sách user.
</details>

## Mẹo và thủ thuật

- **SQL debugging:** Dùng query listener/DB tools để quan sát SQL và bindings; redact secrets/PII. Helper như `toRawSql()` phụ thuộc framework version và output debug không nên copy vào log production.
- **Lazy-loading guard:** Có thể bật `preventLazyLoading()` ở local/test để phát hiện N+1; chọn throw/log behavior theo environment. Lazy loading đôi khi có chủ đích, nên sửa theo endpoint chứ không eager-load tràn lan.
