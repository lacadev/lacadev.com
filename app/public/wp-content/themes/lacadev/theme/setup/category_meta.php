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
            ->set_default_value('card')
            ->set_help_text(__('Không áp dụng cho danh mục thuộc Hành trình.', 'laca')),
        Field::make('select', 'crb_craft_layout', __('Bố cục Ghi chép nghề', 'laca'))
            ->set_options(array(
                'inherit' => __('Theo danh mục cha', 'laca'),
                'list'    => __('Danh sách gọn (ảnh nhỏ)', 'laca'),
                'grid'    => __('Lưới thẻ 3 cột', 'laca'),
                'text'    => __('Chỉ chữ (không ảnh)', 'laca'),
            ))
            ->set_default_value('inherit')
            ->set_help_text(__('Chỉ áp dụng cho danh mục thuộc Ghi chép nghề.', 'laca')),
        Field::make('select', 'crb_journey_layout', __('Kiểu khối bài nổi bật', 'laca'))
            ->set_options(array(
                'inherit'  => __('Theo danh mục cha', 'laca'),
                'notebook' => __('Sổ tay (ảnh + thẻ dữ kiện)', 'laca'),
                'regions'  => __('Dọc đất nước (chia đôi ảnh – chữ)', 'laca'),
                'poster'   => __('Poster (dải ảnh từ thư viện)', 'laca'),
            ))
            ->set_default_value('inherit')
            ->set_help_text(__('Chỉ áp dụng cho danh mục thuộc Hành trình. Chỉ đổi cách trình bày khối bài nổi bật; tiêu đề, chip lọc, nền và lưới bài giống nhau.', 'laca')),
        Field::make('image', 'crb_journey_cover', __('Ảnh bìa vùng', 'laca'))
            ->set_help_text(__('Ảnh đại diện của vùng: dùng ở khối Hai cuốn sổ trang chủ và làm ảnh cắt dải cho kiểu Poster khi bộ ảnh dưới 3 ảnh. Để trống sẽ lấy ảnh đầu bộ ảnh hoặc bài mới nhất.', 'laca')),
        Field::make('media_gallery', 'crb_journey_gallery', __('Bộ ảnh Poster', 'laca'))
            ->set_type(array('image'))
            ->set_duplicates_allowed(false)
            ->set_help_text(__('Dùng cho kiểu Poster: chọn 3–5 ảnh, kéo để sắp thứ tự; các ảnh xếp so le. Để trống sẽ cắt ảnh bìa vùng thành dải.', 'laca')),
        Field::make('text', 'crb_journey_order', __('Thứ tự hiển thị', 'laca'))
            ->set_attribute('type', 'number')
            ->set_attribute('min', '0')
            ->set_attribute('step', '1')
            ->set_help_text(__('Số nhỏ hiện trước trong hàng chip lọc (ví dụ xếp Bắc → Nam). Để trống sẽ xếp theo tên.', 'laca')),
        Field::make('association', 'crb_default_service', __('Dịch vụ mặc định', 'laca'))
            ->set_types(array(
                array(
                    'type'      => 'post',
                    'post_type' => 'service',
                ),
            ))
            ->set_max(1)
            ->set_help_text(__('Bài trong chuyên mục này sẽ gợi ý dịch vụ này nếu bài chưa chọn riêng.', 'laca')),
    ));
