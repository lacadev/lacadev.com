<?php
/**
 * Category custom meta fields.
 *
 * @package WPEmergeTheme
 */

use Carbon_Fields\Container\Container;
use Carbon_Fields\Field;

if (!defined('ABSPATH')) {
    exit;
}

Container::make('term_meta', __('Cài đặt hiển thị chuyên mục', 'laca'))
    ->where('term_taxonomy', 'IN', array('category', 'blog_cat'))
    ->add_fields(array(
        Field::make('html', 'crb_archive_layout_info', '')
            ->set_html(
                '<div class="notice notice-info inline"><p><strong>'
                . esc_html__('Cài đặt hiển thị chuyên mục', 'laca')
                . '</strong> — '
                . esc_html__('Chọn kiểu bố cục cho trang danh sách bài viết của chuyên mục này. Bấm Cập nhật để lưu, thay đổi sẽ áp dụng ngay cho trang danh mục.', 'laca')
                . '</p></div>'
            ),
        Field::make('select', 'crb_archive_layout', __('Bố cục trang danh mục', 'laca'))
            ->set_options(array(
                'card'      => __('Dạng thẻ (Bản tin)', 'laca'),
                'staggered' => __('Dạng so le', 'laca'),
            ))
            ->set_default_value('card'),
        Field::make('select', 'crb_journey_layout', __('Bố cục Hành trình', 'laca'))
            ->set_options(array(
                'inherit'  => __('Theo danh mục cha', 'laca'),
                'notebook' => __('A — Sổ tay cung đường', 'laca'),
                'regions'  => __('B — Dọc đất nước', 'laca'),
                'poster'   => __('C — Poster ảnh', 'laca'),
            ))
            ->set_default_value('inherit')
            ->set_help_text(__('Chỉ áp dụng cho danh mục thuộc Hành trình.', 'laca')),
        Field::make('image', 'crb_journey_cover', __('Ảnh bìa vùng', 'laca'))
            ->set_help_text(__('Dùng ở danh sách vùng (bố cục B) và làm ảnh rộng khi bố cục C có dưới 3 ảnh. Để trống sẽ lấy ảnh đầu bộ ảnh hoặc bài mới nhất.', 'laca')),
        Field::make('media_gallery', 'crb_journey_gallery', __('Bộ ảnh dải đầu', 'laca'))
            ->set_type(array('image'))
            ->set_duplicates_allowed(false)
            ->set_help_text(__('Dùng cho bố cục C (Poster ảnh): chọn 3–5 ảnh, kéo để sắp thứ tự. Chú thích (caption) của ảnh sẽ hiện làm nhãn. Để trống sẽ lấy ảnh đại diện các bài trong danh mục.', 'laca')),
        Field::make('text', 'crb_journey_order', __('Thứ tự hiển thị', 'laca'))
            ->set_attribute('type', 'number')
            ->set_attribute('min', '0')
            ->set_attribute('step', '1')
            ->set_help_text(__('Số nhỏ hiện trước (ví dụ xếp Bắc → Nam ở bố cục B). Để trống sẽ xếp theo tên.', 'laca')),
    ));
