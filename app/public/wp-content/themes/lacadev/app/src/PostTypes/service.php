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
        // $this->menuIcon = get_template_directory_uri() . '/images/custom-icon.png';
        $this->post_type        = 'service';
        $this->singularName     = _x('Dịch vụ', 'tên số ít dịch vụ', 'laca');
        $this->pluralName       = __('Dịch vụ', 'laca');
        $this->titlePlaceHolder = _x('Dịch vụ', 'tên số ít dịch vụ', 'laca');
        $this->slug             = 'services';
        parent::__construct();
    }

    public function metaFields()
    {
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
