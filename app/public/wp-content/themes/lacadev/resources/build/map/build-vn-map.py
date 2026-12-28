#!/usr/bin/env python3
"""
Build administrative Vietnam SVG map (34 new provinces or 63 old provinces) with clean
inter-province borders from full geoBoundaries gbOpen VNM ADM1 GeoJSON (Public Domain).

Usage:
    python3 build-vn-map.py <full.geojson> <output.svg> [snap=0.002] [eps=0.45] [--level new|old]

Source data:
    geoBoundaries gbOpen VNM ADM1 (Public Domain)
    API: https://www.geoboundaries.org/api/current/gbOpen/VNM/ADM1/
    Field: gjDownloadURL (full geometry — required so shared edges snap cleanly)
"""

import json
import math
import sys
from collections import Counter, defaultdict

# 34 provinces/municipalities (Resolution 202/2025/QH15, effective 01/07/2025)
# SYNC WARNING: PROVINCE_MERGE and OLD_SLUG below MUST stay strictly synchronized with
# laca_vn_provinces() and laca_vn_provinces_old() in app/helpers/provinces.php.
PROVINCE_MERGE = {
    'ha-noi': ['Hà Nội'],
    'hue': ['Thừa Thiên Huế'],
    'lai-chau': ['Lai Châu'],
    'dien-bien': ['Điện Biên'],
    'son-la': ['Sơn La'],
    'lang-son': ['Lạng Sơn'],
    'quang-ninh': ['Quảng Ninh'],
    'thanh-hoa': ['Thanh Hóa'],
    'nghe-an': ['Nghệ An'],
    'ha-tinh': ['Hà Tĩnh'],
    'cao-bang': ['Cao Bằng'],
    'tuyen-quang': ['Tuyên Quang', 'Hà Giang'],
    'lao-cai': ['Lào Cai', 'Yên Bái'],
    'thai-nguyen': ['Thái Nguyên', 'Bắc Kạn'],
    'phu-tho': ['Phú Thọ', 'Vĩnh Phúc', 'Hòa Bình'],
    'bac-ninh': ['Bắc Ninh', 'Bắc Giang'],
    'hung-yen': ['Hưng Yên', 'Thái Bình'],
    'hai-phong': ['Hải Phòng', 'Hải Dương'],
    'ninh-binh': ['Ninh Bình', 'Hà Nam', 'Nam Định'],
    'quang-tri': ['Quảng Trị', 'Quảng Bình'],
    'da-nang': ['Đà Nẵng', 'Quảng Nam'],
    'quang-ngai': ['Quảng Ngãi', 'Kon Tum'],
    'gia-lai': ['Gia Lai', 'Bình Định'],
    'khanh-hoa': ['Khánh Hòa', 'Ninh Thuận'],
    'lam-dong': ['Lâm Đồng', 'Đắk Nông', 'Bình Thuận'],
    'dak-lak': ['Đắk Lắk', 'Phú Yên'],
    'tp-hcm': ['Ho Chi Minh', 'Bình Dương', 'Bà Rịa–Vũng Tàu', 'Côn Đảo'],
    'dong-nai': ['Đồng Nai', 'Bình Phước'],
    'tay-ninh': ['Tây Ninh', 'Long An'],
    'can-tho': ['Cần Thơ', 'Sóc Trăng', 'Hậu Giang'],
    'vinh-long': ['Vĩnh Long', 'Bến Tre', 'Trà Vinh'],
    'dong-thap': ['Đồng Tháp', 'Tiền Giang'],
    'ca-mau': ['Cà Mau', 'Bạc Liêu'],
    'an-giang': ['An Giang', 'Kiên Giang'],
}

