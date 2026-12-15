---
title: "Laravel category tree: adjacency list, recursive query và nested set"
excerpt: "Chọn mô hình cây theo read/write ratio, move frequency và database engine; tránh N+1 và bảo vệ invariant khi đổi parent."
date: 2026-04-18
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-laravel-nested-sets.webp
tags: [laravel, database, tree, nested-sets, modeling]
---

Không có một schema cây tốt cho mọi workload. Hãy xác định thao tác chính: lấy direct children, ancestor path, toàn bộ subtree, move node, sort siblings, hay concurrent edits. N+1 thường đến từ recursive relation call trong loop, không phải adjacency list tự thân “chậm”.

## Các representation

**Adjacency list** lưu `parent_id`. Đơn giản, move node thường đổi một FK; lấy subtree tùy DB có recursive CTE, hoặc application phải query theo tầng. Index `(tenant_id, parent_id, position)` hỗ trợ sibling lookup. Với Laravel, eager load giới hạn depth chỉ giảm N+1 đến depth đó; recursive CTE/package có semantics riêng.

**Nested set** lưu interval như `lft/rgt`; descendant query là range, nhưng insert/move có thể cập nhật nhiều boundary và lock nhiều row. Đọc subtree thuận tiện khi cây ít thay đổi; concurrent moves cần transaction/locking và kiểm consistency interval.

**Closure table** lưu `(ancestor_id, descendant_id, depth)`, cho ancestor/descendant query rõ và hỗ trợ nhiều path nếu model thành DAG; đổi lại mỗi move cập nhật nhiều relation rows. **Materialized path** lưu path/encoded ancestry, dễ lấy ancestor/subtree theo prefix nhưng đổi parent thường sửa mọi descendant.

## Chọn cho ứng dụng Laravel

| Workload | Hướng cân nhắc | Rủi ro chính |
| --- | --- | --- |
| Cây nhỏ, move thường xuyên, query theo parent | Adjacency list | Recursive traversal/query và cycle prevention |
| Đọc subtree nhiều, cấu trúc đổi ít | Nested set | Write amplification, concurrent move, rebuild/repair |
| Query ancestor thường, cần depth/path | Closure table | Storage/maintenance của transitive relations |
| Cần prefix path và đổi cây theo batch | Materialized path | Escaping, path length, rewrite subtree |

Laravel core không tự áp một nested-set model. Package cụ thể quyết định migration, APIs, locking, scope/tenant behavior và version compatibility; đọc docs/source package đang cài thay vì coi package là “standard ngành”.

Mọi representation cần constraints: node không làm parent của chính nó, không tạo cycle, tenant boundary không bị xuyên, position/order deterministic. Test create/move/delete subtree dưới transaction, rollback giữa thao tác, hai concurrent moves, empty root, deep tree và consistency rebuild. Với bảng lớn đo query plan/index/rows changed và lock duration; không so “một query” với “nhiều query” nếu một truy vấn range đang khóa/scan nhiều hơn.
