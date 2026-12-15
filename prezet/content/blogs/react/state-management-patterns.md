---
title: "React State Management: ownership, source of truth và invalidation"
excerpt: "Chọn local state, context, external store hay server cache theo ai sở hữu dữ liệu, ai cập nhật và cách đồng bộ khi lỗi."
date: 2026-04-18
category: React
image: /prezet/img/ogimages/blogs-react-state-management-patterns.webp
tags: [react, state-management, architecture, frontend]
---

“Global state” không phải một loại dữ liệu duy nhất. Trước khi chọn library, xác định source of truth, phạm vi consumer, vòng đời, tần suất update, persistence và conflict policy. Đẩy mọi thứ vào một store duy nhất làm cache, UI state và server state chia sẻ invalidation semantics không phù hợp.

| Dữ liệu | Owner thường phù hợp | Câu hỏi cần trả lời |
| --- | --- | --- |
| Input đang nhập, modal, tab | Component/feature local state | Reset khi unmount/đổi entity thế nào? |
| Theme, locale, session identity đã xác thực | Context/provider hoặc app store | Ai có quyền đổi, propagation scope và security boundary? |
| API entities, query result | Server-state cache hoặc loader | Stale time, refetch, dedupe, mutation invalidation và offline behavior? |
| URL filters, pagination, selected tab cần share/bookmark | URL/search params | Back/forward và deep link có khôi phục state đúng không? |
| Form draft lớn | Form state library/local feature | Dirty/touched/errors, validation timing, server conflict? |

Context truyền value qua tree; consumer có thể render lại khi provider value identity đổi. Nó không “render mọi descendant” vô điều kiện: memoization, component boundaries và subscription shape ảnh hưởng. Tách context theo update frequency/ownership và giữ provider value ổn định khi hợp lý; external store với selector hữu ích khi nhiều consumer cần subscribe phần nhỏ state có update thường xuyên.

Server state là snapshot có nguồn authoritative ở server, có latency, stale window và invalidation. Query cache cần key gồm mọi dimension ảnh hưởng response (tenant, filter, locale, permission), chống race khi đổi query và xử lý optimistic update rollback. Redux/Zustand/Context không tự cung cấp những semantics này; thư viện query không thay business authorization hoặc server validation.

## Quy trình chọn

1. Vẽ writer/readers và xác định authoritative owner.
2. Giữ state gần nơi dùng nhất; promote lên parent/URL/store chỉ khi có consumer hoặc lifecycle rõ.
3. Xác định update conflict, reset, persistence và error/loading state.
4. Đo re-render trước khi tối ưu selector/memoization.

Test chuyển account/tenant để không lẫn cache, stale response về sai thứ tự, optimistic mutation fail, refresh/back-forward, unmount cleanup và hydration. Nếu app chỉ có vài state nhỏ, `useState`/`useReducer` thường tốt hơn thêm global library.
