---
title: "Advanced Networking: Hiểu sâu về Hạ tầng Mạng"
description: "Hệ thống câu hỏi về DNS, TCP/UDP internals, TLS handshake, CDN và các kỹ thuật debug mạng nâng cao."
date: 2025-12-18
tags: [networking, tcp, udp, dns, tls, security]
image: /prezet/img/ogimages/knowledge-advanced-networking.webp
---

## Người mới bắt đầu (Beginner)

<details>
  <summary>Q1: Địa chỉ IP là gì? Phân biệt IPv4 và IPv6.</summary>

  **Trả lời:**
  IP address định danh interface trong một network scope để định tuyến packet; host có thể có nhiều địa chỉ/interface và address không nhất thiết định danh duy nhất một thiết bị/người dùng.

- IPv4: 32-bit (ví dụ: 192.168.1.1), giới hạn khoảng 4 tỷ địa chỉ.
- IPv6: 128-bit (ví dụ: 2001:0db8:...), cung cấp số lượng địa chỉ gần như vô hạn.

</details>

<details>
  <summary>Q2: DNS (Domain Name System) đóng vai trò gì?</summary>

  **Trả lời:**
  Đóng vai trò "danh bạ điện thoại" của Internet, giúp chuyển đổi tên miền dễ nhớ (google.com) thành địa chỉ IP mà máy tính hiểu được.
</details>

<details>
  <summary>Q3: Phân biệt TCP và UDP một cách đơn giản.</summary>
  
  **Trả lời:**

- TCP cung cấp reliable ordered byte stream (retransmission/flow + congestion control); application vẫn phải xử lý disconnect, timeout và duplicate operation ở mức request.
- UDP datagram không tự cung cấp delivery/order/retransmission; protocol ở application có thể xây các cơ chế đó. UDP không mặc định nhanh hơn—latency/loss/congestion control phụ thuộc workload/protocol.

</details>

<details>
  <summary>Q4: Cổng (Port) là gì? Các cổng phổ biến 80, 443, 22.</summary>
  
  **Trả lời:**
  Là điểm cuối của giao tiếp để phân loại dịch vụ.

- 80: HTTP.
- 443: HTTPS.
- 22: SSH.

</details>

<details>
  <summary>Q5: DHCP là dịch vụ gì?</summary>
  
  **Trả lời:**
  Tự động cấp phát địa chỉ IP cho các thiết bị khi chúng tham gia vào mạng.
</details>

## Trung cấp (Intermediate)

<details>
  <summary>Q1: Giải thích quá trình "TCP 3-Way Handshake".</summary>

  **Trả lời:**

  1. Client gửi **SYN**.
  2. Server phản hồi **SYN-ACK**.
  3. Client gửi lại **ACK**.
  Sau 3 bước này, kết nối chính thức được thiết lập.

</details>

<details>
  <summary>Q2: DNS Lookup hoạt động như thế nào (Recursive vs Iterative)?</summary>

  **Trả lời:**

  - Recursive query: client yêu cầu resolver trả lời cuối cùng hoặc lỗi; recursive resolver thường thay client hỏi upstream.
  - Iterative query: server trả referral/answer tốt nhất hiện có; resolver tiếp tục hỏi root/TLD/authoritative theo delegation. Client application thường không tự đi lần toàn bộ hierarchy.

</details>

<details>
  <summary>Q3: TTL (Time To Live) trong DNS nghĩa là gì?</summary>

  **Trả lời:**
  Thời gian (tính bằng giây) mà một bản ghi DNS được phép lưu trong bộ nhớ đệm (cache) trước khi phải đi hỏi lại server gốc.
</details>

<details>
  <summary>Q4: Bảng định tuyến (Routing Table) là gì?</summary>

  **Trả lời:**
  Là bản đồ chứa các quy tắc để Router biết nên gửi gói tin theo hướng nào (interface nào) để đến được đích.
</details>

<details>
  <summary>Q5: Private IP vs Public IP và NAT.</summary>

  **Trả lời:**

- Private IP: Dùng trong mạng nội bộ (LAN).
- Public IP: Dùng trên Internet.
- NAT (Network Address Translation): Kỹ thuật giúp nhiều máy dùng Private IP cùng đi ra ngoài Internet qua 1 Public IP duy nhất.

</details>

## Nâng cao (Advanced)

<details>
  <summary>Q1: Giải thích quá trình TLS 1.2 Handshake (HTTPS).</summary>

  **Trả lời:**

  TLS 1.2 có nhiều cipher suites/key-exchange modes. Với ECDHE thường gặp: ClientHello/ServerHello thương lượng version/cipher và ephemeral key shares; server gửi certificate và ký handshake parameters; client xác minh chain/hostname/time/policy và gửi ephemeral key share; hai bên suy ra shared secret rồi derive traffic keys, sau đó Finished messages xác nhận transcript/key agreement. RSA key transport là legacy mode, không phải mô hình chung; TLS 1.3 handshake khác và không dùng RSA key transport.

</details>

<details>
  <summary>Q2: TCP Flow Control vs Congestion Control.</summary>

  **Trả lời:**

