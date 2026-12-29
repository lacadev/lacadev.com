<?php

namespace App\PostTypes;

use Carbon_Fields\Container\Container;
use Carbon_Fields\Field;

class Service extends \App\Abstracts\AbstractPostType
{

    public function __construct()
    {
        $this->showThumbnailOnList = true;
        $this->supports            = [
            'title',
            'editor',
            'thumbnail',
            'excerpt',
            'page-attributes',
            'comments',
        ];

        $this->menuIcon         = 'dashicons-admin-generic';
        $this->post_type        = 'service';
        $this->singularName     = _x('Dịch vụ', 'tên số ít dịch vụ', 'laca');
        $this->pluralName       = __('Dịch vụ', 'laca');
        $this->titlePlaceHolder = _x('Dịch vụ', 'tên số ít dịch vụ', 'laca');
        $this->slug             = 'services';
        parent::__construct();

        add_action('pre_get_posts', [$this, 'orderArchiveQuery']);
    }

    /**
     * Order service post type archive by menu_order ASC, then title ASC.
     */
    public function orderArchiveQuery(\WP_Query $query): void
    {
        if (is_admin() || !$query->is_main_query() || !$query->is_post_type_archive($this->post_type)) {
            return;
        }

        $query->set('orderby', [
            'menu_order' => 'ASC',
            'title'      => 'ASC',
        ]);
    }

    public function metaFields()
    {
        Container::make('post_meta', __('Thông tin trên trang Dịch vụ', 'laca'))
            ->where('post_type', '=', $this->post_type)
            ->add_fields([
                Field::make('text', 'service_price_from', __('Giá từ', 'laca'))
                    ->set_help_text(__("Hiện dạng 'Từ …' trên trang Dịch vụ. Để trống thì ẩn.", 'laca')),
                Field::make('textarea', 'service_highlights', __('Điểm nổi bật', 'laca'))
                    ->set_rows(4)
                    ->set_help_text(__('Mỗi dòng 1 ý, hiện tối đa 3 dòng.', 'laca')),
                Field::make('textarea', 'service_deliverables', __('Bạn nhận được gì', 'laca'))
                    ->set_rows(5)
                    ->set_help_text(__('Mỗi dòng 1 mục. Hiện ở phần chi tiết trang Dịch vụ.', 'laca')),
                Field::make('text', 'service_timeline', __('Thời gian thực hiện', 'laca'))
                    ->set_attribute('placeholder', __('Ví dụ: 3–5 tuần', 'laca')),
                Field::make('textarea', 'service_not_for', __('Dịch vụ này chưa hợp nếu…', 'laca'))
                    ->set_rows(4)
                    ->set_help_text(__('Mỗi dòng 1 mục. Giúp khách hàng tự sàng lọc trước khi liên hệ.', 'laca')),
                Field::make('complex', 'service_faq', __('Câu hỏi thường gặp', 'laca'))
                    ->set_layout('tabbed-vertical')
                    ->set_collapsed(true)
                    ->add_fields([
                        Field::make('text', 'question', __('Câu hỏi', 'laca'))
                            ->set_required(true),
                        Field::make('textarea', 'answer', __('Câu trả lời', 'laca'))
                            ->set_rows(3)
                            ->set_required(true),
                    ])
                    ->set_header_template('<%- question || "' . esc_attr__('Câu hỏi', 'laca') . '" %>'),
            ]);

        Container::make('post_meta', __('Dự án tiêu biểu', 'laca'))
            ->where('post_type', '=', $this->post_type)
            ->add_fields([
                Field::make('association', 'service_case_studies', __('Dự án nổi bật', 'laca'))
                    ->set_types([
                        [
                            'type'      => 'post',
                            'post_type' => 'case_study',
                        ],
                    ])
                    ->set_max(3)
                    ->set_help_text(__('Chọn tối đa 3 dự án tiêu biểu (kéo để sắp thứ tự). Để trống sẽ tự lấy theo Dịch vụ chính.', 'laca')),
            ]);
    }
}
