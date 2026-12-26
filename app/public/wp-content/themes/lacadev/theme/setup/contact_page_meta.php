<?php
/**
 * Carbon Fields Post Meta for Contact Page template (`page_templates/template-contact.php`).
 *
 * @package WPEmergeTheme
 */

use Carbon_Fields\Container\Container;
use Carbon_Fields\Field\Field;

if (!defined('ABSPATH')) {
    exit;
}

$contact_form_options = static function (): array {
    $options = [
        '' => __('Mặc định (Form Liên hệ)', 'laca'),
    ];
    if (class_exists(\App\Databases\ContactFormTable::class)) {
        $forms = \App\Databases\ContactFormTable::getAllForms();
        foreach ($forms as $form_row) {
            if (empty($form_row['id'])) {
                continue;
            }
            $fid  = (string) (int) $form_row['id'];
            $name = !empty($form_row['name'])
                ? (string) $form_row['name']
                /* translators: %d: contact form ID */
                : sprintf(__('Form #%d', 'laca'), (int) $form_row['id']);
            $options[$fid] = sprintf('%s (#%d)', $name, (int) $form_row['id']);
        }
    }
    return $options;
};

Container::make('post_meta', __('Nội dung trang Liên hệ', 'laca'))
    ->where('post_type', '=', 'page')
    ->where('post_template', '=', 'page_templates/template-contact.php')
    ->add_fields([
        Field::make('text', 'contact_page_heading', __('Tiêu đề chính (H1)', 'laca'))
            ->set_help_text(__('Để trống sẽ dùng câu mặc định theo ngôn ngữ.', 'laca')),
        Field::make('textarea', 'contact_page_description', __('Câu dẫn mở đầu', 'laca'))
            ->set_rows(3)
            ->set_help_text(__('Hiển thị ở cột trái phía trên thông tin liên hệ.', 'laca')),
        Field::make('select', 'contact_form_id', __('Biểu mẫu sử dụng (Form liên hệ)', 'laca'))
            ->add_options($contact_form_options)
            ->set_default_value('')
            ->set_help_text(__('Chọn form đã tạo trong Laca Admin → Form liên hệ. Để mặc định sẽ dùng "Form Liên hệ".', 'laca')),
    ]);