# 63 provinces/municipalities (prior to 01/07/2025) mapped from geoBoundaries shapeName
# SYNC WARNING: Must match all 63 slugs in laca_vn_provinces_old() in app/helpers/provinces.php.
OLD_SLUG = {
    'Hà Giang': 'ha-giang',
    'Cao Bằng': 'cao-bang',
    'Bắc Kạn': 'bac-kan',
    'Tuyên Quang': 'tuyen-quang',
    'Lào Cai': 'lao-cai',
    'Yên Bái': 'yen-bai',
    'Thái Nguyên': 'thai-nguyen',
    'Lạng Sơn': 'lang-son',
    'Quảng Ninh': 'quang-ninh',
    'Bắc Giang': 'bac-giang',
    'Phú Thọ': 'phu-tho',
    'Điện Biên': 'dien-bien',
    'Lai Châu': 'lai-chau',
    'Sơn La': 'son-la',
    'Hòa Bình': 'hoa-binh',
    'Hà Nội': 'ha-noi',
    'Vĩnh Phúc': 'vinh-phuc',
    'Bắc Ninh': 'bac-ninh',
    'Hải Dương': 'hai-duong',
    'Hải Phòng': 'hai-phong',
    'Hưng Yên': 'hung-yen',
    'Thái Bình': 'thai-binh',
    'Hà Nam': 'ha-nam',
    'Nam Định': 'nam-dinh',
    'Ninh Bình': 'ninh-binh',
    'Thanh Hóa': 'thanh-hoa',
    'Nghệ An': 'nghe-an',
    'Hà Tĩnh': 'ha-tinh',
    'Quảng Bình': 'quang-binh',
    'Quảng Trị': 'quang-tri',
    'Thừa Thiên Huế': 'thua-thien-hue',
    'Đà Nẵng': 'da-nang',
    'Quảng Nam': 'quang-nam',
    'Quảng Ngãi': 'quang-ngai',
    'Bình Định': 'binh-dinh',
    'Phú Yên': 'phu-yen',
    'Khánh Hòa': 'khanh-hoa',
    'Ninh Thuận': 'ninh-thuan',
    'Bình Thuận': 'binh-thuan',
    'Kon Tum': 'kon-tum',
    'Gia Lai': 'gia-lai',
    'Đắk Lắk': 'dak-lak',
    'Đắk Nông': 'dak-nong',
    'Lâm Đồng': 'lam-dong',
    'Bình Phước': 'binh-phuoc',
    'Tây Ninh': 'tay-ninh',
    'Bình Dương': 'binh-duong',
    'Đồng Nai': 'dong-nai',
    'Bà Rịa–Vũng Tàu': 'ba-ria-vung-tau',
    'Côn Đảo': 'ba-ria-vung-tau',
    'Ho Chi Minh': 'tp-hcm',
    'Long An': 'long-an',
    'Tiền Giang': 'tien-giang',
    'Bến Tre': 'ben-tre',
    'Trà Vinh': 'tra-vinh',
    'Vĩnh Long': 'vinh-long',
    'Đồng Tháp': 'dong-thap',
    'An Giang': 'an-giang',
    'Kiên Giang': 'kien-giang',
    'Cần Thơ': 'can-tho',
    'Hậu Giang': 'hau-giang',
    'Sóc Trăng': 'soc-trang',
    'Bạc Liêu': 'bac-lieu',
    'Cà Mau': 'ca-mau',
}

OLD_TO_NEW = {
    old_name: new_slug
    for new_slug, old_names in PROVINCE_MERGE.items()
    for old_name in old_names
}

W = 600
LON0, LON1 = 102.1, 115.4
LAT0, LAT1 = 8.2, 23.45
COS_K = math.cos(math.radians(15.8))
SX = W / ((LON1 - LON0) * COS_K)


def project(coord):
    return ((coord[0] - LON0) * COS_K * SX, (LAT1 - coord[1]) * SX)


def douglas_peucker(pts, eps):
    if len(pts) < 3:
        return pts
    (x1, y1), (x2, y2) = pts[0], pts[-1]
    dx, dy = x2 - x1, y2 - y1
    length = math.hypot(dx, dy)
    if length == 0:
        half = len(pts) // 2
        return douglas_peucker(pts[: half + 1], eps)[:-1] + douglas_peucker(pts[half:], eps)
    idx, max_dist = 0, 0.0
    for j in range(1, len(pts) - 1):
        dist = abs(dy * pts[j][0] - dx * pts[j][1] + x2 * y1 - y2 * x1) / length
        if dist > max_dist:
            idx, max_dist = j, dist
    if max_dist > eps:
        return douglas_peucker(pts[: idx + 1], eps)[:-1] + douglas_peucker(pts[idx:], eps)
    return [pts[0], pts[-1]]


def parse_args(argv):
    level = 'new'
    pos = []
    i = 0
    while i < len(argv):
        arg = argv[i]
        if arg == '--level':
            if i + 1 >= len(argv):
                print('Error: --level requires a value (new or old)', file=sys.stderr)
                sys.exit(1)
            level = argv[i + 1].strip()
            i += 2
        elif arg.startswith('--level='):
            level = arg.split('=', 1)[1].strip()
            i += 1
        else:
            pos.append(arg)
            i += 1

    if level not in ('new', 'old'):
        print('Error: --level must be "new" or "old", got: %r' % level, file=sys.stderr)
        sys.exit(1)
    if len(pos) < 2:
        print('Usage: build-vn-map.py <full.geojson> <output.svg> [snap=0.002] [eps=0.45] [--level new|old]', file=sys.stderr)
        sys.exit(1)

    src_path = pos[0]
    out_path = pos[1]
    snap = float(pos[2]) if len(pos) > 2 else 0.002
    eps = float(pos[3]) if len(pos) > 3 else 0.45
    return src_path, out_path, snap, eps, level


