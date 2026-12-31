<?php
/**
 * Quote Calculator Block Render Template (HUB-IDEAS-38 A2 / HUB-QUOTE-CALC-68).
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

$normalize_items = static function (array $items, bool $with_unit = false): array {
    $out  = [];
    $seen = [];
    foreach ($items as $idx => $item) {
        if (!is_array($item)) {
            continue;
        }
        $label = isset($item['label']) ? trim(sanitize_text_field((string) $item['label'])) : '';
        if ($label === '') {
            continue;
        }
        $key = isset($item['key']) ? sanitize_key((string) $item['key']) : '';
        if ($key === '' || isset($seen[$key])) {
            $base   = 'item-' . $idx;
            $key    = $base;
            $suffix = 1;
            while (isset($seen[$key])) {
                $key = $base . '-' . $suffix;
                ++$suffix;
            }
        }
        $seen[$key] = true;

        $min  = isset($item['min']) && is_numeric($item['min']) ? max(0.0, (float) $item['min']) : 0.0;
        $max  = isset($item['max']) && is_numeric($item['max']) ? max(0.0, (float) $item['max']) : 0.0;
        $open = ($min > 0.0 && $max <= 0.0);
        if (!$open && $max > 0.0 && $max < $min) {
            [$min, $max] = [$max, $min];
        }

        $entry = [
            'key'   => $key,
            'label' => $label,
            'min'   => $min,
            'max'   => $open ? 0.0 : $max,
            'open'  => $open,
        ];
        if ($with_unit) {
            $raw_unit      = isset($item['unit']) ? (string) $item['unit'] : 'project';
            $entry['unit'] = in_array($raw_unit, ['project', 'month'], true) ? $raw_unit : 'project';
        }
        $out[] = $entry;
    }
    return $out;
};

$fmt_num = static function (float $val): string {
    $rounded = round($val, 2);
    $str     = number_format($rounded, 2, '.', '');
    $str     = rtrim(rtrim($str, '0'), '.');
    return $str === '' || $str === '-0' ? '0' : $str;
};

$default_project_types = [
    ['key' => 'landing',  'label' => __('Landing page', 'laca'),         'min' => 15, 'max' => 20, 'unit' => 'project'],
    ['key' => 'company',  'label' => __('Website giới thiệu', 'laca'),   'min' => 15, 'max' => 25, 'unit' => 'project'],
    ['key' => 'shop',     'label' => __('Website bán hàng', 'laca'),     'min' => 25, 'max' => 40, 'unit' => 'project'],
    ['key' => 'branding', 'label' => __('Nhận diện thương hiệu', 'laca'), 'min' => 8,  'max' => 25, 'unit' => 'project'],
    ['key' => 'seo',      'label' => __('SEO hằng tháng', 'laca'),       'min' => 5,  'max' => 15, 'unit' => 'month'],
];

$raw_project_types = !empty($attributes['projectTypes']) && is_array($attributes['projectTypes'])
    ? $attributes['projectTypes']
    : $default_project_types;
$project_types = $normalize_items($raw_project_types, true);

$default_features = [
    ['key' => 'shop',    'label' => __('Giỏ hàng & thanh toán', 'laca'), 'min' => 5, 'max' => 8],
    ['key' => 'blog',    'label' => __('Blog / Ghi chép', 'laca'),       'min' => 2, 'max' => 3],
    ['key' => 'booking', 'label' => __('Đặt lịch hẹn', 'laca'),          'min' => 4, 'max' => 6],
    ['key' => 'chatbot', 'label' => __('Trợ lý AI / Chatbot', 'laca'),   'min' => 3, 'max' => 5],
];

$raw_features = !empty($attributes['features']) && is_array($attributes['features'])
    ? $attributes['features']
    : $default_features;
$features = $normalize_items($raw_features, false);

$pages_max = isset($attributes['extraPagesMax']) && is_numeric($attributes['extraPagesMax'])
    ? max(0, (int) $attributes['extraPagesMax'])
    : 15;

$extra_page_price = isset($attributes['extraPagePrice']) && is_numeric($attributes['extraPagePrice'])
    ? max(0.0, (float) $attributes['extraPagePrice'])
    : 1.0;

$multi_mult = isset($attributes['multilingualMultiplier']) && is_numeric($attributes['multilingualMultiplier'])
    ? (float) $attributes['multilingualMultiplier']
    : 1.25;
if ($multi_mult <= 0) {
    $multi_mult = 1.0;
}

$rush_mult = isset($attributes['rushMultiplier']) && is_numeric($attributes['rushMultiplier'])
    ? (float) $attributes['rushMultiplier']
    : 1.3;
if ($rush_mult <= 0) {
    $rush_mult = 1.0;
}

$branding_min  = isset($attributes['brandingMin']) && is_numeric($attributes['brandingMin'])
    ? max(0.0, (float) $attributes['brandingMin'])
    : 8.0;
$branding_max  = isset($attributes['brandingMax']) && is_numeric($attributes['brandingMax'])
    ? max(0.0, (float) $attributes['brandingMax'])
    : 15.0;
$branding_open = ($branding_min > 0.0 && $branding_max <= 0.0);
if (!$branding_open && $branding_max > 0.0 && $branding_max < $branding_min) {
    [$branding_min, $branding_max] = [$branding_max, $branding_min];
}

$show_multilingual = !array_key_exists('showMultilingual', $attributes) || (bool) $attributes['showMultilingual'];
$show_branding     = !array_key_exists('showBranding', $attributes) || (bool) $attributes['showBranding'];
$show_rush         = !array_key_exists('showRush', $attributes) || (bool) $attributes['showRush'];
$has_any_option    = $show_multilingual || $show_branding || $show_rush;

$raw_extra_page_label = isset($attributes['extraPageLabel']) ? trim(sanitize_text_field((string) $attributes['extraPageLabel'])) : '';
$extra_page_label     = $raw_extra_page_label !== ''
    ? $raw_extra_page_label
    : __('Số trang thêm ngoài khung cơ bản', 'laca');

$raw_multi_label    = isset($attributes['multilingualLabel']) ? trim(sanitize_text_field((string) $attributes['multilingualLabel'])) : '';
$multilingual_label = $raw_multi_label !== ''
    ? $raw_multi_label
    : __('Đa ngôn ngữ (VI + EN)', 'laca');

$raw_branding_label = isset($attributes['brandingLabel']) ? trim(sanitize_text_field((string) $attributes['brandingLabel'])) : '';
$branding_label     = $raw_branding_label !== ''
    ? $raw_branding_label
    : __('Thêm gói nhận diện thương hiệu', 'laca');

$rush_fmt       = $fmt_num($rush_mult);
$raw_rush_label = isset($attributes['rushLabel']) ? trim(sanitize_text_field((string) $attributes['rushLabel'])) : '';
$rush_label     = $raw_rush_label !== ''
    ? $raw_rush_label
    /* translators: %s: rush multiplier */
    : sprintf(__('Cần làm gấp (×%s)', 'laca'), $rush_fmt);

