<?php
/**
 * Carbon Fields Post Meta: Post Series Order (`series_order`) — HUB-32.
 *
 * @package WPEmergeTheme
 */

use Carbon_Fields\Container\Container;
use Carbon_Fields\Field\Field;

if (!defined('ABSPATH')) {
    exit;
}

Container::make('post_meta', __('Chuỗi bài viết', 'laca'))
    ->where('post_type', '=', 'post')
    ->set_context('side')
    ->set_priority('default')
    ->add_fields([
        Field::make('text', 'series_order', __('Thứ tự trong chuỗi', 'laca'))
            ->set_attribute('type', 'number')
            ->set_attribute('min', '1')
            ->set_attribute('step', '1')
            ->set_help_text(__('Số thứ tự của bài trong chuỗi bài (1, 2, 3…). Để trống sẽ xếp theo ngày đăng.', 'laca')),
    ]);
