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

INP đã thay FID làm Core Web Vital. FID chỉ đo delay của tương tác đầu tiên; INP quan sát nhiều tương tác trong phiên và lấy tương tác đại diện gần với chậm nhất, nên cần xem interaction detail chứ không chỉ first input. Ngưỡng trên là boundary phân loại, không bảo đảm thứ hạng hoặc chuyển đổi.

## Field data và lab data trả lời câu hỏi khác nhau

Field data cho biết người dùng thật gặp gì trên nhiều thiết bị/network, thường được tổng hợp theo URL/origin và phân vị. Lighthouse/lab trace giúp tái hiện một lần chạy có điều kiện kiểm soát để tìm nguyên nhân. Một lab score đẹp không chứng minh mọi cohort đều tốt; ngược lại, field metric xấu cần breakdown theo template, thiết bị, region và loại tương tác trước khi sửa.

## Quy trình tối ưu

1. Chọn URL group và cohort có vấn đề; ghi field p75 cùng business task liên quan.
2. Tái hiện bằng trace trên thiết bị/network mục tiêu; xác định element LCP, interaction chậm hoặc node gây shift.
3. Sửa nguyên nhân đúng tầng: preload chỉ resource LCP đã xác định, giảm JS blocking, chia task, đặt kích thước media hoặc reserve space cho nội dung động.
4. So sánh trace và field trend sau deploy; đo regression ở các template khác.

CDN/nén không tự sửa server TTFB, JavaScript long task hay layout shift. Thay đổi hiệu năng có thể ảnh hưởng conversion nhưng quan hệ cần được đo theo funnel; CWV không phải cam kết tăng doanh thu hoặc “thống trị” ranking.
