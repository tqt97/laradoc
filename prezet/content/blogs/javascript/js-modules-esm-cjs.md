---
title: "ES Modules và CommonJS: semantics, interop và package boundary"
excerpt: "So sánh live bindings, runtime loading và cách cấu hình Node/bundler; tránh lỗi dual package khi chuyển module format."
date: 2026-04-18
category: JavaScript
image: /prezet/img/ogimages/blogs-javascript-js-modules-esm-cjs.webp
tags: [javascript, modules, esm, commonjs, nodejs]
---

ESM (`import`/`export`) là module system của ECMAScript với dependency graph có thể phân tích tĩnh. CommonJS (`require`/`module.exports`) là hệ thống Node truyền thống, trong đó module được thực thi và có thể gọi `require()` động. Không nên giản lược thành “ESM bất đồng bộ, CJS đồng bộ”: đặc tính loading thực tế phụ thuộc runtime, module graph và cách interop.

```js
// ESM: binding export là live binding
export let status = 'pending';
export function complete() { status = 'done'; }
```

ESM import binding phản ánh giá trị export được cập nhật, không phải bản copy thông thường. `import`/`export` ở top level tạo graph mà bundler có thể phân tích; tree shaking vẫn phụ thuộc side effects, package metadata và toolchain. Dynamic `import()` là cơ chế runtime/lazy loading.

CommonJS `require()` trả giá trị `module.exports` sau khi module evaluate; exports thường là object reference và circular dependency có thể quan sát export chưa hoàn chỉnh. `require()` có thể nằm trong nhánh điều kiện nên static analysis khó hơn, dù một số bundler vẫn phân tích được pattern cụ thể.

## Node package boundary

Trong Node, cách diễn giải `.js` phụ thuộc package scope và cấu hình `type`; `.mjs` và `.cjs` biểu thị rõ hơn ESM/CJS. `exports` map của package có thể cung cấp entry khác nhau cho `import` và `require`, nhưng dual publishing cần kiểm tra hai graph không tạo hai bản singleton của cùng package. Interop default/named export khác nhau theo loader và transpiler; đừng suy từ code chạy trong bundler sang Node trực tiếp.

```json
{
  "type": "module",
  "exports": {
    "import": "./dist/index.js",
    "require": "./dist/index.cjs"
  }
}
```

Khi chuyển đổi, kiểm tra test runner, scripts, config files, extension tương đối, `__dirname`/`import.meta.url`, dependency CJS-only và package exports. Với library, test consumer fixture riêng cho `import` và `require`, xác nhận types/declarations, side effects và singleton identity. Chọn một module format nếu ecosystem cho phép; dual package support tăng bề mặt tương thích và chi phí release.
