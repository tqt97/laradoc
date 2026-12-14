---
title: "Clean Code Principles – Thiết kế code dễ thay đổi và kiểm chứng"
excerpt: "Lộ trình thực hành KISS, DRY, YAGNI, encapsulation, cohesion, SOLID và Repository theo change scenario, boundary và trade-off trong PHP/Laravel."
category: Clean Code Principles
date: 2026-03-08
order: 1
image: /prezet/img/ogimages/series-clean-code-principles-index.webp
---

# Clean Code Principles: nguyên tắc để giảm chi phí thay đổi

Clean Code không phải phong cách code ngắn, nhiều class, hay áp dụng đủ acronym. Mục tiêu là giúp team thay đổi behavior mà vẫn hiểu được contract, bảo toàn invariant và phát hiện regression với chi phí hợp lý.

Mỗi nguyên tắc trong series là một lăng kính, không phải lệnh tuyệt đối. Trước khi refactor, hãy nêu change scenario cụ thể: rule nào đang đổi, ai sở hữu nó, boundary nào bị ảnh hưởng, failure nào cần giữ an toàn và test nào chứng minh hành vi. Nếu chỉ thêm abstraction mà không giảm một chi phí có thể chỉ ra, abstraction đó chưa có luận cứ.

## Lộ trình học

### 1. Core principles: làm rõ behavior và change boundary

- [KISS – Readability](core-kiss-readability): biểu đạt flow, contract và side effect sao cho người maintain theo được.
- [KISS – Simplicity](core-kiss-simplicity): giảm tổng khái niệm/chi phí sở hữu; không hy sinh security hay correctness để giảm số dòng.
- [DRY – Nguyên tắc](core-dry): phân biệt lặp cú pháp với lặp knowledge/rule và intentional duplication.
- [DRY – Extraction](core-dry-extraction): refactor behavior an toàn bằng characterization tests và trích xuất đúng semantics.
- [Single Source of Truth](core-dry-single-source): xác định owner, authority, replica và consistency policy.
- [YAGNI – Features](core-yagni-features): kiểm chứng nhu cầu, scope và outcome trước khi build.
- [YAGNI – Abstractions](core-yagni-abstractions): chọn thời điểm và chủ sở hữu abstraction theo change cost.
- [Composition over Inheritance](core-composition): phối hợp behavior; phân biệt composition, DI, Strategy và DIP.
- [Encapsulation](core-encapsulation): bảo vệ invariant trong object và nhận diện giới hạn của process boundary.
- [Separation of Concerns](core-separation-concerns): chia trách nhiệm theo policy, ownership và biến động.
- [Law of Demeter](core-law-demeter): kiểm soát knowledge/coupling; không đếm dấu chấm máy móc.
- [Cohesion & Coupling](core-cohesion-coupling): đánh giá nhóm module, dependency direction và blast radius.
- [Fail Fast](core-fail-fast): dừng trước side effect khi contract sai; phân biệt validation, rejection và transient failure.

### 2. SOLID: contract cho module hướng đối tượng

- [SRP – Class](solid-srp-class): xác định responsibility theo actor, policy và lý do thay đổi.
- [SRP – Function](solid-srp-function): giữ function cohesive, làm rõ orchestration và side effects.
- [OCP – Abstraction](solid-ocp-abstraction): bảo vệ change axis đã biết bằng extension point có contract.
- [OCP – Extension](solid-ocp-extension): plugin/versioning/security và chi phí vận hành extensibility.
- [LSP – Contracts](solid-lsp-contracts): behavioral substitutability vượt ra ngoài chữ ký type.
- [LSP – Preconditions & Postconditions](solid-lsp-preconditions): phân biệt precondition, validation, domain rejection và outcome.
- [ISP – Client perspective](solid-isp-clients): thiết kế contract theo consumer và nhóm client.
- [ISP – Cohesive interfaces](solid-isp-interfaces): tách capability nhưng tránh interface vụn hoặc mất invariant.
- [DIP – Abstractions](solid-dip-abstractions): đặt port theo nhu cầu policy và đảo source dependency.
- [DI – Injection](solid-dip-injection): wiring, container và lifecycle; DI không tự chứng minh DIP.

### 3. Application boundary

- [Repository](pattern-repository): quyết định khi nào cần query/persistence contract và khi nào Eloquent trực tiếp đơn giản hơn.

## Cách đọc các cặp bài

Một số chủ đề được chia bài để đào sâu từng câu hỏi thay vì nhắc lại cùng một định nghĩa:

- **DRY:** nguyên tắc → extraction an toàn → authority/replication của dữ liệu.
- **KISS:** cách đọc behavior → cách chọn mức phức tạp.
- **YAGNI:** nhu cầu sản phẩm → thời điểm tạo abstraction.
- **SRP:** boundary class → cohesion của function/orchestration.
- **OCP:** abstraction theo trục thay đổi → vận hành plugin/extension.
- **LSP:** contract tổng thể → phân tích điều kiện đầu vào/đầu ra.
- **ISP:** góc nhìn client → cohesion và granularity của interface.
- **DIP/DI:** hướng phụ thuộc → cách cung cấp dependency khi runtime.

## Dùng nguyên tắc như giả thuyết có thể kiểm chứng

Khi review, hỏi: thay đổi gần đây buộc sửa bao nhiêu module? Có dependency nào rò schema/vendor vào domain? Object nào sở hữu invariant? Retry có an toàn? Tách lớp có giảm blast radius hay chỉ tăng indirection? Test nào kiểm tra contract và integration thật?

Không có nguyên tắc nào cấm duplication, inheritance, concrete dependency hay sửa code cũ trong mọi tình huống. Hãy chọn cấu trúc ít gây bất ngờ nhất cho change scenario hiện tại, giữ đường tiến hóa khi evidence xuất hiện, và đo cả chi phí vận hành của giải pháp.
