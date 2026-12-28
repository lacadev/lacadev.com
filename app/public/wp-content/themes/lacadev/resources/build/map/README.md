# Tạo lại bản đồ hành chính Việt Nam (`vietnam-provinces.svg` & `vietnam-provinces-63.svg`)

1. Lấy đường dẫn `gjDownloadURL` (GeoJSON đầy đủ, KHÔNG dùng bản simplified) từ API Public Domain: `https://www.geoboundaries.org/api/current/gbOpen/VNM/ADM1/` và tải file `.geojson` về thư mục tạm (không commit file GeoJSON vào theme).
2. Chạy script Python thuần (không cần cài thư viện):
   - **Bản 34 tỉnh, thành (từ 01/07/2025, mặc định)**:
     `python3 resources/build/map/build-vn-map.py /tmp/vnm-adm1-full.geojson resources/images/map/vietnam-provinces.svg 0.002 0.45`
   - **Bản 63 tỉnh, thành (trước 01/07/2025)**:
     `python3 resources/build/map/build-vn-map.py /tmp/vnm-adm1-full.geojson resources/images/map/vietnam-provinces-63.svg 0.002 0.45 --level old`
3. Đầu ra gồm 3 lớp: `<g class="fills">` (34 hoặc 63 `<path id="p-{slug}" data-province="{slug}">` khớp `laca_vn_provinces()` / `laca_vn_provinces_old()`), `<g class="tiny-isles">` (đảo nhỏ < 2px giữ hình thật để thêm stroke nhấn) và `<path class="borders">`.
