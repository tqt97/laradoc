---
title: "Event Delegation: xử lý sự kiện theo ranh giới component"
excerpt: "Dùng bubbling để xử lý phần tử động, với containment, closest(), semantics sự kiện và các giới hạn cần biết."
date: 2026-04-18
category: JavaScript
image: /prezet/img/ogimages/blogs-javascript-js-event-delegation.webp
tags: [javascript, events, dom, architecture]
---

Event delegation đăng ký listener trên một ancestor ổn định rồi phân loại event từ descendant. Nó đặc biệt hữu ích với danh sách thay đổi liên tục: node thêm sau vẫn được xử lý mà không cần đăng ký listener riêng. Đây là lựa chọn kiến trúc và quản lý vòng đời; không nên mặc định rằng hàng nghìn listener luôn gây vấn đề hiệu năng.

## Phân biệt target và currentTarget

- `event.target` là node khởi phát event; có thể là `span` hoặc `svg` nằm sâu bên trong nút.
- `event.currentTarget` là node đang chạy listener, tức ancestor được chọn để delegate.
- `closest()` tìm phần tử khớp selector từ node hiện tại đi lên; cần kiểm tra phần tử tìm được có còn nằm trong vùng delegate.

```html
<ul id="orders">
  <li data-order-id="42"><button type="button" data-action="cancel"><span>Hủy</span></button></li>
</ul>
```

```javascript
const list = document.querySelector('#orders');

list.addEventListener('click', (event) => {
  if (!(event.target instanceof Element)) return;

  const button = event.target.closest('button[data-action="cancel"]');
  if (!button || !list.contains(button)) return;

  const row = button.closest('[data-order-id]');
  if (!row || !list.contains(row)) return;

  cancelOrder(row.dataset.orderId);
});
```

Kiểm tra containment ngăn selector bắt nhầm một nút cùng loại nằm ngoài vùng quản lý hoặc trong cấu trúc lồng. Với component có nested list, nên kiểm tra row gần nhất thuộc list hiện tại thay vì chỉ kiểm tra `contains`.

## Chọn ancestor và event phù hợp

Đặt listener ở ancestor gần nhất có lifecycle ổn định, không mặc định gắn lên `document`. Phạm vi hẹp giảm va chạm với component khác và làm ownership rõ hơn. `click`, `input` và nhiều event giao diện phổ biến bubble; một số event như `focus`/`blur` không bubble theo cách thông thường. Có thể dùng `focusin`/`focusout`, capture phase hoặc listener trực tiếp tùy semantics.

Event có thể bị `stopPropagation()` ở descendant; delegation phía trên khi đó không nhận được event. Shadow DOM còn giới hạn khả năng truy cập target nội bộ; event composed có thể retarget và cần xem `composedPath()`. Với custom element hoặc component encapsulated, ưu tiên public event contract thay vì dò DOM nội bộ.

## Khi nào không nên delegate

Listener trực tiếp dễ hiểu hơn cho ít node ổn định, event cần cấu hình riêng theo node, hoặc event không bubble. Delegation cũng không tự động tối ưu mọi trường hợp: handler phân nhánh lớn, selector phức tạp và propagation rộng có thể làm code khó bảo trì. Chọn theo vòng đời node và ranh giới sở hữu, sau đó đo nếu hiệu năng thực sự là mục tiêu.

Khi dùng delegation, test click trên node lồng, node được thêm sau, nested component, vùng ngoài ancestor và trường hợp propagation bị chặn. Không dùng `event.target.tagName === 'LI'` vì markup bên trong thay đổi sẽ làm handler ngừng hoạt động.
