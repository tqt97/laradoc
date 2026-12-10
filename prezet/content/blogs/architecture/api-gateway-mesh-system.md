---
title: "Service Mesh: Canary và phạm vi áp dụng chính sách nội bộ"
excerpt: "Tách trách nhiệm ingress và mesh qua ca canary với hai phiên bản upstream và cấu hình đến lệch nhau."
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-api-gateway-deep-dive.webp
tags: [architecture, microservices, api-gateway, system-design]
---

Đội Fulfillment muốn chuyển một phần request từ Checkout sang phiên bản mới của Inventory, rồi thu lại traffic nếu bản mới chậm. Ca này diễn ra giữa các workload. [Gateway và BFF](/blogs/architecture/api-gateway-deep-dive) giữ hợp đồng ở biên client.

## Cấu hình mong muốn và chính sách thực thi

Control plane phân phối cấu hình endpoint, danh tính và route theo khả năng của sản phẩm. Data plane xử lý request theo cấu hình đã nhận và áp dụng. Nếu hai proxy nhận revision khác nhau, hai nhóm caller có thể thấy tỷ lệ route khác nhau. Đây là độ trễ hội tụ của cấu hình. RPC vẫn đồng bộ và có deadline riêng. mTLS xác thực workload theo chính sách triển khai. Quyền chỉnh tồn kho của một tài khoản do service kiểm.

Chọn canary minh họa 90/10 theo request cho route đọc tồn kho. Kiểm lưu lượng thực tới từng revision. Trên mẫu nhỏ, 10% là trọng số dự kiến. Đo timeout, p95 và số attempts mỗi request của hai revision trên cùng loại traffic. Chốt ngưỡng dừng, cỡ mẫu tối thiểu và quyền rollback trước khi mở canary. Sau khi rollback, kiểm traffic tới v2 tại data plane. Nếu rollout có cả thay đổi dữ liệu, v1 phải đọc được dữ liệu do v2 ghi.

| Quan sát | Hành vi và chủ phục hồi |
| --- | --- |
| Policy bị từ chối hoặc một nhóm proxy chưa nhận | Đội nền tảng kiểm revision thực thi và khoanh vùng proxy đã áp dụng trước khi quay về cấu hình cũ |
| Mất kết nối control plane | Đội nền tảng kiểm cấu hình còn hiệu lực, endpoint, tuổi chứng chỉ và hành vi lúc proxy restart theo topology. Dừng rollout trong lúc khôi phục |
| v2 timeout và traffic downstream tăng | Chủ route kiểm retry cả ở client và proxy. Cấp một nơi retry, giới hạn attempts theo deadline. Lệnh ghi cần hợp đồng chống trùng trước khi tự thử lại |
| Một nhóm workload mất xác thực | Đội nền tảng kiểm danh tính, trust bundle và thời hạn chứng chỉ. Xác định đúng nhóm traffic bị từ chối |

## Khi discovery và client policy đã đủ

Với ít service cùng một đội sở hữu, service discovery, ingress, deadline ở client và telemetry ứng dụng có thể đáp ứng các nhu cầu hiện tại. Mesh có thêm chi phí proxy, chứng chỉ và vận hành cấu hình. Đo CPU, RAM và p95 trên cùng workload trước khi quyết định. Cần đối chiếu phạm vi bắt traffic, hành vi khi mất control plane và cách rollout theo đúng chế độ Istio đang chạy. [Kiến trúc Istio](https://istio.io/latest/docs/ops/deployment/architecture/)
