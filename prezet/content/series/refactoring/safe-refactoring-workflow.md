---
title: "Quy trình Refactoring an toàn – Characterization Test, từng bước và rollout"
excerpt: "Cách refactor legacy code mà kiểm soát regression: chốt behavior, thêm seam, thay đổi nhỏ, bảo vệ database contract và quan sát rollout trong PHP/Laravel."
category: Refactoring
date: 2026-12-14
order: 3
image: /prezet/img/ogimages/series-refactoring-safe-refactoring-workflow.webp
---

Refactoring được định nghĩa là thay đổi cấu trúc bên trong mà không đổi behavior quan sát được. Trong codebase thiếu test, behavior này có thể bao gồm cả chi tiết không mong muốn: thứ tự kết quả, rounding, error message/API status, query side effect, thứ tự event, audit record và retry behavior. Trước khi sửa, phải quyết định behavior nào là contract cần giữ, behavior nào là bug cần thay đổi riêng.

Không có quy trình nào làm refactor “an toàn tuyệt đối”. Mục tiêu là giảm kích thước mỗi bước, tạo bằng chứng phù hợp ở boundary rủi ro và giữ khả năng dừng/rollback.

## 1. Chọn scope bằng change scenario

Viết câu hỏi cụ thể trước khi chạm code: “tách tính shipping cost để thay đổi carrier policy mà không sửa checkout orchestration”, không phải “làm class này clean”. Xác định:

- behavior và consumer bị ảnh hưởng;
- dữ liệu persistent hoặc external side effect;
- invariant, permission và failure mode;
- code path/tenant/version đang chạy;
- tiêu chí thành công: testability, giảm duplication, change isolation, query/latency.

Nếu refactor và product behavior change cùng lúc, tách thành hai bước/PR khi có thể. Khi behavior hiện tại sai, ghi rõ mục tiêu mới và test riêng để review không nhầm bug fix với structural change.

## 2. Tạo baseline trước khi đổi cấu trúc

Ưu tiên unit/contract tests cho pure/domain behavior, integration tests cho DB/queue/filesystem/provider boundary, và characterization tests để ghi nhận legacy behavior chưa được tài liệu hóa. Ví dụ test characterization cho kết quả legacy:

```php
final class LegacyPriceCalculatorTest extends TestCase
{
    public function test_discount_threshold_behavior_is_recorded(): void
    {
        $calculator = new LegacyPriceCalculator();

        self::assertSame(9500, $calculator->totalFor(10000));
        self::assertSame(10000, $calculator->totalFor(9999));
    }
}
```

Tên test nên thể hiện behavior quan sát được, không khẳng định behavior đó là đúng nghiệp vụ. Khi chủ sản phẩm xác nhận rule khác, đổi test trong một bước có chủ đích. Với hệ thống không có test, tạo fixture từ production-like cases đã ẩn dữ liệu nhạy cảm, snapshot output hoặc chạy differential comparison trên dữ liệu đại diện. Snapshot chỉ phát hiện khác biệt; người review vẫn phải quyết định khác biệt nào được chấp nhận.

## 3. Đi từng bước nhỏ, giữ thay đổi cơ học tách biệt

Một refactoring điển hình: rename symbol → extract method giữ nguyên biểu thức → extract collaborator → chuyển caller → xóa implementation cũ. Sau mỗi bước chạy formatter/static analysis/test liên quan. Dùng IDE rename hoặc AST-aware tooling cho symbol; search/replace text có thể sửa comment/string hoặc bỏ sót dynamic call.

Tránh đồng thời đổi thuật toán, format toàn file, rename public API và chuyển module. Diff nhỏ giúp reviewer thấy behavior có đổi không. Nếu cần thêm interface/seam để test, tạo seam tối thiểu và kiểm tra semantics; không dựng abstraction framework-wide chỉ để mock một unit.

```text
baseline behavior → introduce seam → move code without semantic change
                   → verify → switch caller → verify → remove old path
```

Giữ code compile ở mỗi checkpoint giúp `git bisect`, revert và review dễ hơn. Không xóa test chỉ vì nó khó qua sau refactor; xem test đang ghim implementation detail hay đang bảo vệ contract thật.

