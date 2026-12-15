---
title: "Geohash: spatial prefilter, boundary cases và exact distance"
excerpt: "Dùng cell prefix để thu hẹp candidate vị trí, sau đó lọc theo khoảng cách thật; xử lý border, precision và query plan."
date: 2026-04-18
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-geohash-spatial-indexing.webp
tags: [algorithms, geospatial, geohash, database]
---

Geohash interleave bit của latitude/longitude rồi encode thành chuỗi. Prefix chung biểu thị các điểm nằm trong một cell chung; prefix dài hơn cho cell nhỏ hơn. Nó là spatial index dạng grid để prefilter candidate, không phải phép đo khoảng cách và không đồng nghĩa các điểm gần luôn có prefix gần nhau khi qua ranh cell.

## Radius search là hai bước

1. Từ center/radius, tính bounding box và tập geohash cell giao với vùng cần tìm, gồm các neighbor cần thiết.
2. Query candidate theo các prefix/range, rồi tính exact distance (Haversine/geodesic phù hợp) và lọc `distance <= radius`.

```sql
-- Minh họa candidate ranges, cách biểu diễn phụ thuộc DB/index.
SELECT id, latitude, longitude
FROM locations
WHERE (geohash >= :prefix_low AND geohash < :prefix_high)
   OR ...;
```

`LIKE 'prefix%'` chỉ dùng index hiệu quả khi collation/operator và query plan phù hợp; nhiều prefix có thể cần range union/temporary table. Kiểm tra `EXPLAIN` của DB cụ thể. Không áp Haversine lên toàn bộ hàng triệu dòng rồi kết luận “không dùng được index”; bounding box cũng có thể dùng latitude/longitude index, còn DB có spatial type/index thường là lựa chọn tốt hơn.

## Precision, biên và tọa độ

Precision quyết định kích thước cell theo cả lat/lon, nhưng cell thực địa không vuông cùng diện tích ở mọi latitude vì longitude co lại gần cực. Chọn precision để candidate volume hợp lý, không chỉ theo một số km cố định. Radius lớn có thể cắt nhiều cell; cực địa lý và antimeridian cần bounding geometry đúng.

Neighbor query phải xét mọi cell giao bounding box, không mặc định luôn đúng 8 neighbor khi vùng/radius hoặc tọa độ gần biên đặc biệt. Query dư candidate là chấp nhận được vì bước exact filter loại false positive; thiếu cell gây false negative. Validate latitude [-90,90], longitude [-180,180], unit radius và Earth model nhất quán.

Benchmark số candidate, rows examined, latency p95, write amplification và update/delete chi phí theo mật độ dữ liệu thực. Với DB có index không gian native, so sánh geohash với R-tree/GiST/SPATIAL index; chọn theo engine và workload thay vì mặc định geohash luôn nhanh hơn.
