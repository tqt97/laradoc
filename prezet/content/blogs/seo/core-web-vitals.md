---
title: "Core Web Vitals: Đo trải nghiệm thật trước khi tối ưu"
excerpt: "Phân biệt LCP, INP và CLS, đọc field data theo phân vị 75 và biến từng chỉ số thành hướng điều tra hiệu năng cụ thể."
date: "2026-04-27"
image: "/prezet/img/ogimages/blogs-knowledge-web-performance-seo.webp"
tags: ["seo", "performance", "web"]
category: seo
---

## Ba chỉ số và ngưỡng đánh giá

Core Web Vitals đo trải nghiệm loading, responsiveness và visual stability. Đánh giá “good” dựa trên ngưỡng và field data phù hợp; thường xem phân vị 75 riêng mobile/desktop khi dữ liệu đủ.

| Metric | Good | Hướng điều tra ban đầu |
| --- | --- | --- |
| LCP | ≤ 2.5 giây | TTFB, thời điểm phát hiện resource LCP, priority, kích thước ảnh/font, render delay |
| INP | ≤ 200 ms | Input delay, callback duration, presentation delay, long tasks và cập nhật DOM |
| CLS | ≤ 0.1 | Element gây shift, ảnh/video thiếu ratio, font swap, quảng cáo/nội dung chèn động |

INP đã thay FID làm Core Web Vital. FID chỉ đo delay của tương tác đầu tiên; INP quan sát latency tương tác trong toàn bộ vòng đời trang và giá trị cuối thường phản ánh tương tác chậm nhất. Vì vậy cần xem interaction detail chứ không chỉ first input. Ngưỡng trên là boundary phân loại, không bảo đảm thứ hạng hoặc chuyển đổi.

LCP không đồng nghĩa với thời gian tải toàn trang. Tách thành TTFB, resource load delay, resource load duration và element render delay để biết đang chậm ở server, phát hiện resource, tải bytes hay render. Nếu LCP là ảnh hero, kiểm URL và priority được phát hiện từ HTML; preload sai ảnh hoặc preload nhiều ảnh cạnh tranh băng thông. Nếu element là text, tối ưu font/render path có thể quan trọng hơn nén ảnh.

INP gồm input delay, processing duration và presentation delay. Một event handler ngắn vẫn có thể tạo INP xấu nếu main thread đang bận trước đó hoặc DOM update/layout/paint tốn thời gian. Dùng attribution để xác định interaction, event type, script và node; chia task dài, giảm công việc đồng bộ trong handler và tránh cập nhật DOM quá rộng. Debounce có thể giảm số lần chạy nhưng làm tăng cảm giác trễ nếu áp dụng không đúng thao tác.

CLS đo thay đổi bố cục ngoài dự kiến; kiểm tra ảnh/video thiếu `width`/`height` hoặc `aspect-ratio`, nội dung chèn phía trên viewport, font swap và animation dùng thuộc tính gây layout. Không phải mọi thay đổi đều tính như nhau: chuyển động do tương tác người dùng gần thời điểm tương tác có thể được loại trừ theo cách tính metric. Hãy dùng trace và layout-shift attribution để tìm node gây dịch chuyển thay vì chỉ cộng các phần tử nhìn thấy sau khi tải.

## Field data và lab data trả lời câu hỏi khác nhau

Field data cho biết người dùng thật gặp gì trên nhiều thiết bị/network, thường được tổng hợp theo URL/origin và phân vị. Lighthouse/lab trace giúp tái hiện một lần chạy có điều kiện kiểm soát để tìm nguyên nhân. Một lab score đẹp không chứng minh mọi cohort đều tốt; ngược lại, field metric xấu cần breakdown theo template, thiết bị, region và loại tương tác trước khi sửa.

Nguồn field tổng hợp như CrUX hữu ích để đánh giá xu hướng và nhóm URL, nhưng không nhất thiết có đủ mẫu cho từng URL hoặc cung cấp toàn bộ attribution cần debug. RUM riêng có thể gắn metric với route, release, loại thiết bị và thao tác nghiệp vụ; cần sampling, consent/privacy policy và lọc bot/test traffic. Đừng trộn metric RUM với field dataset khác như thể cùng cohort, cùng cửa sổ thời gian hay cùng cách tổng hợp.

## Quy trình tối ưu

1. Chọn URL group và cohort có vấn đề; ghi field p75 cùng business task liên quan.
2. Tái hiện bằng trace trên thiết bị/network mục tiêu; xác định element LCP, interaction chậm hoặc node gây shift.
3. Sửa nguyên nhân đúng tầng: preload chỉ resource LCP đã xác định, giảm JS blocking, chia task, đặt kích thước media hoặc reserve space cho nội dung động.
4. So sánh trace và field trend sau deploy; đo regression ở các template khác.

CDN/nén không tự sửa server TTFB, JavaScript long task hay layout shift. Thay đổi hiệu năng có thể ảnh hưởng conversion nhưng quan hệ cần được đo theo funnel; CWV không phải cam kết tăng doanh thu hoặc “thống trị” ranking.

Đặt ngân sách theo template và user journey thay vì chỉ một URL landing. Sau release, so sánh field trend theo cohort cùng phân vị và cấu hình; chờ dữ liệu đủ đại diện trước khi kết luận. Theo dõi regression của các template không nằm trong thay đổi vì bundle chung, font hoặc cache rule có thể ảnh hưởng toàn site. Khi ngưỡng đạt nhưng trải nghiệm vẫn chậm ở thao tác quan trọng, tiếp tục tối ưu theo task latency; ngưỡng phân loại không thay mục tiêu sản phẩm.
