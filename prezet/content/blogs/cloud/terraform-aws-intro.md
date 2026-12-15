---
title: "Terraform trên AWS: State, plan và quyền thay đổi hạ tầng"
excerpt: "Đi từ resource HCL đến workflow team an toàn: provider lock, remote state, IAM, review plan, drift và recovery."
date: 2026-04-18
category: Cloud
image: /prezet/img/ogimages/blogs-cloud-terraform-aws-intro.webp
tags: [cloud, aws, terraform, iac, devops, automation, infrastructure]
---

Terraform so sánh cấu hình, state và trạng thái provider quan sát được để lập execution plan. IaC giúp review/repeat thay đổi, nhưng môi trường không tự giống nhau 100%: account, region, quota, policy, provider version và dữ liệu runtime vẫn khác. State là mapping giữa resource address và remote object, không chỉ là file tạm.

## Khai báo resource có đầu vào rõ

```hcl
variable "ami_id" {
  type        = string
  description = "AMI hợp lệ trong region/account được chọn"
}

variable "instance_type" {
  type    = string
  default = "t3.micro"
}

variable "environment" {
  type = string
}

resource "aws_instance" "web" {
  ami           = var.ami_id
  instance_type = var.instance_type

  tags = {
    Name        = "web"
    Environment = var.environment
  }
}
```

AMI ID phụ thuộc region, kiến trúc CPU, account và vòng đời image; không copy một ID cố định từ tutorial vào mọi môi trường. Với production, cân nhắc image pipeline, IMDSv2, IAM instance profile tối thiểu, network boundary, encryption và tagging/cost policy.

## Init, plan, apply

`terraform init` tải provider/module; `.terraform.lock.hcl` khóa provider selection/checksum cho môi trường đồng nhất. `plan` cho biết thay đổi dự kiến, còn `apply` thực thi. Review plan cho resource bị replace/destroy, IAM/network exposure, encryption, dependency và ảnh hưởng data trước khi xác nhận. Plan artifact có thể lộ sensitive value nên cần kiểm soát quyền truy cập và retention.

Pin phiên bản Terraform/provider theo quy trình nâng cấp có kiểm thử. Tránh `latest` trong module source; provider/schema update có thể đổi behavior và plan. Không dùng “plan xanh” như bằng chứng workload runtime đúng: nó kiểm thay đổi hạ tầng theo state/provider, không chứng minh ứng dụng hoặc policy nghiệp vụ.

## State là dữ liệu nhạy cảm

State ánh xạ Terraform address với remote object và có thể chứa secret/metadata. Không commit state local vào repository. Team nên dùng remote backend có encryption, access control, versioning/recovery và locking được backend/provider version thực tế hỗ trợ. Giới hạn IAM theo environment/workspace; không cấp quyền ghi production state rộng hơn nhu cầu.

Locking ngăn nhiều apply đồng thời trên cùng state; nó không thay review hay tách blast radius. Chia state theo boundary ownership/permission/recovery có ý nghĩa, không chia tùy tiện để tránh quản lý dependency. Trước import/state surgery, backup state, xác nhận account/region/workspace và hiểu rõ lệnh chỉ bỏ tracking hay thực sự destroy resource.

Remote state cần ba thuộc tính được kiểm tra riêng: chỉ đúng principal/environment đọc hoặc ghi; có cơ chế khóa được backend hỗ trợ để serialize thao tác; và có phiên bản/backup cùng quyền phục hồi độc lập với quyền apply. Mã hóa backend không xóa độ nhạy của state. Không đưa state hoặc saved plan lên artifact công khai, ticket hay log CI; plan có thể chứa giá trị nhạy cảm ngay cả khi terminal che bớt chúng.

Workspace là cách phân biệt state cùng cấu hình trong một số workflow, không phải ranh giới bảo mật tự động. Nếu production cần IAM, approval, backend key và lịch phục hồi khác staging, hãy chứng minh các ranh giới đó tồn tại trong cấu hình/backend thay vì chỉ dựa vào tên workspace. Không để pipeline chọn account/region chỉ từ biến có thể bị PR không tin cậy sửa.

## Drift và thay đổi ngoài Terraform

Console hotfix tạo drift. Trước lần apply sau, so plan với thay đổi mong muốn: import resource, sửa configuration để phản ánh thực tế, hoặc revert hotfix theo quy trình. Không xóa state entry để “đồng bộ”; thao tác đó có thể khiến Terraform tạo lại resource hoặc mất liên kết quản lý. Ghi owner và cách xử lý emergency change để drift không thành trạng thái lâu dài.

## Pipeline và quyền vận hành

PR có thể chạy `fmt`, validate và plan với credential tối thiểu cần thiết. Apply production nên dùng protected environment/approval và identity ngắn hạn khi hạ tầng hỗ trợ. Lưu ai áp dụng, commit/plan được duyệt, account/region/state key và kết quả apply. Tách quyền deploy ứng dụng khỏi quyền thay IAM/network nếu mô hình rủi ro yêu cầu.

Plan chỉ là ảnh chụp dự kiến tại thời điểm tạo; remote resource hoặc state có thể đổi trước lúc apply. Nếu workflow áp dụng saved plan, bảo vệ file, thời hạn và identity tạo nó; nếu tạo plan mới ở bước apply, review trước đó không còn chứng minh chính xác cùng tập thay đổi. Không tự động approve mọi plan của pull request: code HCL có thể mở network, cấp IAM rộng, thay encryption hoặc destroy dữ liệu. Policy-as-code có thể chặn mẫu rủi ro lặp lại, nhưng cần exception có owner và audit.

Khi apply thất bại giữa chừng, một phần resource có thể đã thay đổi và state có thể đã cập nhật từng phần. Đừng chạy lại mù quáng hoặc xóa state để “reset”. Lấy state hiện tại, kiểm resource ngoài thực tế, đọc lỗi provider, rồi tạo plan mới trước khi hành động. Với resource tạo thủ công, import phải gắn đúng remote ID vào address dự kiến; sau import, điều chỉnh HCL để plan không thay thế resource ngoài ý muốn.

Thử flow trên sandbox trước khi quản lý resource có dữ liệu: tạo, update, destroy, import và restore state. Thay đổi IAM/network/DB có thể gây outage hoặc mất dữ liệu; Terraform không tự cung cấp rollback cho mọi resource. Viết kế hoạch phục hồi riêng cho thao tác phá hủy và kiểm phương án backup/restore.

Chọn module boundary theo vòng đời và quyền sở hữu: module hóa lặp lại có contract ổn định, không bọc mọi resource thành module nhỏ khó truy vết. Giữ module input/output rõ, tránh output secret nếu caller không cần và nâng module/provider theo đợt có diff review. Với thay đổi phá hủy, chia pha nếu có thể: tạo resource mới, chuyển traffic/data, xác nhận rồi mới bỏ cũ. Nếu nhà cung cấp không hỗ trợ rollback, đường phục hồi là một thay đổi mới hoặc restore dữ liệu, không phải “terraform undo”.
