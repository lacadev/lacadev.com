<?php
/**
 * Carbon Fields Post Meta: Related Service CTA (`post_service_cta`) — HUB-CONTENT-44 Part C.
 *
 * @package WPEmergeTheme
 */

use Carbon_Fields\Container\Container;
use Carbon_Fields\Field\Field;

if (!defined('ABSPATH')) {
    exit;
}

Container::make('post_meta', __('Dịch vụ liên quan', 'laca'))
    ->where('post_type', '=', 'post')
    ->set_context('side')
    ->set_priority('default')
    ->add_fields([
        Field::make('association', 'post_service_cta', __('Dịch vụ gợi ý cuối bài', 'laca'))
            ->set_types([
                [
                    'type'      => 'post',
                    'post_type' => 'service',
                ],
            ])
            ->set_max(1)
            ->set_help_text(__('Hiển thị hộp gợi ý dịch vụ ở cuối bài viết Ghi chép nghề. Để trống sẽ dùng dịch vụ mặc định của chuyên mục.', 'laca')),
    ]);