def main():
    src_path, out_path, snap, eps, level = parse_args(sys.argv[1:])

    with open(src_path, 'r', encoding='utf-8') as fh:
        data = json.load(fh)

    def snap_coord(c):
        return (round(c[0] / snap) * snap, round(c[1] / snap) * snap)

    name_to_slug = OLD_SLUG if level == 'old' else OLD_TO_NEW

    rings = []
    missing = set()
    for feature in data['features']:
        name = feature['properties']['shapeName'].strip()
        slug = name_to_slug.get(name)
        if not slug:
            missing.add(name)
            continue
        geom = feature['geometry']
        polys = geom['coordinates'] if geom['type'] == 'MultiPolygon' else [geom['coordinates']]
        for poly in polys:
            ring = []
            for c in poly[0]:
                sc = snap_coord(c)
                if not ring or ring[-1] != sc:
                    ring.append(sc)
            if len(ring) >= 4:
                rings.append((slug, ring))

    if missing:
        print('Error — unmapped shapeName(s) in GeoJSON: %s' % sorted(missing), file=sys.stderr)
        sys.exit(1)

    # Edge ownership:
    # - level=new: cancel internal seams shared exclusively within the same merged province
    # - level=old: keep every inter-province border, only deduplicating shared edges
    own = defaultdict(Counter)

    def edge_key(a, b):
        return (a, b) if a < b else (b, a)

    for slug, ring in rings:
        for i in range(len(ring) - 1):
            own[edge_key(ring[i], ring[i + 1])][slug] += 1

    segs = []
    for edge, counts in own.items():
        if level == 'new' and len(counts) == 1 and sum(counts.values()) >= 2:
            continue  # internal seam between old merged provinces -> drop
        segs.append(edge)

    # Chain remaining border/coast segments into continuous polylines
    adj = defaultdict(list)
    for a, b in segs:
        adj[a].append(b)
        adj[b].append(a)

    used = set()
    lines = []
    for a, b in segs:
        ek = edge_key(a, b)
        if ek in used:
            continue
        used.add(ek)
        line = [a, b]
        for end in (0, 1):
            while True:
                cur = line[-1] if end else line[0]
                nxt = [x for x in adj[cur] if edge_key(cur, x) not in used]
                if len(adj[cur]) != 2 or not nxt:
                    break
                used.add(edge_key(cur, nxt[0]))
                if end:
                    line.append(nxt[0])
                else:
                    line.insert(0, nxt[0])
        lines.append(line)

    # Build province fills + separate tiny-island paths (< 2px bbox) so tiny islets get stroke emphasis
    fills = defaultdict(list)
    tiny_isles = defaultdict(list)
    max_y = 0.0

    for slug, ring in rings:
        pts = [project(c) for c in ring]
        xs = [q[0] for q in pts]
        ys = [q[1] for q in pts]
        if max(ys) > max_y:
            max_y = max(ys)

        is_tiny = (max(xs) - min(xs)) < 2.0 and (max(ys) - min(ys)) < 2.0
        simp = douglas_peucker(pts, eps)
        if len(simp) < 4:
            simp = pts
        d_str = 'M' + 'L'.join('%.1f %.1f' % q for q in simp) + 'Z'
        fills[slug].append(d_str)
        if is_tiny:
            tiny_isles[slug].append(d_str)

    border_paths = []
    for line in lines:
        simp = douglas_peucker([project(c) for c in line], eps)
        border_paths.append('M' + 'L'.join('%.1f %.1f' % q for q in simp))

    # Trim excess whitespace below southernmost island/mainland point
    h_trimmed = round(min((LAT1 - LAT0) * SX, max_y + 16.0))

    if level == 'old':
        header = '<!-- Source: geoBoundaries gbOpen VNM ADM1 full geometry (Public Domain) — https://www.geoboundaries.org/api/current/gbOpen/VNM/ADM1/ (63 provinces/municipalities prior to 01/07/2025) -->'
    else:
        header = '<!-- Source: geoBoundaries gbOpen VNM ADM1 full geometry (Public Domain) — https://www.geoboundaries.org/api/current/gbOpen/VNM/ADM1/ (merged to 34 provinces per Resolution 202/2025/QH15) -->'

    out = [
        header,
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d">' % (W, h_trimmed),
        '<g class="fills">',
    ]
    for slug in sorted(fills.keys()):
        out.append('<path id="p-%s" data-province="%s" d="%s"/>' % (slug, slug, ''.join(fills[slug])))
    out.append('</g>')

    if tiny_isles:
        out.append('<g class="tiny-isles">')
        for slug in sorted(tiny_isles.keys()):
            out.append('<path class="tiny-isle" data-province="%s" d="%s"/>' % (slug, ''.join(tiny_isles[slug])))
        out.append('</g>')

    out.append('<path class="borders" d="%s"/>' % ''.join(border_paths))
    out.append('</svg>')

    with open(out_path, 'w', encoding='utf-8') as fh:
        fh.write('\n'.join(out) + '\n')

    print('Generated %d provinces (%s), %d border polylines, %d tiny-isle groups, viewBox 0 0 %d %d (max_y=%.1f) -> %s' % (
        len(fills), level, len(lines), len(tiny_isles), W, h_trimmed, max_y, out_path
    ))


if __name__ == '__main__':
    main()
