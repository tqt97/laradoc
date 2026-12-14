---
title: "Characterization Testing: Đóng băng hành vi trước khi Refactor"
excerpt: "Kỹ thuật giúp bạn refactor code cũ (Legacy) mà không lo làm hỏng tính năng cũ bằng cách tạo lưới an toàn."
date: 2026-04-18
category: Refactoring
image: /prezet/img/ogimages/blogs-refactoring-characterization-testing.webp
tags: [testing, legacy-code, refactoring]
---

Characterization test ghi lại hành vi đang quan sát được của code legacy để tạo điểm so sánh trước khi thay cấu trúc. Nó không chứng minh hành vi hiện tại đúng với nghiệp vụ. Hãy phân biệt “preserve behavior” với “assert desired behavior” để test không biến bug cũ thành contract vĩnh viễn.

## Thiết lập một fixture có thể tin cậy

Chọn entry point thật và cố định các yếu tố không liên quan: thời gian, timezone, locale, thứ tự dữ liệu, random seed, DB state và response của dependency. Ghi rõ input, output cùng side effect có ý nghĩa như row thay đổi, event phát ra hoặc message gửi. Chỉ lưu snapshot JSON khi format ổn định và diff dễ review; snapshot khổng lồ che mất thay đổi quan trọng.

Ví dụ importer legacy có trạng thái DB cố định gồm một đơn `pending` và một đơn `shipped`; input yêu cầu hủy cả hai. Test quan sát được một đơn đổi sang `cancelled`, một đơn bị bỏ qua và summary trả hai dòng đã đọc. Nếu chưa biết quy tắc này đúng hay sai, đặt tên test theo “current behavior” và ghi chú cần xác minh với product/owner.

## Quy trình refactor an toàn

1. Tạo characterization test quanh public boundary, không khóa mọi chi tiết nội bộ.
2. Chạy test trên code cũ và kiểm tra fixture ổn định qua nhiều lần chạy.
3. Refactor từng bước nhỏ; nếu output đổi, phân loại đó là regression hay sửa bug đã được duyệt.
4. Sau khi hiểu domain, bổ sung test theo invariant mong muốn và đổi expected output có chủ đích.
5. Xóa test characterization chỉ khi test mới bảo vệ đủ contract/side effect, hoặc giữ một số test ở boundary như regression fixture.

Không “ghi lại mọi output rồi coi đó là chuẩn”: nondeterminism, timestamp, thứ tự không contract và PII làm snapshot nhiễu/rủi ro. Đối với side effect ngoài process, dùng fake/contract test hoặc sandbox phù hợp; không gửi email/thanh toán thật để chụp baseline.
