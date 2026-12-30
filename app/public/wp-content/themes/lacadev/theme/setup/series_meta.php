<?php
/**
 * Series Taxonomy Term Meta (`series`) — HUB-ORDER-SERIES-60.
 *
 * Course-like metadata for each `series` term: cover image, level, status,
 * topic group (for `/series/` grouping), and optional planned upcoming articles.
 *
 * @package WPEmergeTheme
 */

use Carbon_Fields\Container\Container;
use Carbon_Fields\Field;

if (!defined('ABSPATH')) {
    exit;
}

Container::make('term_meta', __('Thông tin chuỗi bài', 'laca'))
    ->where('term_taxonomy', '=', 'series')
    ->add_fields([
        Field::make('image', 'crb_series_cover', __('Ảnh bìa chuỗi bài', 'laca'))
            ->set_help_text(__('Hiển thị cạnh tiêu đề ở trang chi tiết chuỗi và làm ảnh thu nhỏ ở trang /series/. Để trống sẽ hiển thị bố cục chỉ chữ.', 'laca')),
        Field::make('select', 'crb_series_level', __('Trình độ', 'laca'))
            ->set_options([
                ''          => __('Không ghi', 'laca'),
                'co-ban'    => __('Cơ bản', 'laca'),
                'trung-cap' => __('Trung cấp', 'laca'),
                'nang-cao'  => __('Nâng cao', 'laca'),
            ])
            ->set_default_value(''),
        Field::make('select', 'crb_series_status', __('Trạng thái', 'laca'))
            ->set_options([
                'dang-viet'  => __('Đang viết', 'laca'),
                'hoan-thanh' => __('Hoàn thành', 'laca'),
                'tam-dung'   => __('Tạm dừng', 'laca'),
            ])
            ->set_default_value('dang-viet'),
        Field::make('text', 'crb_series_group', __('Nhóm chủ đề', 'laca'))
            ->set_attribute('placeholder', __('Vd: Lập trình, Ngoại ngữ…', 'laca'))
            ->set_help_text(__('Dùng để gom nhóm trên trang tổng /series/. Để trống sẽ xếp vào nhóm "Khác".', 'laca')),
        Field::make('complex', 'crb_series_planned', __('Bài dự kiến (sắp viết)', 'laca'))
            ->set_max(30)
            ->set_layout('tabbed-vertical')
            ->set_collapsed(true)
            ->set_help_text(__('Liệt kê tiêu đề các bài chưa xuất bản (tối đa 30). Hiện mờ với nhãn "Sắp viết" trong mục lục, không có liên kết.', 'laca'))
            ->add_fields([
                Field::make('text', 'title', __('Tiêu đề bài sắp viết', 'laca'))
                    ->set_required(true),
            ])
            ->set_header_template('<%- title || "' . esc_attr__('Bài dự kiến', 'laca') . '" %>'),
    ]);