- Flow Control: Ngăn client gửi quá nhanh làm server "ngạt thở" (dùng Window Size).
- Congestion Control: Ngăn toàn bộ mạng bị tắc nghẽn (dùng các thuật toán như Slow Start, Congestion Avoidance).

</details>

<details>
  <summary>Q3: Anycast routing là gì và ứng dụng trong CDN?</summary>
  
  **Trả lời:**
  Nhiều site announce cùng prefix; routing policy/BGP chọn route theo topology/policy, không nhất thiết site địa lý gần nhất hay latency thấp nhất. Anycast hữu ích cho DNS/CDN/edge, nhưng route changes, stateful session affinity và asymmetric paths phải được tính đến.
</details>

<details>
  <summary>Q4: BGP (Border Gateway Protocol) là gì?</summary>
  
  **Trả lời:**
  BGP trao đổi reachability/prefix và path attributes giữa AS; mỗi AS áp local policy trước khi chọn route. BGP không tìm đường ngắn nhất theo latency và không tự bảo đảm route an toàn/đúng; filtering, RPKI/route-origin validation và monitoring là một phần vận hành.
</details>

<details>
  <summary>Q5: MTU (Maximum Transmission Unit) và lỗi phân mảnh (Fragmentation).</summary>
  
  **Trả lời:**
  MTU là payload tối đa của layer-3 packet trên link/path; 1500 bytes phổ biến cho Ethernet IP MTU nhưng tunnel/VPN/PPPoE có thể làm nhỏ hơn. IPv4 fragmentation phụ thuộc DF/path behavior; IPv6 router không fragment packet transit, sender cần Path MTU Discovery/Packetization Layer PMTU discovery. PMTU black hole có thể gây treo các payload lớn; không phải mọi packet quá MTU đều bị router xẻ nhỏ.
</details>

## Kiến trúc sư (Architect)

<details>
  <summary>Q1: Thiết kế hệ thống DNS phục vụ 1 tỷ request/ngày với độ trễ < 10ms.</summary>
  
  **Trả lời:**
  Sử dụng mô hình **Anycast IP** để phân tán traffic tới hàng trăm Edge nodes. Triển khai nhiều tầng Caching. Sử dụng Load Balancer tầng 4 hiệu năng cao (như DPDK) để xử lý gói tin UDP nhanh nhất có thể.
</details>

<details>
  <summary>Q2: Phân tích sự đánh đổi khi sử dụng gRPC over HTTP/2 so với REST over HTTP/1.1.</summary>
  
  **Trả lời:**
  gRPC dùng protobuf/HTTP/2, typed contract và multiplex streams; browser cần gRPC-Web/proxy support, và TCP-level packet loss vẫn có thể chặn tiến triển của streams trên một connection. REST mô tả architectural style, không phải HTTP/1.1; REST có thể chạy HTTP/2/3 và dùng JSON hoặc representation khác. So sánh theo interoperability, schema evolution, streaming, tooling, payload/CPU và latency trong workload thực.
</details>

<details>
  <summary>Q3: Tầm nhìn: Liệu QUIC (HTTP/3) có giải quyết được hoàn toàn các nhược điểm của TCP?</summary>
  
  **Trả lời:**
  QUIC chạy trên UDP, TLS 1.3 integrated, tránh TCP-level head-of-line giữa các stream khi packet của stream khác bị mất; mỗi stream vẫn giữ ordering riêng. Connection migration dùng connection IDs/path validation. 0-RTT chỉ áp dụng trong điều kiện resumption và early data có thể bị replay, nên chỉ dùng cho request idempotent/replay-safe; không coi 0-RTT là round-trip-free cho mọi handshake. UDP blocking/CPU cost phụ thuộc network và implementation, cần đo.
</details>

## Tình huống thực tế (Practical Scenarios)

<details>
  <summary>S1: API bị lỗi thỉnh thoảng mất kết nối ("Connection reset by peer"). Bạn dùng tool gì để debug mạng?</summary>
  
  **Xử lý:** 1. Dùng `tcpdump` hoặc Wireshark để bắt gói tin. 2. Kiểm tra xem server có gửi gói RST không. 3. Kiểm tra Firewall/Load Balancer có timeout kết nối quá sớm không.
</details>

<details>
  <summary>S2: Website load chậm ở một số khu vực. Làm sao để kiểm tra lỗi định tuyến?</summary>
  
  **Xử lý:** Dùng lệnh `mtr` (My Traceroute) hoặc `traceroute`. Nó sẽ chỉ ra gói tin bị chậm hoặc mất tại node (nhà mạng) nào trên đường đi.
</details>

## Nên biết

- Mô hình OSI 7 tầng (đặc biệt tầng 3, 4, 7).
- Cách hoạt động của DNS và HTTPS.
- Các lệnh debug mạng: ping, telnet, curl, dig, mtr.

## Lưu ý

- Quên cấu hình bản ghi `A` hoặc `CNAME` đúng trong DNS.
- Không quan tâm tới độ trễ (latency) khi gọi các API ở region khác nhau.
