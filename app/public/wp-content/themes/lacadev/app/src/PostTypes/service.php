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
        // Add meta fields for services here
    }
}
