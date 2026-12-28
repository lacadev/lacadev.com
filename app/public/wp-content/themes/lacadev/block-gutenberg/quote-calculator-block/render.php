<?php
/**
 * Quote Calculator Block Render Template (HUB-IDEAS-38 A2).
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$surface = isset($attributes['surface']) && in_array((string) $attributes['surface'], ['default', 'alt', 'ink'], true)
    ? (string) $attributes['surface']
    : 'default';

$eyebrow = isset($attributes['eyebrow']) ? trim((string) $attributes['eyebrow']) : '';
$title   = isset($attributes['title']) ? trim((string) $attributes['title']) : '';
$lead    = isset($attributes['lead']) ? trim((string) $attributes['lead']) : '';
$note    = !empty($attributes['note'])
    ? trim((string) $attributes['note'])
    : __('Giá tham khảo, báo giá chính thức sau khi trao đổi.', 'laca');

$default_project_types = [
    ['key' => 'landing',  'label' => __('Landing page', 'laca'),       'min' => 15, 'max' => 20, 'unit' => 'project'],
    ['key' => 'company',  'label' => __('Website giới thiệu', 'laca'), 'min' => 15, 'max' => 25, 'unit' => 'project'],
    ['key' => 'shop',     'label' => __('Website bán hàng', 'laca'),   'min' => 25, 'max' => 40, 'unit' => 'project'],
    ['key' => 'branding', 'label' => __('Nhận diện thương hiệu', 'laca'), 'min' => 8, 'max' => 25, 'unit' => 'project'],
    ['key' => 'seo',      'label' => __('SEO hằng tháng', 'laca'),     'min' => 5,  'max' => 15, 'unit' => 'month'],
];

$project_types = !empty($attributes['projectTypes']) && is_array($attributes['projectTypes'])
    ? $attributes['projectTypes']
    : $default_project_types;

$default_features = [
    ['key' => 'shop',    'label' => __('Giỏ hàng & thanh toán', 'laca'), 'min' => 5, 'max' => 8],
    ['key' => 'blog',    'label' => __('Blog / Ghi chép', 'laca'),       'min' => 2, 'max' => 3],
    ['key' => 'booking', 'label' => __('Đặt lịch hẹn', 'laca'),          'min' => 4, 'max' => 6],
    ['key' => 'chatbot', 'label' => __('Trợ lý AI / Chatbot', 'laca'),   'min' => 3, 'max' => 5],
];

$features = !empty($attributes['features']) && is_array($attributes['features'])
    ? $attributes['features']
    : $default_features;

$config = [
    'projectTypes'           => array_values($project_types),
    'features'               => array_values($features),
    'extraPagePrice'         => isset($attributes['extraPagePrice']) ? (float) $attributes['extraPagePrice'] : 1.0,
    'multilingualMultiplier' => isset($attributes['multilingualMultiplier']) ? (float) $attributes['multilingualMultiplier'] : 1.25,
    'rushMultiplier'         => isset($attributes['rushMultiplier']) ? (float) $attributes['rushMultiplier'] : 1.3,
    'brandingMin'            => isset($attributes['brandingMin']) ? (float) $attributes['brandingMin'] : 8.0,
    'brandingMax'            => isset($attributes['brandingMax']) ? (float) $attributes['brandingMax'] : 15.0,
];

$i18n = [
    /* translators: 1: min million VND, 2: max million VND */
    'rangeProject'    => __('Khoảng %1$s – %2$s triệu', 'laca'),
    /* translators: 1: min million VND, 2: max million VND */
    'rangeMonth'      => __('Khoảng %1$s – %2$s triệu / tháng', 'laca'),
    'baseLabel'       => __('Giá gốc:', 'laca'),
    'extraPagesLabel' => __('Trang thêm:', 'laca'),
    'featurePrefix'   => __('Tính năng:', 'laca'),
    'brandingLabel'   => __('Gói nhận diện đi kèm:', 'laca'),
    'multiLabel'      => __('Đa ngôn ngữ:', 'laca'),
    'rushLabel'       => __('Tiến độ gấp:', 'laca'),
    'millionUnit'     => __('triệu', 'laca'),
    'sending'         => __('Đang gửi…', 'laca'),
    'submitLabel'     => __('Gửi cấu hình này để nhận báo giá chi tiết', 'laca'),
    'errRequired'     => __('Vui lòng nhập tên cùng SĐT/Zalo hoặc email.', 'laca'),
    'errGeneric'      => __('Không thể gửi lúc này. Vui lòng thử lại sau.', 'laca'),
];

$classes = ['ed-section', 'block-quote-calculator'];
if ($surface === 'alt') {
    $classes[] = 'ed-section--alt';
} elseif ($surface === 'ink') {
    $classes[] = 'ed-section--ink';
}
if (!empty($attributes['className'])) {
    $classes[] = sanitize_text_field((string) $attributes['className']);
}
if (!empty($attributes['align'])) {
    $classes[] = 'align' . sanitize_key((string) $attributes['align']);
}

$anchor_attr = !empty($attributes['anchor'])
    ? ' id="' . esc_attr(sanitize_title((string) $attributes['anchor'])) . '"'
    : '';
?>
<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    class="<?php echo esc_attr(implode(' ', $classes)); ?>"
    data-quote-calc
    data-config="<?php echo esc_attr((string) wp_json_encode($config)); ?>"
    data-i18n="<?php echo esc_attr((string) wp_json_encode($i18n)); ?>"
    data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
    data-nonce-url="<?php echo esc_url(rest_url('laca/v1/nonce')); ?>"
    data-nonce="<?php echo esc_attr(wp_create_nonce('laca_quote_calc_nonce')); ?>"
