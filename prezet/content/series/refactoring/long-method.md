---
title: "Long Method – Khi một function trở thành “con quái vật”"
excerpt: "Nhận diện Long Method bằng decision complexity, state và side effects thay vì đếm dòng; chọn cách tách phù hợp và bảo toàn behavior khi refactor."
category: Refactoring
date: 2026-03-08
order: 4
image: /prezet/img/ogimages/series-refactoring-long-method.webp
---

> Trong quá trình code, có những method ban đầu rất nhỏ gọn, nhưng theo thời gian bị “nhồi nhét” thêm logic mà không được tách ra. Kết quả là một method dài lê thê, khó đọc, khó maintain và cực kỳ dễ bug. Đây chính là code smell **Long Method** – một trong những mùi code phổ biến nhất.

## **Long Method là gì?**

Hiểu đơn giản: một method có quá nhiều dòng code.

Không có ngưỡng dòng phổ quát. Đặt câu hỏi khi method có nhiều decision branch, nhiều loại side effect, nhiều local state phải giữ trong đầu, hoặc các thay đổi độc lập thường xuyên đụng vào cùng một đoạn.

Ví dụ dấu hiệu dễ nhận biết:

* Scroll mỏi tay vẫn chưa hết function
* Có nhiều comment giải thích từng đoạn
* Một method làm quá nhiều việc khác nhau
* Đọc xong không thể nói ngắn gọn “nó làm gì”

## **Vì sao lại xảy ra?**

Một số nguyên nhân phổ biến:

* “Thêm tí nữa thôi” → thêm 2 dòng → rồi thêm tiếp → thành cả đống
* Tâm lý ngại tạo method mới (“có 2 dòng thôi mà tách làm gì”)
* Viết code thì dễ, nhưng đọc lại thì khó → nhưng dev thường không để ý lúc viết
* Logic bị dính chặt vào nhau → càng khó tách → càng để nguyên

Kết quả: một mớ spaghetti code

## **Cách xử lý (Refactor như thế nào?)**

Comment giải thích **vì sao** (business exception, compatibility workaround, rounding policy) có thể rất có giá trị và nên giữ. Nếu comment chỉ đặt tên cho một khối behavior, hãy cân nhắc Extract Method; nhưng chỉ extract khi tên và boundary mới làm flow rõ hơn.

Một số hướng xử lý:

### Extract Method (tách method)

Tách một đoạn khi nó có boundary input/output và tên biểu đạt domain intent hoặc một bước có ý nghĩa trong workflow. Không phải mỗi block hay mỗi dòng đều cần method riêng; nếu tên mới chỉ lặp lại cú pháp, abstraction làm flow khó đọc hơn.

### Đặt tên có ý nghĩa

* Code tốt = đọc tên method là hiểu nó làm gì
* Ví dụ:

    ```php
    // Tên chung chung, không cho biết policy nào đang chạy
    process($order);

    // Tên nói rõ outcome/intent
    calculateOrderTotal($order);
    validateCheckoutCommand($command);
    sendOrderConfirmation($order);
    ```

### Cohesion quan trọng hơn công thức “một method, một việc”

Một orchestrator có thể gọi validation, domain behavior và persistence trong cùng workflow nếu contract của nó là điều phối use case. Tách theo side effect/boundary khi điều đó giúp kiểm soát retry, transaction hoặc test; đừng tách chỉ vì có nhiều động từ trong mô tả.

### Nhỏ nhưng rõ vẫn tốt hơn to mà rối

Đoạn 1–2 dòng vẫn có thể là một unit đáng tách nếu nó đặt tên cho policy quan trọng; ngược lại, đoạn dài có thể giữ nguyên nếu là một algorithm cohesive và việc chia nhỏ làm mất flow.

## **Lợi ích khi fix Long Method**

* Code dễ đọc hơn 👀
* Dễ test hơn 🧪
* Dễ maintain và scale hơn 📈

Extract Method không tự tạo reuse hoặc làm test dễ hơn: method phụ thuộc nhiều global/state vẫn khó kiểm tra. Lợi ích phải đến từ boundary rõ hơn, không phải số method tăng.

🧩 **Kết luận**

Long Method không phải lỗi cú pháp, mà là “nợ kỹ thuật”
Càng để lâu, càng khó trả.

> Viết code đừng chỉ nghĩ “chạy được là xong". Hãy nghĩ “6 tháng sau mình đọc lại có hiểu không?

Nếu câu trả lời là “không chắc”, trước tiên tạo fixture/test cho behavior hiện có, rồi chọn refactoring nhỏ nhất giúp đọc flow hoặc cô lập quyết định khó thay đổi.

👉 Ở bài tiếp theo, chúng ta sẽ bắt đầu với: [Refactor Long Method](/series/refactoring/refactor-long-method)

## Extract Method an toàn: dependency, state và thứ tự

Trước khi extract, đánh dấu biến được đọc/ghi, exception, I/O và thứ tự side effect của đoạn code. Method mới nên nhận dependency cần thiết qua parameter/collaborator, trả kết quả rõ và không tạo hidden global lookup. Nếu một biến local bị ghi ở nhiều đoạn, xác định đó là workflow state hay domain object trước khi đưa thành field.

Comment có thể mô tả rationale cần giữ; tách đoạn chỉ khi tên method diễn đạt một concept. Một helper tên `processData()` không giảm cognitive load. Nếu method ngắn nhưng nhiều conditional combinations, decomposing conditional hoặc policy object có thể tốt hơn; nếu function dài nhưng một algorithm cohesive (parser/serializer), chỉ chia khi boundary làm rõ trách nhiệm.

Characterization tests nên kiểm tra cả return value lẫn side effect/order. Với code dùng `time()`, random, static state hoặc database, inject clock/port hoặc dùng integration fixture để test deterministic behavior.
