---
title: "Dynamic Programming: Thiết kế state, recurrence và thứ tự tính"
excerpt: "Giải bài toán DP bằng state có nghĩa, recurrence chứng minh được và complexity theo số trạng thái cùng số chuyển tiếp."
date: 2026-04-11
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-dynamic-programming-basics.webp
tags: [algorithms, dynamic-programming, optimization, recursion]
---

Dynamic Programming (DP) là cách giải bài toán tối ưu/đếm khi lời giải có thể xây từ các trạng thái nhỏ hơn và những trạng thái con được dùng lại. “Có recursion” chưa đủ để là DP; cần mô tả rõ state, recurrence, base case và thứ tự mà dependency được tính.

## Bốn bước thiết kế

1. **State:** xác định chính xác câu hỏi mà `dp[state]` trả lời. State thiếu dimension sẽ gộp các tình huống không tương đương.
2. **Recurrence:** liệt kê lựa chọn cuối cùng hoặc tiền nhiệm hợp lệ; chứng minh chúng bao phủ nghiệm và không bỏ sót.
3. **Base case:** xử lý trạng thái nhỏ nhất/không có lựa chọn, kể cả input rỗng.
4. **Evaluation order:** đảm bảo mọi dependency đã được tính trước khi đọc; từ đó chọn memoization hay tabulation.

Ví dụ Fibonacci: `dp[i]` là số cách đến bậc i khi mỗi lần lên 1 hoặc 2 bậc. `dp[i] = dp[i-1] + dp[i-2]`, base `dp[0]=1`, `dp[1]=1`. Có n+1 state và O(1) work/state nên O(n) time; giữ hai giá trị trước làm O(1) space.

## Top-down và bottom-up

Top-down dùng recursion + memoization, dễ viết sát recurrence và chỉ tính state reachable. Chi phí gồm call stack, map/cache lookup và nguy cơ recursion depth. Bottom-up duyệt thứ tự phụ thuộc, tránh recursion nhưng có thể tính state không reachable. Chọn theo graph dependency và memory layout, không phải bottom-up luôn nhanh hơn.

Complexity phải tính số state thực sự, số transition mỗi state và cost của mỗi transition. Nếu có O(nW) state nhưng mỗi state quét thêm O(n), tổng có thể là O(n²W), không được chỉ gọi chung là O(nW). Memoization còn lưu key; PHP associative array có overhead đáng kể so với một mảng packed nên lý thuyết O(states) không cho biết byte thực tế.

## Tối ưu bộ nhớ cần giữ đúng dependency

Có thể nén chiều khi mỗi tầng chỉ phụ thuộc tầng trước. Hướng vòng lặp quyết định state cũ hay state vừa cập nhật được đọc:

- 0/1 knapsack duyệt capacity giảm dần để mỗi item chỉ dùng một lần.
- Unbounded knapsack thường duyệt tăng dần để item hiện tại được dùng lại.

Nén một chiều thường làm mất thông tin truy vết lựa chọn. Nếu cần reconstruct solution, giữ parent/decision hoặc tính lại một phần; đánh giá memory-time trade-off trước khi bỏ bảng.

## DP, divide-and-conquer và greedy

Divide-and-conquer chia thành subproblem độc lập rồi kết hợp; DP thường hưởng lợi khi subproblem overlap và cache tránh tính lặp. Greedy chọn local choice theo một quy tắc; chỉ đúng khi có chứng minh exchange/cut property hoặc cấu trúc tương đương. Không chọn DP chỉ vì bài toán “phức tạp”; đôi khi greedy hoặc shortest path algorithm giải tốt hơn.

## Ví dụ: Longest Common Subsequence

LCS là subsequence chung dài nhất, không yêu cầu ký tự liền nhau; khác longest common substring. Đặt `dp[i][j]` là độ dài LCS của prefix dài i và j. Nếu ký tự cuối bằng nhau, `dp[i][j] = dp[i-1][j-1] + 1`; nếu khác, lấy max của bỏ ký tự cuối phía thứ nhất hoặc thứ hai. Base row/column bằng 0. Có `O(nm)` state/time.

Nếu chỉ cần độ dài, lưu hai row và hoán đổi chiều để dùng `O(min(n,m))` space. Nếu cần reconstruct chuỗi, giữ direction/parent dùng O(nm) bộ nhớ, hoặc dùng divide-and-conquer như Hirschberg để giảm memory với chi phí tính lại. Với text Unicode, xác định đơn vị so sánh (byte/code point/grapheme); `strlen`/string offset PHP mặc định thao tác byte.

LCS cũng giải thích vì sao diff algorithm cần thêm tie-breaking/output policy: nhiều subsequence tối ưu có thể cùng độ dài nhưng sinh patch khác. Không khẳng định mọi hệ thống version control dùng đúng LCS cổ điển; thuật toán thực tế có thể tối ưu theo workload và heuristic.

## Kiểm chứng recurrence

Với input nhỏ, viết brute-force làm oracle rồi so kết quả DP cho mọi input trong miền nhỏ. Thử n=0/1, giá trị trùng, weight/cost 0, giới hạn đúng bằng capacity và trường hợp không có nghiệm. Kiểm thêm reconstruction: lựa chọn trả về phải hợp lệ và objective tính từ lựa chọn phải bằng `dp`.

Khi recurrence sai, thêm memoization chỉ làm sai nhanh hơn. Viết định nghĩa state bằng một câu có thể đọc độc lập trước khi code, rồi dùng nó để xem từng chỉ số trong recurrence có cùng nghĩa hay không.
