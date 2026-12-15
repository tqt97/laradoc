---
title: "Trie và Radix Tree: autocomplete, prefix query và memory trade-off"
excerpt: "Mô hình hóa từ khóa theo prefix; phân tích lookup, enumeration, Unicode normalization và cách xếp hạng kết quả autocomplete."
date: 2026-04-18
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-trie-prefix-tree.webp
tags: [algorithms, trie, search, data-structures]
---

Trie lưu từng symbol trên cạnh và prefix trên đường từ root tới node. Hai từ cùng prefix chia sẻ node đầu. Với key dài L, exact lookup/insert cần O(L) symbol steps (giả sử child lookup expected O(1)); autocomplete tìm node prefix O(P), rồi enumerate subtree tương ứng với số node/kết quả cần duyệt. Hash map từ symbol → child tiết kiệm nhánh thưa nhưng tốn metadata; fixed alphabet array nhanh hơn ở alphabet nhỏ, đổi lại nhiều slot rỗng.

## Semantics trước khi lưu key

Quyết định normalization là một phần của key contract: case folding, Unicode normalization (NFC/NFD), accent sensitivity, whitespace, locale và tokenization. PHP byte indexing không đồng nghĩa Unicode character; phải encode/decode code point/grapheme theo domain. Nếu normalize khác nhau giữa write và query, prefix match sẽ sai.

Node thường cần `children` và terminal marker/value. Nếu một key vừa là prefix của key khác, terminal marker phân biệt “key hoàn chỉnh” với node trung gian. Xóa key phải bỏ terminal, rồi prune node không còn child và không phải terminal; không xóa shared prefix của key khác.

## Autocomplete không chỉ là enumerate

Trie thuần có thể tìm mọi completion nhưng không tự xếp hạng theo popularity, freshness, locale hay quyền truy cập. Duyệt toàn bộ subtree mỗi keystroke có thể đắt; lưu top-K tại node tăng write/update cost và memory. Với hàng triệu keys, compressed radix tree gộp chuỗi unary, static trie/FST có thể nén tốt hơn, còn search engine/index chuyên dụng có thể phù hợp nếu cần fuzzy search, ranking hoặc distributed updates.

Trie resident trong một PHP worker nhân memory theo số worker và chứa stale data nếu không có invalidation/versioning. DB B-Tree prefix search có thể đủ cho workload nhỏ; full-text search khác với prefix search và `LIKE '%term%'` thường không dùng plain B-Tree prefix index. Đo memory per key, update rate, p95 query, candidate count và rebuild cost bằng corpus đại diện.

Test empty key, key prefix của key khác, duplicate insertion, delete một nhánh chung, case/Unicode normalization, ký tự ngoài alphabet dự kiến và giới hạn số kết quả. Trie giải quyết truy vấn theo prefix; nó không thay thế ranking, authorization hay nguồn dữ liệu chuẩn.