## 4. Refactor database schema theo expand-contract

Code refactor thuần có thể deploy nhanh hơn thay đổi schema. Với rolling deployment, phiên bản ứng dụng cũ và mới có thể chạy đồng thời:

1. **Expand:** thêm column/table/index tương thích, giữ đường ghi/đọc cũ.
2. **Dual-read/write hoặc backfill:** chỉ khi cần; định nghĩa source of truth và conflict policy.
3. **Switch:** deploy code đọc/ghi cấu trúc mới, đo parity và lỗi.
4. **Contract:** sau khi mọi consumer cũ đã rời, xóa column/path cũ ở release riêng.

Backfill cần batch size, checkpoint, idempotency, lock/replica load và khả năng resume. Không đổi tên/drop column trong migration cùng lúc với deploy code nếu old process còn dùng schema đó. Test rollback migration không đảm bảo rollback dữ liệu đã chuyển đổi; cần kế hoạch restore/forward-fix.

## 5. Side effects, concurrency và retry

Bao refactor trong transaction chỉ bảo vệ ghi ở cùng database/resource. Gửi email, gọi payment API hoặc publish queue không tự rollback cùng DB. Khi tách method/class, giữ transaction boundary, lock/version check, authorization và idempotency semantics. Không chuyển call từ sau commit vào trong transaction mà không xem thời gian lock và failure behavior.

Nếu job có thể chạy lại, test duplicate delivery, retryable/non-retryable error và thứ tự side effect. Khi cần publish event nhất quán với DB, cân nhắc transactional outbox; khi cần thay behavior xuyên nhiều service, cần compensation/workflow thay vì giả định transaction phân tán.

## 6. Kiểm tra rollout bằng tín hiệu vận hành

Ngoài automated tests, quan sát error rate, latency, query count, lock wait, queue retry/dead-letter và business metric phù hợp. Với change rủi ro cao, rollout theo tenant/canary có thể giảm blast radius; feature flag cần owner, điều kiện disable, test nhánh và deadline gỡ bỏ. Log/correlation ID phải cho phép đối chiếu old/new path mà không ghi secret hoặc dữ liệu nhạy cảm.

Rollback code không phải lúc nào cũng khả thi sau khi schema/data đã đổi. Xác định trước rollback, forward-fix và compatibility window; nếu dữ liệu đã biến đổi một chiều, backup/restore hoặc migration bù là một phần của kế hoạch.

## 7. Khi dừng refactor hoặc chọn cách khác

- Không có consumer/change scenario cụ thể và code không gây friction: ghi nhận, chưa cần sửa.
- Một extraction chỉ tạo pass-through class: giữ code tại chỗ hoặc tìm boundary thật.
- Refactor đòi hỏi đổi behavior không có owner xác nhận: tách thành product decision.
- Test không có khả năng chứng minh behavior quan trọng: thêm characterization/observability trước hoặc chọn scope nhỏ hơn.
- Branch tồn tại quá lâu và drift lớn: chia seam/deploy nhỏ thay vì giữ một rewrite branch khổng lồ.

## Checklist trước khi merge

1. Contract cũ và behavior chủ ý thay đổi được ghi rõ chưa?
2. Diff có thay đổi behavior không chủ ý hay formatting nhiễu không?
3. Unit, integration, migration và static analysis liên quan đã chạy ở mức phù hợp chưa?
4. Database/schema có tương thích rolling deploy và rollback plan không?
5. Authorization, transaction, idempotency, event ordering có được giữ không?
6. Có metric/log/canary để phát hiện regression production không?
7. Abstraction mới có caller thật và ownership rõ không?

## Kết luận

Refactoring an toàn là chuỗi thay đổi có thể kiểm chứng, không phải lời hứa “tests pass nên không thể có regression”. Xác định contract, tạo baseline, thay đổi nhỏ, bảo vệ persistence/external effects và theo dõi rollout. Mức bằng chứng phải tương xứng với blast radius của behavior đang sửa.
