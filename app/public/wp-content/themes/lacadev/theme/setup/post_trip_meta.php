<?php
/**
 * Trip Metadata Fields for Blog Posts ("Thông tin chuyến đi").
 *
 * Step 0 (`wp post-type list`) confirmed CPT `blog` is not registered on this site
 * (neither static nor Dynamic CPT), so blog content uses core `post` + `category`.
 * Loaded via `app_bootstrap_carbon_fields_register_fields()` in `app/helpers/carbon_fields.php`.
 *
 * @package WPEmergeTheme
 */

use Carbon_Fields\Container\Container;
use Carbon_Fields\Field;

if (!defined('ABSPATH')) {
    exit;
}

Container::make('post_meta', __('Thông tin chuyến đi', 'laca'))
    ->where('post_type', '=', 'post')
    ->add_fields([
        Field::make('html', 'trip_meta_hint', '')
            ->set_html(
                '<p style="margin:0;font-size:13px;color:#4a4a4a">'
                . esc_html__('Chỉ cần điền cho bài thuộc chuyên mục Hành trình. Để trống thì card và khối thông tin chuyến đi tự ẩn.', 'laca')
                . '</p>'
            ),
        Field::make('text', 'trip_location', __('Địa điểm', 'laca'))
            ->set_width(50)
            ->set_attribute('placeholder', __('Ví dụ: Hà Giang', 'laca')),
        Field::make('text', 'trip_route', __('Cung đường', 'laca'))
            ->set_width(50)
            ->set_attribute('placeholder', __('Ví dụ: Hà Nội → Hà Giang → Đồng Văn → Mèo Vạc', 'laca')),
        Field::make('text', 'trip_days', __('Thời gian', 'laca'))
            ->set_width(33)
            ->set_attribute('placeholder', __('Ví dụ: 4 ngày 3 đêm', 'laca')),
        Field::make('text', 'trip_distance_km', __('Quãng đường (km)', 'laca'))
            ->set_width(33)
            ->set_attribute('inputmode', 'numeric')
            ->set_attribute('placeholder', __('Ví dụ: 680', 'laca')),
        Field::make('text', 'trip_vehicle', __('Phương tiện', 'laca'))
            ->set_width(34)
            ->set_attribute('placeholder', __('Ví dụ: Xe máy', 'laca')),
        Field::make('text', 'trip_cost', __('Chi phí ước tính', 'laca'))
            ->set_width(50)
            ->set_attribute('placeholder', __('Ví dụ: 3.500.000đ / người', 'laca')),
        Field::make('text', 'trip_season', __('Mùa đi đẹp nhất', 'laca'))
            ->set_width(50)
            ->set_attribute('placeholder', __('Ví dụ: Tháng 10 – 11', 'laca')),
        Field::make('multiselect', 'trip_provinces', __('Tỉnh / thành đi qua (34 đơn vị từ 01/07/2025)', 'laca'))
            ->add_options(function_exists('laca_vn_province_options') ? laca_vn_province_options() : [])
            ->set_help_text(__('Dùng để đánh dấu trên Bản đồ hành trình.', 'laca')),
        Field::make('multiselect', 'trip_provinces_old', __('Tỉnh / thành đi qua (63 đơn vị trước 01/07/2025)', 'laca'))
            ->add_options(function_exists('laca_vn_province_old_options') ? laca_vn_province_old_options() : [])
            ->set_help_text(__('Dùng cho tab bản đồ 63 tỉnh. Chọn ở đây thì ô 34 tỉnh phía trên tự được bổ sung khi lưu.', 'laca')),
        Field::make('select', 'trip_difficulty', __('Độ khó', 'laca'))
            ->set_width(33)
            ->add_options([
                ''       => __('— Chưa chọn —', 'laca'),
                'easy'   => __('Dễ', 'laca'),
                'medium' => __('Vừa', 'laca'),
                'hard'   => __('Khó', 'laca'),
            ]),
        Field::make('text', 'trip_map_url', __('Link Google Maps', 'laca'))
            ->set_width(33)
            ->set_attribute('type', 'url')
            ->set_attribute('placeholder', 'https://maps.google.com/...'),
        Field::make('file', 'trip_gpx', __('File tuyến đường (.gpx)', 'laca'))
            ->set_width(34)
            ->set_value_type('url'),
    ]);
