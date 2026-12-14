---
title: "Mocking và contract: kiểm tra boundary mà không giả lập cả hệ thống"
excerpt: "Chọn fake, stub, mock và contract test theo rủi ro; tránh test chỉ xác nhận kỳ vọng nội bộ của chính mình."
date: 2026-04-18
category: Testing
image: /prezet/img/ogimages/blogs-testing-mocking-contracts-best-practices.webp
tags: [testing, mocking, contracts, architecture]
---

Mocking thay thế collaborator để kiểm soát input/output hoặc quan sát tương tác. Nó hữu ích ở boundary chậm, không ổn định hoặc có side effect, nhưng một unit test dùng mock chỉ chứng minh code phù hợp với giả định trong test. Nó không chứng minh adapter thật gửi đúng HTTP, serialize payload đúng hay provider ngoài hiểu contract.

## Chọn test double theo mục tiêu

- **Stub:** cung cấp response định trước; test tập trung output của subject.
- **Fake:** implementation đơn giản nhưng chạy được, ví dụ in-memory repository; tốt cho nhiều scenario, nhưng không chứng minh behavior của DB thật.
- **Mock/spy:** kiểm tra interaction khi interaction là contract, như không gửi payment hai lần hoặc publish sau commit.
- **Real collaborator:** dùng khi chi phí thấp và semantics thực quan trọng; database/container thật trong integration test phát hiện lỗi mà fake không bắt được.

Mock boundary như HTTP gateway, clock hoặc filesystem khi test cần deterministic. Tránh mock từng method nội bộ giữa các class cùng module: refactor implementation sẽ làm test vỡ dù behavior không đổi. Nếu mock cần chuỗi expectation dài, đó thường là dấu hiệu API/collaboration quá chi tiết.

## Contract phải được kiểm ở hai phía

```php
interface PaymentGateway
{
    public function charge(string $idempotencyKey, Money $amount): PaymentResult;
}
```

Unit test của use case có thể fake `PaymentGateway` để kiểm amount, idempotency key và xử lý decline/timeout. Adapter test riêng kiểm request thật được tạo đúng, response/mã lỗi được parse đúng và retry không lặp charge. Nếu nhiều implementation cùng contract, chạy chung contract suite trên từng adapter/fake.

Các trường hợp nên cố định gồm timeout sau khi provider đã nhận request, retry cùng idempotency key, response không hợp lệ và lỗi không retryable. Test không nên chỉ `shouldReceive('charge')->once()` nếu điều quan trọng là ledger/order cuối cùng và khả năng chống double charge.

Phân lớp kiểm tra: unit cho quyết định domain, integration cho persistence/adapter wiring, contract cho compatibility giữa hai phía, end-to-end cho một số luồng rủi ro cao. Không có tỷ lệ mock chuẩn cho mọi codebase; chọn điểm cô lập theo tốc độ, determinism và loại defect cần bắt.
