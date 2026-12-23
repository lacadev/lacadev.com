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
    ]);