$config = [
    'projectTypes'           => array_values($project_types),
    'features'               => array_values($features),
    'extraPagesMax'          => $pages_max,
    'extraPagePrice'         => $extra_page_price,
    'multilingualMultiplier' => $multi_mult,
    'rushMultiplier'         => $rush_mult,
    'brandingMin'            => $branding_min,
    'brandingMax'            => $branding_open ? 0.0 : $branding_max,
    'brandingOpen'           => $branding_open,
];

$i18n = [
    /* translators: 1: min million VND, 2: max million VND */
    'rangeProject'       => __('Khoảng %1$s – %2$s triệu', 'laca'),
    /* translators: 1: min million VND, 2: max million VND */
    'rangeMonth'         => __('Khoảng %1$s – %2$s triệu / tháng', 'laca'),
    /* translators: %s: million VND */
    'rangeProjectSingle' => __('Khoảng %s triệu', 'laca'),
    /* translators: %s: million VND per month */
    'rangeMonthSingle'   => __('Khoảng %s triệu / tháng', 'laca'),
    /* translators: %s: million VND */
    'rangeProjectFrom'   => __('Từ %s triệu', 'laca'),
    /* translators: %s: million VND per month */
    'rangeMonthFrom'     => __('Từ %s triệu / tháng', 'laca'),
    /* translators: %s: amount */
    'fromAmount'         => __('từ %s', 'laca'),
    'baseLabel'          => __('Giá gốc:', 'laca'),
    'extraPagesLabel'    => __('Trang thêm:', 'laca'),
    'featurePrefix'      => __('Tính năng:', 'laca'),
    'brandingLabel'      => __('Gói nhận diện đi kèm:', 'laca'),
    'multiLabel'         => __('Đa ngôn ngữ:', 'laca'),
    'rushLabel'          => __('Tiến độ gấp:', 'laca'),
    'millionUnit'        => __('triệu', 'laca'),
    'sending'            => __('Đang gửi…', 'laca'),
    'submitLabel'        => __('Gửi cấu hình này để nhận báo giá chi tiết', 'laca'),
    'errRequired'        => __('Vui lòng nhập tên cùng SĐT/Zalo hoặc email.', 'laca'),
    'errGeneric'         => __('Không thể gửi lúc này. Vui lòng thử lại sau.', 'laca'),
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

if (empty($project_types) && $eyebrow === '' && $title === '' && $lead === '') {
    return;
}

$step = 0;
?>
<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    class="<?php echo esc_attr(implode(' ', $classes)); ?>"
    <?php if (!empty($project_types)) : ?>
        data-quote-calc
        data-config="<?php echo esc_attr((string) wp_json_encode($config)); ?>"
        data-i18n="<?php echo esc_attr((string) wp_json_encode($i18n)); ?>"
        data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
        data-nonce-url="<?php echo esc_url(rest_url('laca/v1/nonce')); ?>"
        data-nonce="<?php echo esc_attr(wp_create_nonce('laca_quote_calc_nonce')); ?>"
    <?php endif; ?>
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

        <?php if (!empty($project_types)) : ?>
            <div class="quote-calc__layout">
                <div class="quote-calc__controls">
                    <div class="quote-calc__group">
                        <p class="quote-calc__label"><?php echo esc_html(sprintf('%02d. %s', ++$step, __('Loại dự án', 'laca'))); ?></p>
                        <div class="quote-calc__chips" role="radiogroup" aria-label="<?php esc_attr_e('Chọn loại dự án', 'laca'); ?>">
                            <?php foreach ($project_types as $idx => $pt) : ?>
                                <button
                                    type="button"
                                    class="quote-calc__chip<?php echo $idx === 0 ? ' is-active' : ''; ?>"
                                    role="radio"
                                    aria-checked="<?php echo $idx === 0 ? 'true' : 'false'; ?>"
                                    data-qc-project="<?php echo esc_attr((string) $pt['key']); ?>"
                                >
                                    <?php echo esc_html((string) $pt['label']); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php if ($pages_max > 0) : ?>
                        <div class="quote-calc__group">
                            <div class="quote-calc__range-head">
                                <label class="quote-calc__label" for="laca-qc-pages"><?php echo esc_html(sprintf('%02d. %s', ++$step, $extra_page_label)); ?></label>
                                <output class="quote-calc__range-val" for="laca-qc-pages" data-qc-pages-out>0</output>
                            </div>
                            <input id="laca-qc-pages" type="range" min="0" max="<?php echo esc_attr((string) $pages_max); ?>" step="1" value="0" class="quote-calc__range" data-qc-pages />
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($features)) : ?>
                        <div class="quote-calc__group">
                            <p class="quote-calc__label"><?php echo esc_html(sprintf('%02d. %s', ++$step, __('Tính năng bổ sung', 'laca'))); ?></p>
                            <div class="quote-calc__chips">
                                <?php foreach ($features as $feat) : ?>
                                    <button
                                        type="button"
                                        class="quote-calc__chip"
                                        aria-pressed="false"
                                        data-qc-feature="<?php echo esc_attr((string) $feat['key']); ?>"
                                    >
                                        <?php echo esc_html((string) $feat['label']); ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($has_any_option) : ?>
                        <div class="quote-calc__group">
                            <p class="quote-calc__label"><?php echo esc_html(sprintf('%02d. %s', ++$step, __('Tuỳ chọn thêm', 'laca'))); ?></p>
                            <div class="quote-calc__chips">
                                <?php if ($show_multilingual) : ?>
                                    <button type="button" class="quote-calc__chip" aria-pressed="false" data-qc-toggle="multilingual">
                                        <?php echo esc_html($multilingual_label); ?>
                                    </button>
                                <?php endif; ?>
                                <?php if ($show_branding) : ?>
                                    <button type="button" class="quote-calc__chip" aria-pressed="false" data-qc-toggle="branding">
                                        <?php echo esc_html($branding_label); ?>
                                    </button>
                                <?php endif; ?>
                                <?php if ($show_rush) : ?>
                                    <button type="button" class="quote-calc__chip" aria-pressed="false" data-qc-toggle="rush">
                                        <?php echo esc_html($rush_label); ?>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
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
        <?php endif; ?>
    </div>
</section>
