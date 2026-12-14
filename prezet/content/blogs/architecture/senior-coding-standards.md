---
title: "Debugging Senior: Từ triệu chứng đến giả thuyết có thể kiểm tra"
excerpt: "Một quy trình trace lỗi qua input, state, side effect và boundary; tránh kết luận từ stack trace hoặc số đo chưa đủ bằng chứng."
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-senior-coding-standards.webp
tags: [architecture, debugging, observability, engineering-practice]
---

## Debug bắt đầu bằng điều đã quan sát

Một báo cáo “đơn đã hủy nhưng vẫn bị tính phí” có thể do request lặp, callback đến trễ, status sai hoặc hiển thị stale. Trước khi sửa, ghi lại actor, input, thời điểm, trạng thái trước/sau, response và side effect có thể đã commit. Tách dữ kiện quan sát được khỏi giả thuyết; stack trace cho biết đường gọi, không tự chứng minh nguyên nhân nghiệp vụ.

## Quy trình điều tra có thể lặp lại

1. **Giới hạn phạm vi:** chọn một request/job bằng request ID, order ID nội bộ hoặc attempt ID đã redact. Ghi version ứng dụng, thời gian, timezone và dependency liên quan.
2. **Lập giả thuyết cạnh tranh:** ví dụ UPDATE không khớp điều kiện; transaction rollback; provider đã nhận request nhưng response timeout; UI đọc cache cũ.
3. **Dự đoán bằng chứng:** mỗi giả thuyết cần một quan sát khác nhau — affected rows, transaction outcome, provider lookup, cache version.
4. **Tạo fixture nhỏ:** giữ input/state giống lỗi, thay dependency khó kiểm soát bằng fake ở test; tái hiện trước khi sửa.
5. **Sửa nguyên nhân và kiểm invariant:** không chỉ làm response trông đúng; kiểm dữ liệu đã commit và side effect không bị nhân đôi.
6. **Thêm quan sát thiếu:** structured log/metric tại boundary cần thiết, có correlation ID và field đã kiểm soát.

Nếu nhiều giả thuyết cùng phù hợp với log hiện tại, kết luận là chưa đủ dữ liệu. Thêm một marker hoặc trace span cho lần tái hiện tiếp theo thay vì tăng verbosity toàn hệ thống vô thời hạn.

## Trace phải giữ được privacy và causality

Truyền correlation ID xuyên HTTP → job → callback khi các bước thuộc cùng một thao tác. Tạo ID phía server nếu client không gửi; kiểm tra format/length trước khi dùng. Ghi event name, entity ID cần thiết, attempt/version, duration và outcome. Không ghi token, session cookie, payload thanh toán hoặc toàn bộ request body để “debug cho tiện”. Context phải được reset giữa các job trong worker dài hạn.

Log là bằng chứng về những gì code đã ghi, không phải nguồn chân lý duy nhất. Đối chiếu database commit, provider state hoặc broker offset theo quyền truy cập và retention. Dùng metric cho xu hướng/alert, trace cho quan hệ giữa spans và log cho chi tiết của một lần xảy ra; không đưa user ID/cardinality cao làm metric label.

## Tối ưu sau khi xác định bottleneck

Với endpoint chậm, đo latency theo span: queue wait, app CPU, DB, network/provider và serialization. Với SQL, xem query plan/rows examined, không suy luận chỉ từ số index. P95/P99 theo route và cohort thường hữu ích hơn một lần stopwatch local; giữ payload, concurrency, cache state và version khi so sánh.

Đặt tên biến/hàm theo contract ở boundary: `$rowsRead`, `$rowsValid`, `$ordersCommitted` biểu đạt số khác nhau. Tránh nhãn mơ hồ như `$processed`; xem [ca import CSV](/blogs/architecture/naming-conventions-skills) để theo số đếm qua validation, UPDATE và commit.

Một runbook/debug checklist tốt giúp người khác tái hiện ca, biết dữ liệu nào an toàn để thu thập và dừng điều tra khi bằng chứng đã phân biệt được giả thuyết. Không có “quy tắc 3 giây”, tỷ lệ lỗi chung hay số dependency cố định thay cho hiểu biết về hệ thống cụ thể.
