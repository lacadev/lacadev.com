<?php

namespace App\PostTypes;

use Carbon_Fields\Container\Container;
use Carbon_Fields\Field;

if (!defined('ABSPATH')) {
    exit;
}

class case_study extends \App\Abstracts\AbstractPostType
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
        ];

        $this->menuIcon         = 'dashicons-portfolio';
        $this->post_type        = 'case_study';
        $this->singularName     = _x('Dự án', 'case study', 'laca');
        $this->pluralName       = __('Dự án tiêu biểu', 'laca');
        $this->titlePlaceHolder = __('Tên dự án tiêu biểu', 'laca');
        $this->description      = __('Các dự án đã triển khai thực tế — bối cảnh, giải pháp và kết quả đo được.', 'laca');
        $this->slug             = 'du-an';
        $this->showInRest       = true;

        parent::__construct();

        add_action('init', [$this, 'registerPatternAndTemplate'], 20);
        add_action('init', [$this, 'maybeFlushRewriteOnce'], 99);
        add_action('after_switch_theme', [$this, 'flushRewriteOnSwitch']);
        add_filter('query_vars', [$this, 'registerQueryVars']);
        add_action('pre_get_posts', [$this, 'filterArchiveQuery']);
        add_action('admin_notices', [$this, 'renderAnonymousLeakNotice']);
    }

    /**
     * Register block pattern `laca/case-study-outline` and set default CPT block template.
     */
    public function registerPatternAndTemplate(): void
    {
        $sections = [
            [
                'heading'     => __('Bối cảnh', 'laca'),
                'placeholder' => __('Mô tả ngắn về khách hàng, ngành nghề và mục tiêu ban đầu của dự án.', 'laca'),
            ],
            [
                'heading'     => __('Vấn đề', 'laca'),
                'placeholder' => __('Những điểm nghẽn kỹ thuật, tốc độ, SEO hoặc trải nghiệm cần giải quyết.', 'laca'),
            ],
            [
                'heading'     => __('Cách làm', 'laca'),
                'placeholder' => __('Giải pháp kiến trúc, quy trình triển khai và các quyết định kỹ thuật chính.', 'laca'),
            ],
            [
                'heading'     => __('Kết quả', 'laca'),
                'placeholder' => __('Tác động đo được sau khi ra mắt, kèm nguồn đo và mốc thời gian.', 'laca'),
            ],
            [
                'heading'     => __('Bài học', 'laca'),
                'placeholder' => __('Kinh nghiệm rút ra cho các dự án tương tự trong tương lai.', 'laca'),
            ],
        ];

        if (function_exists('register_block_pattern')) {
            $pattern_content = '';
            foreach ($sections as $sec) {
                $pattern_content .= '<!-- wp:heading -->' . "\n"
                    . '<h2 class="wp-block-heading">' . esc_html($sec['heading']) . '</h2>' . "\n"
                    . '<!-- /wp:heading -->' . "\n\n"
                    . '<!-- wp:paragraph -->' . "\n"
                    . '<p>' . esc_html($sec['placeholder']) . '</p>' . "\n"
                    . '<!-- /wp:paragraph -->' . "\n\n";
            }

            register_block_pattern('laca/case-study-outline', [
                'title'       => __('Khung bài dự án (Case Study)', 'laca'),
                'description' => __('Cấu trúc 5 phần chuẩn cho bài dự án: Bối cảnh, Vấn đề, Cách làm, Kết quả, Bài học.', 'laca'),
                'postTypes'   => [$this->post_type],
                'content'     => trim($pattern_content),
            ]);
        }

        $pt_obj = get_post_type_object($this->post_type);
        if ($pt_obj instanceof \WP_Post_Type) {
            $template = [];
            foreach ($sections as $sec) {
                $template[] = ['core/heading', ['level' => 2, 'content' => $sec['heading']]];
                $template[] = ['core/paragraph', ['placeholder' => $sec['placeholder']]];
            }
            $pt_obj->template = $template;
        }
    }

    /**
     * Flush rewrite rules exactly once when `case_study` CPT is first introduced.
     */
    public function maybeFlushRewriteOnce(): void
    {
        $version = '1';
        if (get_option('laca_case_study_rewrite_ver', '') === $version) {
            return;
        }
        flush_rewrite_rules(false);
        update_option('laca_case_study_rewrite_ver', $version, true);
    }

    /**
     * Warn editors on `post.php` when an anonymous case study still contains `cs_client`.
     */
    public function renderAnonymousLeakNotice(): void
    {
        if (!is_admin() || !function_exists('laca_cs_detect_anonymous_leaks')) {
            return;
        }

        global $pagenow, $post;
        if ($pagenow !== 'post.php') {
            return;
        }

        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if ($screen instanceof \WP_Screen && ($screen->base !== 'post' || $screen->post_type !== $this->post_type)) {
            return;
        }

        $post_id = 0;
        if ($post instanceof \WP_Post && $post->post_type === $this->post_type) {
            $post_id = (int) $post->ID;
        } else {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading edit screen post ID only
            $post_id = isset($_GET['post']) ? absint($_GET['post']) : 0;
        }

        if ($post_id <= 0 || get_post_type($post_id) !== $this->post_type) {
            return;
        }

        $leaks = laca_cs_detect_anonymous_leaks($post_id);
        if (empty($leaks)) {
            return;
        }

        /* translators: %s: comma-separated list of fields where the client name still appears */
        $message = sprintf(
            __('Chế độ ẩn danh đang bật nhưng tên khách hàng vẫn còn xuất hiện ở: %s. Hãy chỉnh lại để tránh lộ thông tin khách.', 'laca'),
            implode(', ', $leaks)
        );

        echo '<div class="notice notice-warning"><p><strong>'
            . esc_html__('Cảnh báo ẩn danh:', 'laca')
            . '</strong> '
            . esc_html($message)
            . '</p></div>';
    }

    /**
     * Flush rewrite rules on theme activation.
     */
    public function flushRewriteOnSwitch(): void
    {
        flush_rewrite_rules(false);
    }

    /**
     * Register `dich-vu` query var for service filtering on `/du-an/`.
     */
    public function registerQueryVars(array $vars): array
    {
        $vars[] = 'dich-vu';
        return $vars;
    }

    /**
     * Apply `menu_order` + `date` ordering and `?dich-vu=<slug>` filtering on `/du-an/`.
     */
    public function filterArchiveQuery(\WP_Query $query): void
    {
        if (is_admin() || !$query->is_main_query() || !$query->is_post_type_archive($this->post_type)) {
            return;
        }

        $query->set('has_password', false);
        $query->set('orderby', [
            'menu_order' => 'ASC',
            'date'       => 'DESC',
        ]);

        $raw_slug = $query->get('dich-vu');
        if (!is_string($raw_slug) || $raw_slug === '') {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public archive filter
            $raw_slug = isset($_GET['dich-vu']) ? (string) wp_unslash($_GET['dich-vu']) : '';
        }
        $service_slug = sanitize_title($raw_slug);

        if ($service_slug !== '') {
            $service_post = get_page_by_path($service_slug, OBJECT, 'service');
            if ($service_post instanceof \WP_Post && $service_post->post_status === 'publish') {
                $meta_query   = (array) $query->get('meta_query');
                $meta_query[] = [
                    'key'     => '_cs_primary_service',
                    'value'   => (string) (int) $service_post->ID,
                    'compare' => '=',
                ];
                $query->set('meta_query', $meta_query);
            } else {
                $query->set('post__in', [0]);
            }
        }
    }

    /**
     * Build published `service` options for select / multiselect fields.
     *
     * @param bool $include_empty Whether to prepend an empty placeholder choice.
     * @return array<string, string>
     */
    private function getServiceOptions(bool $include_empty = false): array
    {
        $options = $include_empty ? ['' => __('— Chọn dịch vụ —', 'laca')] : [];
        $posts   = get_posts([
            'post_type'              => 'service',
            'post_status'            => 'publish',
            'posts_per_page'         => 100,
            'orderby'                => ['menu_order' => 'ASC', 'title' => 'ASC'],
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ]);

        if (is_array($posts)) {
            foreach ($posts as $svc) {
                if ($svc instanceof \WP_Post) {
                    $options[(string) (int) $svc->ID] = (string) $svc->post_title;
                }
            }
        }

        return $options;
    }

    /**
     * Register Carbon Fields post_meta container for `case_study`.
     */
    public function metaFields(): void
    {
        Container::make('post_meta', __('Thông tin dự án', 'laca'))
            ->where('post_type', '=', $this->post_type)
            ->add_tab(__('Thông tin dự án', 'laca'), [
                Field::make('text', 'cs_client', __('Khách hàng', 'laca'))
                    ->set_width(50)
                    ->set_help_text(__('Tên doanh nghiệp hoặc thương hiệu.', 'laca')),
                Field::make('checkbox', 'cs_anonymous', __('Ẩn danh khách hàng', 'laca'))
                    ->set_width(50)
                    ->set_option_value('yes')
                    ->set_help_text(
                        __('Không ghi tên khách trong tiêu đề, đường dẫn, nội dung, chú thích và tên file ảnh.', 'laca')
                        . ' '
                        . __('Chế độ ẩn danh chỉ là lớp phụ — cách chắc nhất là không ghi tên khách ở đâu cả (cảnh báo admin sẽ chỉ chỗ còn sót).', 'laca')
                    ),
                Field::make('text', 'cs_industry', __('Ngành & địa điểm', 'laca'))
                    ->set_width(50)
                    ->set_attribute('placeholder', __('Một phòng khám nha khoa tại TP.HCM', 'laca'))
                    ->set_help_text(__('Hiển thị thay tên khách khi bật ẩn danh.', 'laca')),
                Field::make('text', 'cs_year', __('Năm thực hiện', 'laca'))
                    ->set_width(25)
                    ->set_attribute('maxLength', '4')
                    ->set_attribute('placeholder', '2026'),
                Field::make('text', 'cs_duration', __('Thời gian', 'laca'))
                    ->set_width(25)
                    ->set_attribute('placeholder', __('6 tuần', 'laca')),
                Field::make('select', 'cs_primary_service', __('Dịch vụ chính', 'laca'))
                    ->set_width(50)
                    ->set_options(fn(): array => $this->getServiceOptions(true))
                    ->set_help_text(__('Dùng để lọc ở trang Dự án, gắn vào trang dịch vụ và CTA.', 'laca')),
                Field::make('multiselect', 'cs_services', __('Dịch vụ thực hiện', 'laca'))
                    ->set_width(50)
                    ->set_options(fn(): array => $this->getServiceOptions(false))
                    ->set_help_text(__('Các dịch vụ liên quan hiện ở nhãn đầu trang.', 'laca')),
                Field::make('text', 'cs_url', __('Địa chỉ website', 'laca'))
                    ->set_width(50)
                    ->set_attribute('type', 'url')
                    ->set_attribute('placeholder', 'https://example.com')
                    ->set_help_text(__('Để trống nếu không công khai liên kết.', 'laca')),
                Field::make('text', 'cs_stack', __('Công nghệ sử dụng', 'laca'))
                    ->set_width(50)
                    ->set_attribute('placeholder', 'WordPress, WooCommerce, SePay')
                    ->set_help_text(__('Ngăn cách bằng dấu phẩy.', 'laca')),
                Field::make('select', 'cs_thumb_style', __('Kiểu ảnh đại diện', 'laca'))
                    ->set_width(50)
                    ->set_options([
                        'photo' => __('Ảnh chụp — lấp đầy khung', 'laca'),
                        'logo'  => __('Logo / ảnh nền trong suốt — căn giữa, có lề', 'laca'),
                    ])
                    ->set_default_value('photo')
                    ->set_help_text(__('Chọn "Logo" khi ảnh đại diện là logo hoặc PNG nền trong suốt/nền trắng.', 'laca')),
                Field::make('color', 'cs_thumb_bg', __('Màu nền khung logo', 'laca'))
                    ->set_width(50)
                    ->set_conditional_logic([
                        [
                            'field'   => 'cs_thumb_style',
                            'value'   => 'logo',
                            'compare' => '=',
                        ],
                    ])
                    ->set_help_text(__('Để trống dùng nền mặc định. Ảnh logo nền trắng sẽ tự hoà vào nền sáng; với nền tối hãy dùng logo PNG nền trong suốt.', 'laca')),
                Field::make('textarea', 'cs_outcome', __('Kết quả nổi bật', 'laca'))
                    ->set_rows(2)
                    ->set_attribute('maxLength', '180')
                    ->set_help_text(__('1 câu ngắn (≤ 140 ký tự), hiện dưới H1 và trên thẻ dự án.', 'laca')),
                Field::make('complex', 'cs_metrics', __('Số liệu đo được', 'laca'))
                    ->set_max(4)
                    ->set_layout('tabbed-horizontal')
                    ->set_help_text(__('Tối đa 4 chỉ số. Nguồn đo là bắt buộc khi có số — không có nguồn thì không nhập số.', 'laca'))
                    ->add_fields([
                        Field::make('text', 'label', __('Tên chỉ số', 'laca'))
                            ->set_width(40)
                            ->set_attribute('placeholder', __('Tốc độ tải trang (LCP)', 'laca')),
                        Field::make('text', 'before', __('Trước', 'laca'))
                            ->set_width(20)
                            ->set_attribute('placeholder', '4.8'),
                        Field::make('text', 'after', __('Sau', 'laca'))
                            ->set_width(20)
                            ->set_attribute('placeholder', '1.6'),
                        Field::make('text', 'unit', __('Đơn vị', 'laca'))
                            ->set_width(20)
                            ->set_attribute('placeholder', 's'),
                        Field::make('text', 'source', __('Nguồn đo (bắt buộc)', 'laca'))
                            ->set_attribute('placeholder', __('Google Search Console, 90 ngày sau ra mắt', 'laca'))
                            ->set_help_text(__('Chỉ hiển thị chỉ số khi đã nhập nguồn đo.', 'laca')),
                    ])
                    ->set_header_template('<% if (label) { %><%- label %><% } else { %>' . esc_html__('Chỉ số', 'laca') . '<% } %>'),
            ])
            ->add_tab(__('Lời khách & Hình ảnh', 'laca'), [
                Field::make('textarea', 'cs_quote', __('Lời nhận xét', 'laca'))
                    ->set_rows(3)
                    ->set_help_text(__('Chỉ hiển thị khi có đủ cả lời nhận xét và tên người nhận xét.', 'laca')),
                Field::make('text', 'cs_quote_name', __('Người nhận xét', 'laca'))
                    ->set_width(40),
                Field::make('text', 'cs_quote_role', __('Chức danh', 'laca'))
                    ->set_width(40),
                Field::make('image', 'cs_quote_avatar', __('Ảnh đại diện', 'laca'))
                    ->set_width(20),
                Field::make('image', 'cs_before', __('Ảnh trước', 'laca'))
                    ->set_width(50)
                    ->set_help_text(__('Cần đủ cả ảnh trước và ảnh sau để hiện khối so sánh.', 'laca')),
                Field::make('image', 'cs_after', __('Ảnh sau', 'laca'))
                    ->set_width(50),
                Field::make('media_gallery', 'cs_gallery', __('Thư viện ảnh', 'laca'))
                    ->set_type(['image'])
                    ->set_duplicates_allowed(false)
                    ->set_help_text(__('Ảnh bổ sung của dự án, hiển thị dạng lưới 2 cột.', 'laca')),
            ]);
    }
}
