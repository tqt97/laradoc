---
title: "DRY: Khi hai đoạn code giống nhau nhưng đổi vì hai lý do"
excerpt: "Dùng ca ưu đãi giao hàng để phân biệt lặp biểu thức và lặp quy tắc nghiệp vụ, rồi kiểm quyết định tách hoặc gộp bằng hai bộ test."
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-dry-solid-real-world.webp
tags: [architecture, solid, dry, clean-code]
---

Hai luồng cùng kiểm tra tổng đơn từ 500.000 đồng để miễn phí giao hàng. Review đề nghị rút biểu thức vào `qualifiesForFreeShipping()`. Để quyết định, hãy hỏi bộ phận nào có quyền đổi từng ngưỡng và một lần đổi sẽ tác động đến ai.

## Trước thay đổi: Cùng ngưỡng, khác chính sách

Trong fixture này, chương trình web dùng tổng sau mã giảm giá. Với đại lý, hợp đồng dùng tổng trước giảm giá. Cả hai đầu vào đều là số nguyên tính bằng đồng và đã được tính đúng ở luồng của chúng. Bản đầu dùng một helper được chia sẻ:

```php
function qualifiesForFreeShipping(int $subtotal): bool
{
    return $subtotal >= 500_000;
}

qualifiesForFreeShipping($webSubtotalAfterDiscount);
qualifiesForFreeShipping($dealerSubtotalBeforeDiscount);
```

Marketing muốn nâng mức web lên 700.000 đồng. Đổi hằng số trong helper cũng đổi điều khoản đại lý. Một đơn đại lý trị giá 600.000 đồng sẽ mất quyền lợi dù hợp đồng giữ nguyên.

## Sau thay đổi: Tên và test chỉ đúng nơi chỉnh

```php
function qualifiesForWebPromotion(int $subtotalAfterDiscount): bool
{
    return $subtotalAfterDiscount >= 700_000;
}

function qualifiesForDealerContract(int $subtotalBeforeDiscount): bool
{
    return $subtotalBeforeDiscount >= 500_000;
}
```

Hai biểu thức có thể đặt ngay cạnh hai use case nếu mỗi luồng chỉ có một caller. Ví dụ tách thành hàm để thấy tên, cơ sở tính và ngưỡng; một Action hoặc Repository không bổ sung gì cho quyết định này.

| Ca trong fixture | Web trước | Web sau | Đại lý trước và sau |
| --- | --- | --- | --- |
| Tổng áp dụng của mỗi kênh là 499.999 đồng | Không | Không | Không |
| Tổng áp dụng của mỗi kênh là 500.000 đồng | Có | Không | Có |
| Tổng áp dụng của mỗi kênh là 700.000 đồng | Có | Có | Có |
| Cùng giỏ 710.000 đồng, giảm 150.000 đồng | Có | Không | Có |

Mốc “tổng áp dụng” lấy theo quy tắc từng kênh. Hàng cuối kiểm cả phép chọn tổng: web dùng 560.000 đồng, đại lý dùng 710.000 đồng.

## Khi gộp mới giảm rủi ro

Website và ứng dụng di động cùng hiển thị **một** chương trình web. Nếu mỗi nơi giữ một bản policy, lần nâng ngưỡng có thể khiến hai kênh báo phí khác nhau. Với hai đầu vào đã chuẩn hóa như nhau, dùng chung policy và chạy cùng các ca biên qua hai entry point giúp giữ một nguồn quy tắc.

Khi review, mô phỏng một lần đổi với người sở hữu quy tắc được ghi rõ. Với thay đổi riêng của web, số kỳ vọng phải đổi ở test đại lý là **0**, còn ca web phải phân biệt được hai mốc cũ và mới. Với thay đổi áp dụng cho cả website và ứng dụng, mục tiêu là **1 nơi định nghĩa ngưỡng** và cả hai đường gọi trả cùng kết quả tại biên. Nếu hai phần code sau này có cùng người phê duyệt, cùng input và cùng lịch thay đổi, có thể xem lại quyết định tách.
