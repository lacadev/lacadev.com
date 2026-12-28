<?php
/**
 * Vietnam 34 Provinces (effective 01/07/2025) & 63 Provinces (prior to 01/07/2025) Helpers
 * + Journey Map Cache, Sync & GPX Mime (HUB-IDEAS-38 C1/C2, HUB-MAP-39).
 *
 * Source (34 new): Nghị quyết 202/2025/QH15 của Quốc hội về sắp xếp đơn vị hành chính cấp tỉnh
 * (34 đơn vị: 6 thành phố trực thuộc Trung ương + 28 tỉnh, có hiệu lực từ 01/07/2025).
 * Source (63 old): 63 tỉnh, thành phố trực thuộc Trung ương trước 01/07/2025.
 *
 * SYNC WARNING: laca_vn_provinces() and laca_vn_provinces_old() MUST stay strictly synchronized
 * with PROVINCE_MERGE and OLD_SLUG in resources/build/map/build-vn-map.py.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('laca_vn_provinces')) {
    /**
     * Return all 34 Vietnam provinces/municipalities (effective 01/07/2025)
     * with label offsets (dx, dy, anchor) and callout settings (callout_side, callout_dy).
     *
     * @return array<int, array{slug: string, name: string, lat: float, lng: float, dx: int, dy: int, anchor: string, callout_side: string, callout_dy: int}>
     */
    function laca_vn_provinces(): array
    {
        return [
            ['slug' => 'ha-noi',       'name' => 'Hà Nội',          'lat' => 21.028, 'lng' => 105.854, 'dx' => -4,  'dy' => 4,   'anchor' => 'end',    'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'tp-hcm',       'name' => 'TP. Hồ Chí Minh', 'lat' => 10.776, 'lng' => 106.701, 'dx' => 26,  'dy' => 8,   'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'hai-phong',    'name' => 'Hải Phòng',       'lat' => 20.844, 'lng' => 106.688, 'dx' => 24,  'dy' => 6,   'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'da-nang',      'name' => 'Đà Nẵng',         'lat' => 16.054, 'lng' => 108.202, 'dx' => -8,  'dy' => 20,  'anchor' => 'middle', 'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'can-tho',      'name' => 'Cần Thơ',         'lat' => 10.045, 'lng' => 105.747, 'dx' => 36,  'dy' => 24,  'anchor' => 'start',  'callout_side' => 'left',  'callout_dy' => 0],
            ['slug' => 'hue',          'name' => 'Huế',             'lat' => 16.463, 'lng' => 107.590, 'dx' => -8,  'dy' => 4,   'anchor' => 'end',    'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'cao-bang',     'name' => 'Cao Bằng',        'lat' => 22.666, 'lng' => 106.252, 'dx' => 4,   'dy' => -6,  'anchor' => 'middle', 'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'dien-bien',    'name' => 'Điện Biên',       'lat' => 21.386, 'lng' => 103.023, 'dx' => -4,  'dy' => 4,   'anchor' => 'middle', 'callout_side' => 'left',  'callout_dy' => 0],
            ['slug' => 'ha-tinh',      'name' => 'Hà Tĩnh',         'lat' => 18.342, 'lng' => 105.905, 'dx' => 0,   'dy' => 2,   'anchor' => 'middle', 'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'lai-chau',     'name' => 'Lai Châu',        'lat' => 22.386, 'lng' => 103.470, 'dx' => -6,  'dy' => -2,  'anchor' => 'middle', 'callout_side' => 'left',  'callout_dy' => 0],
            ['slug' => 'lang-son',     'name' => 'Lạng Sơn',        'lat' => 21.853, 'lng' => 106.761, 'dx' => 16,  'dy' => -4,  'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'nghe-an',      'name' => 'Nghệ An',         'lat' => 19.234, 'lng' => 104.920, 'dx' => 2,   'dy' => 2,   'anchor' => 'middle', 'callout_side' => 'left',  'callout_dy' => 0],
            ['slug' => 'quang-ninh',   'name' => 'Quảng Ninh',      'lat' => 21.006, 'lng' => 107.292, 'dx' => 24,  'dy' => -6,  'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'son-la',       'name' => 'Sơn La',          'lat' => 21.325, 'lng' => 103.918, 'dx' => 4,   'dy' => 6,   'anchor' => 'middle', 'callout_side' => 'left',  'callout_dy' => 0],
            ['slug' => 'thanh-hoa',    'name' => 'Thanh Hóa',       'lat' => 19.806, 'lng' => 105.785, 'dx' => -16, 'dy' => 4,   'anchor' => 'end',    'callout_side' => 'left',  'callout_dy' => 0],
            ['slug' => 'tuyen-quang',  'name' => 'Tuyên Quang',     'lat' => 22.350, 'lng' => 105.050, 'dx' => -2,  'dy' => 2,   'anchor' => 'middle', 'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'lao-cai',      'name' => 'Lào Cai',         'lat' => 22.050, 'lng' => 104.150, 'dx' => -4,  'dy' => 10,  'anchor' => 'middle', 'callout_side' => 'left',  'callout_dy' => 0],
            ['slug' => 'thai-nguyen',  'name' => 'Thái Nguyên',     'lat' => 21.750, 'lng' => 105.840, 'dx' => 2,   'dy' => -6,  'anchor' => 'middle', 'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'phu-tho',      'name' => 'Phú Thọ',         'lat' => 21.150, 'lng' => 105.250, 'dx' => -12, 'dy' => 24,  'anchor' => 'end',    'callout_side' => 'left',  'callout_dy' => 0],
            ['slug' => 'bac-ninh',     'name' => 'Bắc Ninh',        'lat' => 21.270, 'lng' => 106.200, 'dx' => 12,  'dy' => -12, 'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'hung-yen',     'name' => 'Hưng Yên',        'lat' => 20.646, 'lng' => 106.210, 'dx' => 30,  'dy' => 14,  'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'ninh-binh',    'name' => 'Ninh Bình',       'lat' => 20.300, 'lng' => 106.050, 'dx' => 26,  'dy' => 16,  'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'quang-tri',    'name' => 'Quảng Trị',       'lat' => 17.150, 'lng' => 106.850, 'dx' => -6,  'dy' => 2,   'anchor' => 'end',    'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'quang-ngai',   'name' => 'Quảng Ngãi',      'lat' => 14.950, 'lng' => 108.450, 'dx' => -8,  'dy' => 12,  'anchor' => 'middle', 'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'gia-lai',      'name' => 'Gia Lai',         'lat' => 13.980, 'lng' => 108.450, 'dx' => -4,  'dy' => 4,   'anchor' => 'middle', 'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'khanh-hoa',    'name' => 'Khánh Hòa',       'lat' => 12.100, 'lng' => 109.050, 'dx' => 20,  'dy' => 4,   'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'lam-dong',     'name' => 'Lâm Đồng',        'lat' => 11.750, 'lng' => 108.150, 'dx' => -4,  'dy' => 6,   'anchor' => 'middle', 'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'dak-lak',      'name' => 'Đắk Lắk',         'lat' => 12.900, 'lng' => 108.550, 'dx' => -4,  'dy' => 2,   'anchor' => 'middle', 'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'dong-nai',     'name' => 'Đồng Nai',        'lat' => 11.350, 'lng' => 107.050, 'dx' => -10, 'dy' => -6,  'anchor' => 'end',    'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'tay-ninh',     'name' => 'Tây Ninh',        'lat' => 11.050, 'lng' => 106.150, 'dx' => -12, 'dy' => 0,   'anchor' => 'end',    'callout_side' => 'left',  'callout_dy' => 0],
            ['slug' => 'dong-thap',    'name' => 'Đồng Tháp',       'lat' => 10.450, 'lng' => 105.950, 'dx' => -14, 'dy' => -4,  'anchor' => 'end',    'callout_side' => 'left',  'callout_dy' => 0],
            ['slug' => 'vinh-long',    'name' => 'Vĩnh Long',       'lat' => 10.120, 'lng' => 106.150, 'dx' => 32,  'dy' => 6,   'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0],
            ['slug' => 'an-giang',     'name' => 'An Giang',        'lat' => 10.220, 'lng' => 105.050, 'dx' => -14, 'dy' => 6,   'anchor' => 'end',    'callout_side' => 'left',  'callout_dy' => 0],
            ['slug' => 'ca-mau',       'name' => 'Cà Mau',          'lat' => 9.180,  'lng' => 105.150, 'dx' => 20,  'dy' => 12,  'anchor' => 'start',  'callout_side' => 'left',  'callout_dy' => 0],
        ];
    }
}

if (!function_exists('laca_vn_provinces_old')) {
    /**
     * Return all 63 Vietnam provinces/municipalities (prior to 01/07/2025)
     * with mapping to new 34-province slug (`new`), label mode (`inside` | `outside`),
     * and non-overlapping label offsets + non-crossing leader columns.
     *
     * SYNC WARNING: Must match OLD_SLUG and PROVINCE_MERGE in resources/build/map/build-vn-map.py.
     *
     * @return array<int, array{slug: string, name: string, new: string, lat: float, lng: float, dx: int, dy: int, anchor: string, callout_side: string, callout_dy: int, label: string}>
     */
    function laca_vn_provinces_old(): array
    {
        return [
            // Miền núi & Trung du Bắc Bộ
            ['slug' => 'ha-giang',        'name' => 'Hà Giang',        'new' => 'tuyen-quang', 'lat' => 22.765, 'lng' => 104.980, 'dx' => -10, 'dy' => -14, 'anchor' => 'middle', 'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'cao-bang',        'name' => 'Cao Bằng',        'new' => 'cao-bang',    'lat' => 22.735, 'lng' => 106.091, 'dx' => 22,  'dy' => -2,  'anchor' => 'middle', 'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'bac-kan',         'name' => 'Bắc Kạn',         'new' => 'thai-nguyen', 'lat' => 22.256, 'lng' => 105.838, 'dx' => 4,   'dy' => -2,  'anchor' => 'middle', 'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'tuyen-quang',     'name' => 'Tuyên Quang',     'new' => 'tuyen-quang', 'lat' => 22.119, 'lng' => 105.281, 'dx' => -2,  'dy' => 4,   'anchor' => 'end',    'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'lao-cai',         'name' => 'Lào Cai',         'new' => 'lao-cai',     'lat' => 22.356, 'lng' => 104.123, 'dx' => -4,  'dy' => -4,  'anchor' => 'middle', 'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'yen-bai',         'name' => 'Yên Bái',         'new' => 'lao-cai',     'lat' => 21.762, 'lng' => 104.595, 'dx' => -6,  'dy' => 4,   'anchor' => 'middle', 'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'thai-nguyen',     'name' => 'Thái Nguyên',     'new' => 'thai-nguyen', 'lat' => 21.701, 'lng' => 105.864, 'dx' => 2,   'dy' => 2,   'anchor' => 'middle', 'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'lang-son',        'name' => 'Lạng Sơn',        'new' => 'lang-son',    'lat' => 21.845, 'lng' => 106.649, 'dx' => 24,  'dy' => -2,  'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'quang-ninh',      'name' => 'Quảng Ninh',      'new' => 'quang-ninh',  'lat' => 21.289, 'lng' => 107.306, 'dx' => 26,  'dy' => -4,  'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'bac-giang',       'name' => 'Bắc Giang',       'new' => 'bac-ninh',    'lat' => 21.385, 'lng' => 106.555, 'dx' => 0,   'dy' => 2,   'anchor' => 'middle', 'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'phu-tho',         'name' => 'Phú Thọ',         'new' => 'phu-tho',     'lat' => 21.310, 'lng' => 105.167, 'dx' => -2,  'dy' => -2,  'anchor' => 'middle', 'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'dien-bien',       'name' => 'Điện Biên',       'new' => 'dien-bien',   'lat' => 21.705, 'lng' => 103.030, 'dx' => -6,  'dy' => 14,  'anchor' => 'middle', 'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'lai-chau',        'name' => 'Lai Châu',        'new' => 'lai-chau',    'lat' => 22.310, 'lng' => 103.194, 'dx' => -6,  'dy' => -2,  'anchor' => 'middle', 'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'son-la',          'name' => 'Sơn La',          'new' => 'son-la',      'lat' => 21.184, 'lng' => 104.096, 'dx' => -10, 'dy' => 12,  'anchor' => 'middle', 'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'hoa-binh',        'name' => 'Hòa Bình',        'new' => 'phu-tho',     'lat' => 20.672, 'lng' => 105.382, 'dx' => -14, 'dy' => 4,   'anchor' => 'end',    'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'inside'],

            // Đồng bằng Bắc Bộ (xếp cột ngoài vịnh Bắc Bộ x=286, đường nối không cắt nhau)
            ['slug' => 'vinh-phuc',       'name' => 'Vĩnh Phúc',       'new' => 'phu-tho',     'lat' => 21.360, 'lng' => 105.631, 'dx' => 127, 'dy' => 20,  'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'outside'],
            ['slug' => 'bac-ninh',        'name' => 'Bắc Ninh',        'new' => 'bac-ninh',    'lat' => 21.135, 'lng' => 106.171, 'dx' => 102, 'dy' => 25,  'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'outside'],
            ['slug' => 'hai-duong',       'name' => 'Hải Dương',       'new' => 'hai-phong',   'lat' => 20.963, 'lng' => 106.451, 'dx' => 90,  'dy' => 32,  'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'outside'],
            ['slug' => 'hai-phong',       'name' => 'Hải Phòng',       'new' => 'hai-phong',   'lat' => 20.836, 'lng' => 106.715, 'dx' => 78,  'dy' => 42,  'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'outside'],
            ['slug' => 'hung-yen',        'name' => 'Hưng Yên',        'new' => 'hung-yen',    'lat' => 20.827, 'lng' => 106.117, 'dx' => 105, 'dy' => 57,  'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'outside'],
            ['slug' => 'ha-noi',          'name' => 'Hà Nội',          'new' => 'ha-noi',      'lat' => 20.987, 'lng' => 105.766, 'dx' => 121, 'dy' => 80,  'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'outside'],
            ['slug' => 'thai-binh',       'name' => 'Thái Bình',       'new' => 'hung-yen',    'lat' => 20.519, 'lng' => 106.425, 'dx' => 91,  'dy' => 74,  'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'outside'],
            ['slug' => 'ha-nam',          'name' => 'Hà Nam',          'new' => 'ninh-binh',   'lat' => 20.534, 'lng' => 106.012, 'dx' => 110, 'dy' => 90,  'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'outside'],
            ['slug' => 'nam-dinh',        'name' => 'Nam Định',        'new' => 'ninh-binh',   'lat' => 20.264, 'lng' => 106.248, 'dx' => 99,  'dy' => 93,  'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'outside'],
            ['slug' => 'ninh-binh',       'name' => 'Ninh Bình',       'new' => 'ninh-binh',   'lat' => 20.209, 'lng' => 105.905, 'dx' => 114, 'dy' => 106, 'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'outside'],

            // Bắc Trung Bộ & Duyên hải miền Trung
            ['slug' => 'thanh-hoa',       'name' => 'Thanh Hóa',       'new' => 'thanh-hoa',   'lat' => 20.038, 'lng' => 105.330, 'dx' => -8,  'dy' => 4,   'anchor' => 'middle', 'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'nghe-an',         'name' => 'Nghệ An',         'new' => 'nghe-an',     'lat' => 19.245, 'lng' => 104.952, 'dx' => 0,   'dy' => 4,   'anchor' => 'middle', 'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'ha-tinh',         'name' => 'Hà Tĩnh',         'new' => 'ha-tinh',     'lat' => 18.288, 'lng' => 105.745, 'dx' => -4,  'dy' => 2,   'anchor' => 'middle', 'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'quang-binh',      'name' => 'Quảng Bình',      'new' => 'quang-tri',   'lat' => 17.532, 'lng' => 106.304, 'dx' => -4,  'dy' => 2,   'anchor' => 'end',    'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'quang-tri',       'name' => 'Quảng Trị',       'new' => 'quang-tri',   'lat' => 16.738, 'lng' => 106.938, 'dx' => -12, 'dy' => 2,   'anchor' => 'end',    'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'thua-thien-hue',  'name' => 'Thừa Thiên Huế',  'new' => 'hue',         'lat' => 16.325, 'lng' => 107.532, 'dx' => -14, 'dy' => 2,   'anchor' => 'end',    'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'da-nang',         'name' => 'Đà Nẵng',         'new' => 'da-nang',     'lat' => 16.070, 'lng' => 108.074, 'dx' => 34,  'dy' => 0,   'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'outside'],
            ['slug' => 'quang-nam',       'name' => 'Quảng Nam',       'new' => 'da-nang',     'lat' => 15.589, 'lng' => 107.977, 'dx' => -6,  'dy' => 4,   'anchor' => 'middle', 'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'quang-ngai',      'name' => 'Quảng Ngãi',      'new' => 'quang-ngai',  'lat' => 15.011, 'lng' => 108.691, 'dx' => 22,  'dy' => 2,   'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'binh-dinh',       'name' => 'Bình Định',       'new' => 'gia-lai',     'lat' => 14.132, 'lng' => 108.976, 'dx' => 18,  'dy' => 2,   'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'phu-yen',         'name' => 'Phú Yên',         'new' => 'dak-lak',     'lat' => 13.175, 'lng' => 109.066, 'dx' => 20,  'dy' => 2,   'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'khanh-hoa',       'name' => 'Khánh Hòa',       'new' => 'khanh-hoa',   'lat' => 12.339, 'lng' => 109.049, 'dx' => 22,  'dy' => 2,   'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'ninh-thuan',      'name' => 'Ninh Thuận',      'new' => 'khanh-hoa',   'lat' => 11.692, 'lng' => 108.871, 'dx' => 14,  'dy' => -6,  'anchor' => 'middle', 'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'binh-thuan',      'name' => 'Bình Thuận',      'new' => 'lam-dong',    'lat' => 11.106, 'lng' => 108.034, 'dx' => 8,   'dy' => 4,   'anchor' => 'middle', 'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'inside'],

            // Tây Nguyên
            ['slug' => 'kon-tum',         'name' => 'Kon Tum',         'new' => 'quang-ngai',  'lat' => 14.671, 'lng' => 107.908, 'dx' => -14, 'dy' => 4,   'anchor' => 'end',    'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'gia-lai',         'name' => 'Gia Lai',         'new' => 'gia-lai',     'lat' => 13.818, 'lng' => 108.258, 'dx' => -6,  'dy' => 4,   'anchor' => 'middle', 'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'dak-lak',         'name' => 'Đắk Lắk',         'new' => 'dak-lak',     'lat' => 12.838, 'lng' => 108.215, 'dx' => -6,  'dy' => 2,   'anchor' => 'middle', 'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'dak-nong',        'name' => 'Đắk Nông',        'new' => 'lam-dong',    'lat' => 12.243, 'lng' => 107.711, 'dx' => -14, 'dy' => 2,   'anchor' => 'end',    'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'lam-dong',        'name' => 'Lâm Đồng',        'new' => 'lam-dong',    'lat' => 11.748, 'lng' => 108.096, 'dx' => -14, 'dy' => 4,   'anchor' => 'middle', 'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'inside'],

            // Đông Nam Bộ & Đồng bằng sông Cửu Long (tỉnh rộng đặt trong, tỉnh nhỏ xếp cột biển Đông Nam x=344)
            ['slug' => 'binh-phuoc',      'name' => 'Bình Phước',      'new' => 'dong-nai',    'lat' => 11.748, 'lng' => 106.908, 'dx' => -10, 'dy' => -2,  'anchor' => 'end',    'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'tay-ninh',        'name' => 'Tây Ninh',        'new' => 'tay-ninh',    'lat' => 11.394, 'lng' => 106.173, 'dx' => -16, 'dy' => 2,   'anchor' => 'end',    'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'dong-nai',        'name' => 'Đồng Nai',        'new' => 'dong-nai',    'lat' => 11.046, 'lng' => 107.182, 'dx' => -6,  'dy' => -4,  'anchor' => 'end',    'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'dong-thap',       'name' => 'Đồng Tháp',       'new' => 'dong-thap',   'lat' => 10.583, 'lng' => 105.606, 'dx' => -18, 'dy' => -12, 'anchor' => 'end',    'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'an-giang',        'name' => 'An Giang',        'new' => 'an-giang',    'lat' => 10.530, 'lng' => 105.185, 'dx' => -22, 'dy' => 4,   'anchor' => 'end',    'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'kien-giang',      'name' => 'Kiên Giang',      'new' => 'an-giang',    'lat' => 9.995,  'lng' => 105.048, 'dx' => -26, 'dy' => 10,  'anchor' => 'end',    'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'inside'],
            ['slug' => 'ca-mau',          'name' => 'Cà Mau',          'new' => 'ca-mau',      'lat' => 9.071,  'lng' => 105.043, 'dx' => -12, 'dy' => 18,  'anchor' => 'end',    'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'inside'],

            // Cột nhãn ngoài phía Đông Nam (12 tỉnh nhỏ ở x=358, đường nối không cắt nhau)
            ['slug' => 'binh-duong',      'name' => 'Bình Dương',      'new' => 'tp-hcm',      'lat' => 11.191, 'lng' => 106.664, 'dx' => 152, 'dy' => -27, 'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'outside'],
            ['slug' => 'long-an',         'name' => 'Long An',         'new' => 'tay-ninh',    'lat' => 10.716, 'lng' => 106.165, 'dx' => 175, 'dy' => -34, 'anchor' => 'start',  'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'outside'],
            ['slug' => 'tp-hcm',          'name' => 'TP. Hồ Chí Minh', 'new' => 'tp-hcm',      'lat' => 10.733, 'lng' => 106.688, 'dx' => 151, 'dy' => -19, 'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'outside'],
            ['slug' => 'ba-ria-vung-tau', 'name' => 'Bà Rịa–Vũng Tàu', 'new' => 'tp-hcm',      'lat' => 10.563, 'lng' => 107.265, 'dx' => 125, 'dy' => -13, 'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'outside'],
            ['slug' => 'tien-giang',      'name' => 'Tiền Giang',      'new' => 'dong-thap',   'lat' => 10.393, 'lng' => 106.276, 'dx' => 170, 'dy' => -6,  'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'outside'],
            ['slug' => 'ben-tre',         'name' => 'Bến Tre',         'new' => 'vinh-long',   'lat' => 10.120, 'lng' => 106.471, 'dx' => 161, 'dy' => -4,  'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'outside'],
            ['slug' => 'vinh-long',       'name' => 'Vĩnh Long',       'new' => 'vinh-long',   'lat' => 10.119, 'lng' => 105.974, 'dx' => 183, 'dy' => 10,  'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'outside'],
            ['slug' => 'can-tho',         'name' => 'Cần Thơ',         'new' => 'can-tho',     'lat' => 10.106, 'lng' => 105.553, 'dx' => 202, 'dy' => 24,  'anchor' => 'start',  'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'outside'],
            ['slug' => 'tra-vinh',        'name' => 'Trà Vinh',        'new' => 'vinh-long',   'lat' => 9.814,  'lng' => 106.306, 'dx' => 168, 'dy' => 25,  'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'outside'],
            ['slug' => 'hau-giang',       'name' => 'Hậu Giang',       'new' => 'can-tho',     'lat' => 9.772,  'lng' => 105.621, 'dx' => 199, 'dy' => 37,  'anchor' => 'start',  'callout_side' => 'left',  'callout_dy' => 0, 'label' => 'outside'],
            ['slug' => 'soc-trang',       'name' => 'Sóc Trăng',       'new' => 'can-tho',     'lat' => 9.564,  'lng' => 105.933, 'dx' => 185, 'dy' => 42,  'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'outside'],
            ['slug' => 'bac-lieu',        'name' => 'Bạc Liêu',        'new' => 'ca-mau',      'lat' => 9.340,  'lng' => 105.492, 'dx' => 205, 'dy' => 46,  'anchor' => 'start',  'callout_side' => 'right', 'callout_dy' => 0, 'label' => 'outside'],
        ];
    }
}

if (!function_exists('laca_vn_old_to_new')) {
    /**
     * Map old 63-province slug => new 34-province slug (Resolution 202/2025/QH15).
     *
     * @return array<string, string>
     */
    function laca_vn_old_to_new(): array
    {
        $map = [];
        foreach (laca_vn_provinces_old() as $p) {
            $map[$p['slug']] = $p['new'];
        }
        return $map;
    }
}

if (!function_exists('laca_journey_map_svg_raw')) {
    /**
     * Load static Vietnam SVG (`new` = 34 provinces, `old` = 63 provinces) cached by level + filemtime.
     */
    function laca_journey_map_svg_raw(string $level = 'new'): string
    {
        $is_old   = ($level === 'old');
        $rel_path = $is_old
            ? '/resources/images/map/vietnam-provinces-63.svg'
            : '/resources/images/map/vietnam-provinces.svg';
        $svg_path = function_exists('lacaThemeRootDir')
            ? lacaThemeRootDir() . $rel_path
            : dirname(get_template_directory()) . $rel_path;

        if (!file_exists($svg_path)) {
            return '';
        }

        $mtime     = (int) filemtime($svg_path);
        $cache_key = ($is_old ? 'laca_vn_map_svg_old_' : 'laca_vn_map_svg_') . $mtime;

        $cached = wp_cache_get($cache_key, 'laca');
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $transient = get_transient($cache_key);
        if (is_string($transient) && $transient !== '') {
            wp_cache_set($cache_key, $transient, 'laca', HOUR_IN_SECONDS);
            return $transient;
        }

        $raw = (string) file_get_contents($svg_path);
        if ($raw !== '') {
            set_transient($cache_key, $raw, DAY_IN_SECONDS);
            wp_cache_set($cache_key, $raw, 'laca', HOUR_IN_SECONDS);
        }

        return $raw;
    }
}

if (!function_exists('laca_vn_province_options')) {
    /**
     * Key => Label map for 34-province Carbon Fields multiselect.
     *
     * @return array<string, string>
     */
    function laca_vn_province_options(): array
    {
        $out = [];
        foreach (laca_vn_provinces() as $p) {
            $out[$p['slug']] = $p['name'];
        }
        return $out;
    }
}

if (!function_exists('laca_vn_province_old_options')) {
    /**
     * Key => Label map for 63-province Carbon Fields multiselect, sorted alphabetically by name.
     *
     * @return array<string, string>
     */
    function laca_vn_province_old_options(): array
    {
        $out = [];
        foreach (laca_vn_provinces_old() as $p) {
            $out[$p['slug']] = $p['name'];
        }
        uasort($out, static function (string $a, string $b): int {
            $na = strtolower(remove_accents($a));
            $nb = strtolower(remove_accents($b));
            return strcmp($na, $nb);
        });
        return $out;
    }
}

if (!function_exists('laca_journey_map_flush_cache')) {
    function laca_journey_map_flush_cache(): void
    {
        foreach (['v1', 'v2', 'v3'] as $ver) {
            delete_transient("laca_journey_map_{$ver}_vi");
            delete_transient("laca_journey_map_{$ver}_en");
            delete_transient("laca_journey_map_{$ver}_all");
        }
    }
}

add_action('save_post_post', 'laca_journey_map_flush_cache', 30);
add_action('deleted_post', 'laca_journey_map_flush_cache', 30);
add_action('trashed_post', 'laca_journey_map_flush_cache', 30);
add_action('untrashed_post', 'laca_journey_map_flush_cache', 30);

if (!function_exists('laca_sync_trip_provinces_from_old')) {
    /**
     * When `trip_provinces_old` is saved on a post, union its mapped 34-province slugs into `trip_provinces`.
     * Never removes any value previously chosen in `trip_provinces`.
     */
    function laca_sync_trip_provinces_from_old(int $post_id): void
    {
        static $syncing = false;
        if ($syncing || $post_id <= 0 || get_post_type($post_id) !== 'post') {
            return;
        }
        if (!function_exists('carbon_get_post_meta') || !function_exists('carbon_set_post_meta')) {
            return;
        }

        $old_vals = carbon_get_post_meta($post_id, 'trip_provinces_old');
        if (!is_array($old_vals) || empty($old_vals)) {
            laca_journey_map_flush_cache();
            return;
        }

        $old_to_new   = laca_vn_old_to_new();
        $valid_new    = array_flip(array_column(laca_vn_provinces(), 'slug'));
        $current_new  = carbon_get_post_meta($post_id, 'trip_provinces');
        $merged       = [];

        if (is_array($current_new)) {
            foreach ($current_new as $s) {
                $k = sanitize_key((string) $s);
                if ($k !== '' && isset($valid_new[$k])) {
                    $merged[$k] = $k;
                }
            }
        }

        foreach ($old_vals as $old_s) {
            $ok = sanitize_key((string) $old_s);
            if ($ok !== '' && isset($old_to_new[$ok])) {
                $nk = $old_to_new[$ok];
                if (isset($valid_new[$nk])) {
                    $merged[$nk] = $nk;
                }
            }
        }

        $merged_list = array_values($merged);
        $syncing     = true;
        carbon_set_post_meta($post_id, 'trip_provinces', $merged_list);
        $syncing = false;

        laca_journey_map_flush_cache();
    }
}

add_action('carbon_fields_post_meta_container_saved', 'laca_sync_trip_provinces_from_old', 20);

if (!function_exists('laca_normalize_province_match')) {
    /**
     * Normalize Vietnamese text (strip accents, lowercase, unify dashes/spaces) for province location matching.
     */
    function laca_normalize_province_match(string $text): string
    {
        $norm = strtolower(remove_accents($text));
        $norm = (string) preg_replace('/[\x{2013}\x{2014}\-]+/u', ' ', $norm);
        $norm = (string) preg_replace('/\s+/', ' ', $norm);
        return trim($norm);
    }
}

if (!function_exists('laca_journey_map_data')) {
    /**
     * Build aggregated journey map stats & province-to-posts map for both 34 new and 63 old provinces
     * (1 query + transient cache `laca_journey_map_v3_*`).
     *
     * @return array{
     *     total_provinces: int,
     *     visited_count: int,
     *     total_provinces_old: int,
     *     visited_count_old: int,
     *     total_km: int,
     *     total_trips: int,
     *     total_days: int,
     *     by_province: array<string, array<int, array<string, mixed>>>,
     *     by_province_old: array<string, array<int, array<string, mixed>>>,
     *     unresolved_old: array<int, array{id: int, title: string}>
     * }
     */
    function laca_journey_map_data(): array
    {
        $lang     = function_exists('pll_current_language') ? (string) pll_current_language() : 'all';
        $cacheKey = 'laca_journey_map_v3_' . ($lang !== '' ? sanitize_key($lang) : 'all');
        $cached   = get_transient($cacheKey);
        if (is_array($cached) && isset($cached['by_province_old'], $cached['total_provinces_old'])) {
            return $cached;
        }

        $new_list        = laca_vn_provinces();
        $old_list        = laca_vn_provinces_old();
        $valid_slugs     = array_flip(array_column($new_list, 'slug'));
        $valid_old_slugs = array_flip(array_column($old_list, 'slug'));

        // Precompute new_slug => list of component old provinces for fallback resolution
        $new_to_olds = [];
        foreach ($old_list as $op) {
            $norm_name = laca_normalize_province_match($op['name']);
            $aliases   = [$norm_name];
            if (str_starts_with($norm_name, 'tp. ')) {
                $aliases[] = trim(substr($norm_name, 4));
            }
            $new_to_olds[$op['new']][] = [
                'slug'    => $op['slug'],
                'aliases' => $aliases,
            ];
        }

        $journey_cat = function_exists('laca_ed_notebook_root')
            ? laca_ed_notebook_root('journey', 'category')
            : get_category_by_slug('hanh-trinh');

        $query_args = [
            'post_type'              => 'post',
            'post_status'            => 'publish',
            'posts_per_page'         => 200,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'ignore_sticky_posts'    => true,
            'update_post_meta_cache' => true,
            'update_post_term_cache' => false,
        ];
        if ($journey_cat instanceof \WP_Term) {
            $query_args['cat'] = (int) $journey_cat->term_id;
        } else {
            $query_args['meta_key'] = '_trip_provinces';
        }

        $q   = new \WP_Query($query_args);
        $ids = array_map('intval', (array) $q->posts);
        if (!empty($ids)) {
            update_meta_cache('post', $ids);
        }

        $collect = static function (array $post_ids) use ($valid_slugs, $valid_old_slugs, $new_to_olds): array {
            $by_province     = [];
            $by_province_old = [];
            $unresolved_old  = [];
            $total_km        = 0;
            $total_days      = 0;
            $total_trips     = 0;

            // Prime thumbnail attachment caches in 1 batch to avoid N+1 queries
            $thumb_ids = [];
            foreach ($post_ids as $pid) {
                $tid = (int) get_post_thumbnail_id($pid);
                if ($tid > 0) {
                    $thumb_ids[] = $tid;
                }
            }
            $thumb_ids = array_values(array_unique($thumb_ids));
            if (!empty($thumb_ids)) {
                _prime_post_caches($thumb_ids, false, true);
            }

            foreach ($post_ids as $pid) {
                // 1. New 34-province slugs
                $prov_slugs = [];
                if (function_exists('carbon_get_post_meta')) {
                    $cf_vals = carbon_get_post_meta($pid, 'trip_provinces');
                    if (is_array($cf_vals)) {
                        $prov_slugs = $cf_vals;
                    }
                }
                if (empty($prov_slugs)) {
                    $raw_meta = get_post_meta($pid, '_trip_provinces', true);
                    if (is_array($raw_meta)) {
                        $prov_slugs = $raw_meta;
                    } elseif (is_string($raw_meta) && $raw_meta !== '') {
                        $prov_slugs = array_map('trim', explode(',', $raw_meta));
                    }
                }

                $clean_slugs = [];
                foreach ($prov_slugs as $s) {
                    $k = sanitize_key((string) $s);
                    if ($k !== '' && isset($valid_slugs[$k])) {
                        $clean_slugs[] = $k;
                    }
                }
                $clean_slugs = array_values(array_unique($clean_slugs));

                // 2. Old 63-province slugs (explicit first, then fallback from trip_provinces + _trip_location)
                $old_raw = [];
                if (function_exists('carbon_get_post_meta')) {
                    $cf_old = carbon_get_post_meta($pid, 'trip_provinces_old');
                    if (is_array($cf_old)) {
                        $old_raw = $cf_old;
                    }
                }
                if (empty($old_raw)) {
                    $raw_old_meta = get_post_meta($pid, '_trip_provinces_old', true);
                    if (is_array($raw_old_meta)) {
                        $old_raw = $raw_old_meta;
                    } elseif (is_string($raw_old_meta) && $raw_old_meta !== '') {
                        $old_raw = array_map('trim', explode(',', $raw_old_meta));
                    }
                }

                $clean_old_slugs = [];
                foreach ($old_raw as $s) {
                    $k = sanitize_key((string) $s);
                    if ($k !== '' && isset($valid_old_slugs[$k])) {
                        $clean_old_slugs[] = $k;
                    }
                }
                $clean_old_slugs = array_values(array_unique($clean_old_slugs));

                $km_raw   = trim((string) get_post_meta($pid, '_trip_distance_km', true));
                $days_raw = trim((string) get_post_meta($pid, '_trip_days', true));
                $loc_raw  = trim((string) get_post_meta($pid, '_trip_location', true));

                $is_unresolved_old = false;
                if (empty($clean_old_slugs) && !empty($clean_slugs)) {
                    $loc_norm = laca_normalize_province_match($loc_raw);
                    foreach ($clean_slugs as $new_slug) {
                        $components = $new_to_olds[$new_slug] ?? [];
                        if (count($components) === 1) {
                            $clean_old_slugs[] = $components[0]['slug'];
                        } elseif (count($components) > 1) {
                            $matched_any = false;
                            if ($loc_norm !== '') {
                                foreach ($components as $comp) {
                                    foreach ($comp['aliases'] as $alias) {
                                        if ($alias !== '' && str_contains($loc_norm, $alias)) {
                                            $clean_old_slugs[] = $comp['slug'];
                                            $matched_any       = true;
                                            break;
                                        }
                                    }
                                }
                            }
                            if (!$matched_any) {
                                $is_unresolved_old = true;
                            }
                        }
                    }
                    $clean_old_slugs = array_values(array_unique($clean_old_slugs));
                }

                if (!empty($clean_slugs) || !empty($clean_old_slugs) || $km_raw !== '' || $days_raw !== '') {
                    $total_trips++;
                }
                if ($km_raw !== '' && preg_match('/(\d+(?:[.,]\d+)?)/', str_replace('.', '', $km_raw), $km_m)) {
                    $total_km += (int) round((float) str_replace(',', '.', $km_m[1]));
                }
                if ($days_raw !== '' && preg_match('/(\d+)/', $days_raw, $d_m)) {
                    $total_days += (int) $d_m[1];
                }

                $post_title = (string) get_the_title($pid);
                if ($is_unresolved_old) {
                    $unresolved_old[] = [
                        'id'    => $pid,
                        'title' => $post_title,
                    ];
                }

                if (!empty($clean_slugs) || !empty($clean_old_slugs)) {
                    $thumb_id     = (int) get_post_thumbnail_id($pid);
                    $thumb_url    = $thumb_id > 0 ? (string) wp_get_attachment_image_url($thumb_id, 'medium') : '';
                    $thumb_srcset = $thumb_id > 0 ? (string) wp_get_attachment_image_srcset($thumb_id, 'medium') : '';
                    $thumb_alt    = $thumb_id > 0 ? trim((string) get_post_meta($thumb_id, '_wp_attachment_image_alt', true)) : '';
                    $entry        = [
                        'id'           => $pid,
                        'title'        => $post_title,
                        'url'          => (string) get_permalink($pid),
                        'date'         => (string) get_the_date('d/m/Y', $pid),
                        'location'     => $loc_raw,
                        'thumb_url'    => $thumb_url,
                        'thumb_srcset' => $thumb_srcset,
                        'thumb_alt'    => $thumb_alt !== '' ? $thumb_alt : $post_title,
                    ];
                    foreach ($clean_slugs as $slug) {
                        $by_province[$slug][] = $entry;
                    }
                    foreach ($clean_old_slugs as $old_slug) {
                        $by_province_old[$old_slug][] = $entry;
                    }
                }
            }

            return [
                'by_province'     => $by_province,
                'by_province_old' => $by_province_old,
                'unresolved_old'  => $unresolved_old,
                'total_km'        => $total_km,
                'total_days'      => $total_days,
                'total_trips'     => $total_trips,
            ];
        };

        $agg = $collect($ids);

        // If current language (e.g. EN) has no mapped provinces yet, fall back across all languages
        if (empty($agg['by_province']) && $lang !== '' && $lang !== 'vi') {
            $fallback_args = $query_args;
            unset($fallback_args['cat']);
            $fallback_args['lang']     = '';
            $fallback_args['meta_key'] = '_trip_provinces';
            $fq                        = new \WP_Query($fallback_args);
            $fids                      = array_map('intval', (array) $fq->posts);
            if (!empty($fids)) {
                update_meta_cache('post', $fids);
                $agg = $collect($fids);
            }
        }

        $result = [
            'total_provinces'     => count($valid_slugs),
            'visited_count'       => count($agg['by_province']),
            'total_provinces_old' => count($valid_old_slugs),
            'visited_count_old'   => count($agg['by_province_old']),
            'total_km'            => $agg['total_km'],
            'total_trips'         => $agg['total_trips'],
            'total_days'          => $agg['total_days'],
            'by_province'         => $agg['by_province'],
            'by_province_old'     => $agg['by_province_old'],
            'unresolved_old'      => $agg['unresolved_old'],
        ];

        set_transient($cacheKey, $result, 12 * HOUR_IN_SECONDS);
        return $result;
    }
}

// C2: Allow .gpx uploads ONLY for users with `upload_files` capability.
add_filter('upload_mimes', static function (array $mimes): array {
    if (current_user_can('upload_files')) {
        $mimes['gpx'] = 'application/gpx+xml';
    }
    return $mimes;
}, 20);