>
    <div class="ed-wrap">
        <?php if ($eyebrow !== '' || $title !== '' || $lead !== '') : ?>
            <div class="quote-calc__head">
                <?php if ($eyebrow !== '') : ?>
                    <p class="quote-calc__eyebrow ed-eyebrow"><?php echo esc_html($eyebrow); ?></p>
                <?php endif; ?>
                <?php if ($title !== '') : ?>
                    <h2 class="ed-h2 quote-calc__title"><?php echo esc_html($title); ?></h2>
                <?php endif; ?>
                <?php if ($lead !== '') : ?>
                    <p class="quote-calc__lead ed-lead"><?php echo esc_html($lead); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="quote-calc__layout">
            <div class="quote-calc__controls">
                <div class="quote-calc__group">
                    <p class="quote-calc__label"><?php esc_html_e('01. Loại dự án', 'laca'); ?></p>
                    <div class="quote-calc__chips" role="radiogroup" aria-label="<?php esc_attr_e('Chọn loại dự án', 'laca'); ?>">
                        <?php foreach ($project_types as $idx => $pt) : ?>
                            <button
                                type="button"
                                class="quote-calc__chip<?php echo $idx === 0 ? ' is-active' : ''; ?>"
                                role="radio"
                                aria-checked="<?php echo $idx === 0 ? 'true' : 'false'; ?>"
                                data-qc-project="<?php echo esc_attr((string) ($pt['key'] ?? '')); ?>"
                            >
                                <?php echo esc_html((string) ($pt['label'] ?? '')); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="quote-calc__group">
                    <div class="quote-calc__range-head">
                        <label class="quote-calc__label" for="laca-qc-pages"><?php esc_html_e('02. Số trang thêm ngoài khung cơ bản', 'laca'); ?></label>
                        <output class="quote-calc__range-val" for="laca-qc-pages" data-qc-pages-out>0</output>
                    </div>
                    <input id="laca-qc-pages" type="range" min="0" max="15" step="1" value="0" class="quote-calc__range" data-qc-pages />
                </div>

                <div class="quote-calc__group">
                    <p class="quote-calc__label"><?php esc_html_e('03. Tính năng bổ sung', 'laca'); ?></p>
                    <div class="quote-calc__chips">
                        <?php foreach ($features as $feat) : ?>
                            <button
                                type="button"
                                class="quote-calc__chip"
                                aria-pressed="false"
                                data-qc-feature="<?php echo esc_attr((string) ($feat['key'] ?? '')); ?>"
                            >
                                <?php echo esc_html((string) ($feat['label'] ?? '')); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="quote-calc__group">
                    <p class="quote-calc__label"><?php esc_html_e('04. Tuỳ chọn thêm', 'laca'); ?></p>
                    <div class="quote-calc__chips">
                        <button type="button" class="quote-calc__chip" aria-pressed="false" data-qc-toggle="multilingual">
                            <?php esc_html_e('Đa ngôn ngữ (VI + EN)', 'laca'); ?>
                        </button>
                        <button type="button" class="quote-calc__chip" aria-pressed="false" data-qc-toggle="branding">
                            <?php esc_html_e('Thêm gói nhận diện thương hiệu', 'laca'); ?>
                        </button>
                        <button type="button" class="quote-calc__chip" aria-pressed="false" data-qc-toggle="rush">
                            <?php esc_html_e('Cần làm gấp (×1.3)', 'laca'); ?>
                        </button>
                    </div>
                </div>
            </div>

            <aside class="quote-calc__summary" aria-live="polite">
                <p class="quote-calc__eyebrow ed-eyebrow"><?php esc_html_e('Chi phí ước tính', 'laca'); ?></p>
                <p class="quote-calc__total" data-qc-total></p>
                <ul class="quote-calc__breakdown" data-qc-breakdown></ul>
                <p class="quote-calc__note ed-caption"><?php echo esc_html($note); ?></p>

                <form class="quote-calc__form" data-qc-form novalidate>
                    <p class="quote-calc__form-title"><?php esc_html_e('Gửi cấu hình này để nhận báo giá chi tiết', 'laca'); ?></p>
                    <input type="text" name="website" tabindex="-1" autocomplete="off" class="screen-reader-text" aria-hidden="true" />
                    <div class="quote-calc__field">
                        <label for="laca-qc-name"><?php esc_html_e('Họ và tên *', 'laca'); ?></label>
                        <input id="laca-qc-name" type="text" name="name" required placeholder="<?php esc_attr_e('Nguyễn Văn A', 'laca'); ?>" />
                    </div>
                    <div class="quote-calc__field">
                        <label for="laca-qc-contact"><?php esc_html_e('Số điện thoại / Zalo *', 'laca'); ?></label>
                        <input id="laca-qc-contact" type="text" name="contact" placeholder="<?php esc_attr_e('09xx xxx xxx', 'laca'); ?>" />
                    </div>
                    <div class="quote-calc__field">
                        <label for="laca-qc-email"><?php esc_html_e('Email (tuỳ chọn)', 'laca'); ?></label>
                        <input id="laca-qc-email" type="email" name="email" placeholder="ban@email.com" />
                    </div>
                    <button type="submit" class="ed-btn ed-btn--primary quote-calc__submit" data-qc-submit>
                        <?php esc_html_e('Gửi cấu hình này để nhận báo giá chi tiết', 'laca'); ?>
                    </button>
                    <p class="quote-calc__msg ed-caption" role="status" data-qc-msg></p>
                </form>
            </aside>
        </div>
    </div>
</section>
