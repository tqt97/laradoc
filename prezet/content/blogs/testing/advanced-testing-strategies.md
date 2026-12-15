---
title: "Advanced Testing: TDD và chiến lược Mocking thực chiến"
excerpt: "Viết test cho logic nghiệp vụ phức tạp, cách Mocking các class ẩn bên trong service và tư duy TDD cho Laravel."
date: 2026-04-18
category: Testing
image: /prezet/img/ogimages/blogs-testing-advanced-testing-strategies.webp
tags: [testing, tdd, laravel, mocking, clean-code]
---

## Chọn test level theo rủi ro

Test unit cho quyết định thuần và state transition; feature/integration test cho HTTP, DB transaction, queue dispatch và serialization thật; contract test cho giao tiếp với provider. Một bộ unit test nhanh không chứng minh migration, queue payload hay config production tương thích. Chọn số lượng nhỏ nhất các boundary test đủ bắt failure mode quan trọng.

## Mock ở ranh giới, không mock kiến trúc mong muốn

Mockery/Laravel mock hữu ích để ép timeout, lỗi provider hoặc kết quả hiếm mà không gọi dịch vụ thật. Mock một interface do use case sở hữu giúp test quyết định use case; nếu interface chỉ phản chiếu từng method của SDK, mock có thể khóa implementation mà không bảo vệ contract bên ngoài. Giữ một integration/contract test kiểm ánh xạ request, auth, status/error và retry semantics của adapter.

```php
$gateway->shouldReceive('capture')
    ->once()
    ->with('auth-42', 120000, 'VND', 'attempt-7')
    ->andReturn(CaptureOutcome::Unknown);

$result = $action->handle($command);

$this->assertSame(CaptureStatus::NeedsReconciliation, $result->status);
```

Assert side effect/decision có ý nghĩa. Nếu test chỉ verify method call mà không kiểm trạng thái nghiệp vụ, nó có thể pass trong khi hệ thống lưu sai kết quả. Tránh mock collaborator nội bộ đến mức test không chạy logic cần bảo vệ.

## DTO và validation boundary

DTO giúp biểu diễn input đã parse, nhưng constructor/type declaration không thay thế authorization, range validation hay invariant liên quan DB. Test chuyển dữ liệu HTTP/CSV thành command riêng với field missing, timezone, enum lạ và giá trị biên. Giữ một đường test từ entry point tới persistence khi mapping là nguồn rủi ro.

## TDD là vòng phản hồi, không phải bảo đảm YAGNI

Red-Green-Refactor giúp kiểm tra giả thuyết nhỏ: test thất bại đúng vì behavior thiếu, code tối thiểu làm nó pass, rồi refactor trong khi giữ contract. TDD không bảo đảm không viết code thừa hay test đủ; chất lượng phụ thuộc ca được chọn và feedback. Với legacy, characterization test ghi hiện trạng cần phân biệt với test yêu cầu nghiệp vụ; xem [chiến lược đóng băng hành vi](/blogs/refactoring/characterization-testing).

## Bộ test cho lỗi không đồng bộ

Với timeout sau khi gửi payment request, fake kiểm `Unknown` và state cần đối soát; test DB kiểm transaction/idempotency; contract test kiểm adapter/provider. Thử duplicate callback, retry cùng idempotency key, payload khác với key cũ, worker crash giữa commit và publish, cùng migration có worker cũ/new chạy song song. Đưa concurrency test vào DB/runtime tương ứng khi race là rủi ro; SQLite unit test không chứng minh locking của production engine.

## Automation và exploratory testing

Automation phù hợp với contract ổn định, regression lặp lại, boundary data và quyết định có expected result rõ. Exploratory/manual testing phù hợp để phát hiện usability issue, visual inconsistency, workflow bất ngờ hoặc giả thuyết mới chưa thành test case. Đây không phải lựa chọn loại trừ nhau: exploratory session phát hiện risk, sau đó tự động hóa regression có giá trị và giữ exploratory cho vùng thay đổi.

Không đặt tỷ lệ E2E/unit cố định cho mọi sản phẩm. Chi phí test phụ thuộc fixture, flakiness, setup, thời gian feedback và hậu quả defect. Ưu tiên automated test ở nơi giá trị lỗi cao, test manual trên thiết bị/browser/context cần phán đoán người dùng, và giữ CI đủ nhanh để nhóm nhận feedback trước khi merge.
