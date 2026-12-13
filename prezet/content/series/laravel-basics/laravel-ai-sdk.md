---
title: "Laravel AI SDK: Agents, Tools, Structured Output và RAG"
excerpt: "Tích hợp AI provider qua SDK Laravel 13; thiết kế tool authorization, output validation, queue, chi phí, riêng tư và kiểm thử."
date: 2026-12-10
order: 18
category: Laravel
tags: [laravel, ai-sdk, agents, llm, rag, security]
---

Laravel 13 bổ sung first-party AI SDK qua package `laravel/ai`. SDK chuẩn hóa cách gọi nhiều provider cho text, agents/tools, embeddings, audio, image và vector store; đây là package cài thêm, không phải phần bắt buộc của framework. AI phù hợp khi cần xử lý ngôn ngữ/tìm kiếm không cấu trúc, nhưng không thay business rules quyết định tiền, quyền hay trạng thái.

## Model call, agent và tool có boundary khác nhau

Text generation nhận input và trả output xác suất; agent có thể chọn tool để tương tác với hệ thống. Tool là capability thực thi code của bạn, vì vậy phải coi model là untrusted caller. Không expose mọi method/service cho model; khai báo tool allowlist, validate schema arguments, authorize actor/resource ở backend và yêu cầu human approval cho side effect rủi ro.

Không dùng system prompt như security boundary. Prompt có thể bị prompt injection từ user hoặc retrieved documents. Mọi tool call cần kiểm tra lại tenant scope, quyền và invariant như request HTTP thông thường. Không đưa secret/token trực tiếp vào context; chỉ cung cấp dữ liệu tối thiểu cần cho tác vụ.

## Structured output là input chưa đáng tin

JSON/schema-constrained output giúp parse predictable hơn nhưng không chứng minh nội dung đúng. Validate field, range, enum và cross-field invariant trước khi dùng; map sang DTO/command có kiểu. Nếu model trả malformed/unsupported result, fail/retry an toàn hoặc yêu cầu review, không tự sửa giá trị quan trọng theo phỏng đoán.

```php
// Pseudocode: validate SDK response trước khi gọi domain use case.
$proposal = $agent->prompt($requestText);
$command = $proposalValidator->toCommand($proposal, actor: $user);

$this->authorize('apply', $command->resource);
$applyProposal->handle($command);
```

Đoạn trên biểu diễn boundary, không phải API cụ thể của SDK. Tham khảo version đã lock khi viết call syntax; package AI phát hành độc lập với Laravel framework.

## Queue, timeout và provider failure

Provider call có thể mất vài giây, timeout, rate-limit hoặc trả lỗi; đừng giữ DB transaction mở trong lúc chờ. Với tác vụ chậm, đưa orchestration vào queue, đặt deadline/timeout, retry có backoff+jitter và lưu trạng thái job để UI có thể poll/notify. Retry generation có thể tạo nội dung khác và tính phí lần nữa; dùng job/idempotency key, giới hạn attempt và deduplicate kết quả trước khi commit.

Streaming cải thiện perceived latency nhưng response stream không thể được đổi thành error JSON sau khi bytes đã gửi. Ghi nhận partial/failed state, timeout và cancellation rõ ràng. Provider failover có thể đổi chất lượng/cost/format output; validate cùng một contract và log model/provider/version để tái hiện kết quả.

## Embeddings và retrieval (RAG)

RAG thường gồm ingest → chunk → embed → index → retrieve → prompt context → answer. Chọn chunking theo cấu trúc tài liệu, giữ metadata/source ID, giới hạn top-k, và filter tenant/ACL tại bước retrieval trước khi ghép context. Nếu lọc quyền sau khi nhận câu trả lời, dữ liệu đã có thể bị lộ.

Embedding/index cập nhật bất đồng bộ có thể stale; theo dõi version của tài liệu/model, xóa chunk khi quyền bị thu hồi, chống duplicate ingest và thiết kế reindex có thể resume. Trả source/citation cho người dùng để kiểm tra provenance; similarity score không phải độ đúng. Khi không đủ evidence, cho phép abstain thay vì bịa kết luận.

## Cost, privacy và retention

Giới hạn số token/input size, số tool call, concurrency, user quota và ngân sách theo provider. Theo dõi cost/token/latency/error theo feature, tenant và model; đừng log raw prompt/response mặc định vì có thể chứa PII hoặc secret. Xác định retention, data residency, consent và provider training policy trước khi gửi dữ liệu nhạy cảm.

Cache chỉ khi input/model/version/permissions giống và stale output được chấp nhận. Không cache response có dữ liệu riêng tư bằng key thiếu tenant/user scope. Xóa hoặc vô hiệu hóa embeddings khi source record bị xóa hoặc ACL đổi; vector index cũng là bản sao dữ liệu cần bảo vệ.

## Kiểm thử

Dùng SDK fakes để kiểm tra prompt, tool selection, structured response và provider error mà không gọi mạng thật. Test tool authorization khi user khác tenant, tool input ngoài schema, prompt injection, output thiếu field, timeout/retry, duplicate job và provider quota. Fake không kiểm chứng model quality; dùng evaluation set có expected rubric, human review cho tác vụ rủi ro và đo regression khi đổi model/prompt.

## Checklist ôn tập

1. Vẽ data flow từ user input đến provider, tool và database.
2. Chứng minh tool call vẫn enforce policy/tenant scope độc lập với prompt.
3. Xử lý timeout sau khi provider đã tính phí mà job chưa lưu kết quả.
4. Thiết kế xóa/reindex khi tài liệu hoặc quyền truy cập thay đổi.
5. Đặt giới hạn cost, retention, observability và human review.

Tham khảo: [Laravel AI SDK](https://laravel.com/docs/13.x/ai-sdk), [Eloquent API Resources](https://laravel.com/docs/13.x/eloquent-resources), [Queues](https://laravel.com/docs/13.x/queues).
