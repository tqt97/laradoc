---
title: "Refactor Dead Code và Speculative Generality – Xóa đúng phần, giữ contract cần thiết"
excerpt: "Xác nhận code thực sự không còn được dùng, gỡ abstraction/feature flag có kiểm soát và tránh phá dynamic caller, public API, queue payload hay compatibility."
category: Refactoring
date: 2026-12-14
order: 13
image: /prezet/img/ogimages/series-refactoring-refactor-dead-code.webp
---

Dead Code là code không còn tham gia behavior được hỗ trợ: nhánh không thể chạy, method không có caller, config/flag đã hết vòng đời hoặc implementation bị thay thế. Speculative Generality là abstraction/hook/option được tạo cho nhu cầu tương lai chưa được chứng minh. Xóa code có thể giảm maintenance cost, nhưng “không tìm thấy reference” không chứng minh “không có consumer”.

## 1. Phân loại trước khi xóa

- Code unreachable theo control flow hoặc feature đã ngừng: ứng viên xóa.
- Public API/package method: có thể không có caller trong repo nhưng vẫn là contract bên ngoài.
- Dynamic dispatch/reflection/container binding: caller không xuất hiện dưới dạng static reference.
- Queue/event/database serialized type: consumer cũ hoặc dữ liệu tồn tại sau deploy.
- Feature flag/config: có thể được set từ environment, admin UI hay remote config.

Ghi rõ phạm vi hỗ trợ, thời gian lưu payload/dữ liệu và owner của contract. Static search là bước đầu, không phải bằng chứng duy nhất.

## 2. Thứ tự xóa ít rủi ro

1. Tìm static references, route, container bindings, config keys, event listeners, reflection và test fixtures.
2. Xác nhận deployment/worker versions chạy song song và payload còn tồn tại.
3. Nếu cần, log/metric việc sử dụng trong một cửa sổ đủ bao phủ traffic/batch/seasonal job; không ghi secrets hoặc dữ liệu nhạy cảm.
4. Gỡ caller/route/flag consumer trước, deploy và quan sát.
5. Xóa implementation/config sau khi compatibility window đóng; cập nhật docs và migration.

Không instrument mọi method vô hạn chỉ để chắc chắn. Với code private thuần và không có dynamic boundary, repository search + compile/static analysis + tests có thể đủ.

## 3. Feature flag cần lifecycle

Mỗi flag nên có owner, lý do, ngày/điều kiện kết thúc, behavior khi thiếu giá trị và test cho cả nhánh nếu còn được hỗ trợ. Flag rollout đã ổn định cần được loại bỏ nhánh cũ sau khi metric/rollback window hoàn tất; giữ hai path lâu dài làm tăng ma trận test và có thể khiến path cũ mục nát.

Không xóa flag khẩn cấp hoặc rollback switch khi hệ thống chưa có cơ chế thay thế. Trước khi gỡ, xác nhận remote config/cache/deployment đã ngừng phát giá trị đó và config parser không âm thầm bỏ qua typo.

## 4. Speculative Generality và abstraction thực dụng

Một interface chỉ có một implementation không mặc nhiên là sai: nó có thể là boundary cho provider, filesystem hoặc test seam có semantics độc lập. Câu hỏi là abstraction có client/capability thật, có contract ổn định, và có giảm dependency hay không.

Ứng viên thường gặp: generic repository chỉ forward mọi Eloquent call, factory cho một class không có variation, nhiều option chưa ai dùng, base class với hook rỗng, hoặc helper framework-wide được gọi một lần. Xóa chúng nếu không có extension contract cần giữ; inline code vào caller khi flow ngắn hơn và ownership rõ.

Đừng gom nhiều provider vào một generic interface chỉ vì có cùng `execute()`. Nếu lỗi, retry, idempotency và result semantics khác nhau, abstraction chung có thể làm mất thông tin cần thiết.

## 5. Git history và rollback không thay thế compatibility plan

Git giúp phục hồi source, nhưng không khôi phục được API consumer đã deploy, queued job đã serialize class cũ, DB field đã drop hay client đã nhận event schema mới. Với package/public endpoint, dùng deprecation/versioning. Với schema/message, dùng expand-contract và giữ reader tương thích trong thời gian payload cũ có thể tồn tại.

Xóa code không cần migration nếu state không đổi; ngược lại, đổi tên class được serialize có thể cần migration/adapter dù diff chỉ một dòng. Đánh giá persistence và external contracts, không chỉ kích thước diff.

## Checklist

1. Static, dynamic và external callers đã được cân nhắc chưa?
2. Flag/config có nguồn runtime bên ngoài repository không?
3. Queue/event/cache/DB còn chứa representation cũ không?
4. Compatibility window, telemetry và tiêu chí kết thúc đã rõ chưa?
5. Abstraction giữ lại bảo vệ boundary nào cụ thể?
6. Xóa code có thể rollback bằng source thôi, hay cần data/API plan?

Refactoring dead code tốt thường là deletion, nhưng phải có bằng chứng và giới hạn contract rõ. Không giữ code “phòng khi tương lai” vô thời hạn; cũng không đánh đồng search không ra với an toàn để xóa.
