---
title: "AWS cho web developer: chọn compute, storage và data boundary"
excerpt: "Hiểu trách nhiệm vận hành của EC2, S3, RDS, Lambda và IAM trước khi ghép thành kiến trúc production."
date: 2026-04-18
category: Cloud
image: /prezet/img/ogimages/blogs-cloud-aws-co-ban-cho-dev.webp
tags: [cloud, aws, architecture, security, operations]
---

Chọn dịch vụ AWS không chỉ là chọn nơi chạy code; mỗi lựa chọn phân chia trách nhiệm về patching, scaling, availability, backup, network và incident response. Đánh giá theo workload, RTO/RPO, team skill và chi phí tổng (compute, storage, request, data transfer, observability), không dựa vào nhãn “serverless” hay một bảng giá tutorial.

## Compute: EC2 và Lambda

EC2 cung cấp máy ảo với quyền kiểm soát OS/runtime. Team chịu trách nhiệm patching, image, scaling, health check, process supervision và capacity. EBS là block storage có lifecycle khác instance store; dữ liệu bền vững cần thiết kế backup/snapshot và kiểm phục hồi, không lưu state duy nhất trên local instance khi Auto Scaling có thể thay node.

Lambda chạy function theo event với giới hạn runtime/concurrency và tích hợp dịch vụ khác. Phù hợp workload event-driven hoặc bursty nếu cold start, timeout, package size, concurrency và retry semantics chấp nhận được. Chi phí không nhất thiết bằng zero khi không có invocation: có thể còn provisioning, storage, logs, network hoặc companion services. Retry có thể tạo duplicate execution; handler cần idempotent.

## Storage và database

S3 là object storage, không phải POSIX filesystem thay thế hoàn toàn. Thiết kế bucket policy/Block Public Access, encryption, versioning/lifecycle, multipart upload và retention theo data classification. File nhạy cảm thường private; presigned URL cấp quyền bearer có thời hạn, cần giới hạn scope/TTL và xử lý thu hồi. CloudFront có cache/invalidation behavior riêng.

RDS quản lý phần lớn việc provisioning/backup/patching theo cấu hình, nhưng ứng dụng vẫn chịu trách nhiệm schema migration, connection capacity, query tuning, backup retention và restore rehearsal. Multi-AZ cải thiện khả năng phục hồi theo thiết kế dịch vụ nhưng failover gây gián đoạn và không thay backup; thời gian phục hồi phụ thuộc engine/workload/config, không hứa “vài giây” cho mọi hệ thống. Read replica thường phục vụ scale đọc/DR theo semantics riêng và có replication lag.

## Identity, network và vận hành

Ứng dụng chạy trên AWS nên lấy credential tạm thời qua role/workload identity thay vì nhúng access key dài hạn vào source hoặc image. Least privilege cần giới hạn action/resource và có audit. Tách public/private subnet, security group ingress/egress và database access theo luồng thực tế; “ở trong VPC” không tự làm service an toàn.

Mô hình tối thiểu nên có environment/account boundary, logging/metrics/alarms, encryption key ownership, backup policy, deployment rollback và runbook. Mỗi dịch vụ managed vẫn có quota, regional failure, permission failure và chi phí data transfer. Bắt đầu bằng sơ đồ request/data flow và failure modes, sau đó chọn dịch vụ nhỏ nhất đáp ứng availability/security target.

Trước production, thử tạo và xóa resource trên sandbox, kiểm IAM denial đúng, khôi phục backup, rotate secret và mô phỏng dependency unavailable. Chốt RTO/RPO và cost alert theo account/tenant; không lấy “AWS tự quản lý” làm bằng chứng rằng ứng dụng đã có disaster recovery.
