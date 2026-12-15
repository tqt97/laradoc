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

Phân biệt **identity policy** gắn với principal và **resource policy** gắn với tài nguyên; quyền hiệu lực còn phụ thuộc trust policy, permission boundary, session policy và organization controls trong môi trường có các lớp đó. Role trust xác định ai được assume role; permission policy xác định role làm gì sau khi assume. Một role có quyền rộng nhưng trust policy chặt vẫn nguy hiểm nếu workload bị chiếm; role hẹp nhưng trust sai vẫn có thể bị principal ngoài dự kiến dùng. Kiểm tra cả hai phía và đường credential thực tế của workload.

Tách role theo workload và nhiệm vụ, không dùng chung một quyền admin cho app, migration và CI. Runtime role chỉ cần quyền đọc/ghi đúng bucket prefix hoặc secret cụ thể; migration role có quyền schema cần thiết nhưng không phát tán credential đó cho web process. Credential ngắn hạn giảm thời gian tồn tại của secret, nhưng không ngăn attacker dùng quyền trong phiên đang còn hiệu lực; giới hạn session, audit API call và quy trình thu hồi vẫn cần thiết.

## Failure mode và mục tiêu phục hồi

Vẽ luồng request từ edge tới compute, database, object storage và dependency ngoài; ở mỗi đoạn xác định timeout, retry, idempotency, quota và nơi quan sát lỗi. Ví dụ, retry Lambda hoặc queue consumer có thể lặp side effect sau timeout dù lần đầu đã commit. Dùng idempotency key/unique constraint ở nơi ghi nghiệp vụ, giới hạn retry/backoff và đưa poison message vào quy trình điều tra thay vì retry vô hạn.

RDS Multi-AZ và backup giải quyết vấn đề khác nhau: standby/failover hỗ trợ availability theo cấu hình; backup/PITR phục vụ phục hồi dữ liệu về thời điểm trước. Read replica có thể trễ và không nên được dùng để quyết định một lần ghi đã thành công. Thử restore vào môi trường cô lập, đo thời gian tới khi ứng dụng đọc/ghi bình thường và so với RTO/RPO; một snapshot “completed” chưa chứng minh toàn bộ quy trình phục hồi hoạt động.

Thiết kế subnet theo đường đi, không theo nhãn public/private: instance public cần lý do nhận inbound; workload private cần route egress có kiểm soát tới dependency. Security group chỉ là một lớp network control. Xác nhận DNS, route table, endpoint policy, IAM và encryption key policy cùng cho phép luồng dự kiến; lỗi AccessDenied có thể nằm ngoài policy đính kèm trực tiếp vào role.

Mô hình tối thiểu nên có environment/account boundary, logging/metrics/alarms, encryption key ownership, backup policy, deployment rollback và runbook. Mỗi dịch vụ managed vẫn có quota, regional failure, permission failure và chi phí data transfer. Bắt đầu bằng sơ đồ request/data flow và failure modes, sau đó chọn dịch vụ nhỏ nhất đáp ứng availability/security target.

Đặt cost allocation tag và ngân sách theo môi trường/workload; theo dõi chi phí data transfer, NAT/egress, log ingestion/retention, request và idle capacity chứ không chỉ giá instance. Autoscaling không tự giảm chi phí nếu min capacity cao, metric sai hoặc scale-out làm DB quá tải. Đặt quota và cảnh báo gần ngưỡng; khi có incident, một vòng retry khuếch đại traffic có thể vừa làm tăng chi phí vừa kéo dài outage.

Trước production, thử tạo và xóa resource trên sandbox, kiểm IAM denial đúng, khôi phục backup, rotate secret và mô phỏng dependency unavailable. Chốt RTO/RPO và cost alert theo account/tenant; không lấy “AWS tự quản lý” làm bằng chứng rằng ứng dụng đã có disaster recovery.
