<?php
/**
 * Trip Cost Breakdown Block Render Template (HUB-IDEAS-38 C3).
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$raw_items = !empty($attributes['items']) && is_array($attributes['items']) ? $attributes['items'] : [];
$people    = max(1, (int) ($attributes['people'] ?? 1));
$year      = isset($attributes['year']) ? trim((string) $attributes['year']) : '';
$title      = !empty($attributes['title']) ? trim((string) $attributes['title']) : __('Chi phí thực tế', 'laca');
$title_font = isset($attributes['titleFont']) ? sanitize_key((string) $attributes['titleFont']) : '';

$font_stack  = ($title_font !== '' && function_exists('laca_display_font_stack')) ? laca_display_font_stack($title_font) : '';
$font_weight = ($font_stack !== '' && function_exists('laca_display_font_weight')) ? laca_display_font_weight($title_font) : 0;
$font_thin   = ($font_stack !== '' && function_exists('laca_display_font_is_thin')) ? laca_display_font_is_thin($title_font) : false;

$fallback_css = ($font_stack !== '' && function_exists('laca_display_font_inline_fallback'))
    ? laca_display_font_inline_fallback([$title_font])
    : '';

$title_classes = ['ed-h3', 'trip-cost__title'];
$title_style   = '';
if ($font_stack !== '') {
    $title_classes[] = 'has-laca-font';
    if ($font_thin) {
        $title_classes[] = 'has-laca-font--thin';
    }
    $title_style = sprintf(' style="--laca-font:%s;--laca-font-weight:%d;"', esc_attr($font_stack), $font_weight);
}

$group_labels = [
    'fuel'   => __('Xăng', 'laca'),
    'food'   => __('Ăn', 'laca'),
    'stay'   => __('Ở', 'laca'),
    'ticket' => __('Vé', 'laca'),
    'other'  => __('Khác', 'laca'),
];

$items        = [];
$group_totals = [];
$grand_total  = 0;

foreach ($raw_items as $it) {
    if (!is_array($it)) {
        continue;
    }
    $grp = sanitize_key((string) ($it['group'] ?? 'other'));
    if (!isset($group_labels[$grp])) {
        $grp = 'other';
    }
    $name = trim((string) ($it['name'] ?? ''));
    $amt  = max(0, (int) round((float) ($it['amount'] ?? 0)));
    if ($name === '' && $amt === 0) {
        continue;
    }
    $items[] = [
        'group'  => $grp,
        'label'  => $group_labels[$grp],
        'name'   => $name,
        'amount' => $amt,
    ];
    $group_totals[$grp] = ($group_totals[$grp] ?? 0) + $amt;
    $grand_total       += $amt;
}

if (empty($items)) {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('Thêm khoản chi trong thanh cài đặt bên phải.', 'laca') . '</div>';
    }
    return;
}

$per_person = (int) round($grand_total / $people);
$is_en      = str_starts_with(determine_locale(), 'en');

$fmt_vnd = static function (int $val) use ($is_en): string {
    if ($is_en) {
        return number_format($val, 0, '.', ',') . ' VND';
    }
    return number_format($val, 0, ',', '.') . ' đ';
};

$classes = ['block-trip-cost'];
if (!empty($attributes['className'])) {
    $classes[] = sanitize_text_field((string) $attributes['className']);
}
$anchor_attr = !empty($attributes['anchor'])
    ? ' id="' . esc_attr(sanitize_title((string) $attributes['anchor'])) . '"'
    : '';
?>
<?php echo $fallback_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- whitelisted font-face style ?>
<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>" aria-label="<?php echo esc_attr($title); ?>">
    <div class="trip-cost__head">
        <h3 class="<?php echo esc_attr(implode(' ', $title_classes)); ?>"<?php echo $title_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html($title); ?></h3>
        <p class="ed-meta trip-cost__meta">
            <?php
            /* translators: %d: number of travelers */
            echo esc_html(sprintf(_n('%d người', '%d người', $people, 'laca'), $people));
            if ($year !== '') {
                echo ' · ';
                /* translators: %s: year of cost */
                echo esc_html(sprintf(__('Năm %s', 'laca'), $year));
            }
            ?>
        </p>
    </div>

    <dl class="trip-cost__totals">
        <div class="trip-cost__total-box">
            <dt class="trip-cost__label"><?php esc_html_e('Tổng chi phí', 'laca'); ?></dt>
            <dd class="trip-cost__total-val"><?php echo esc_html($fmt_vnd($grand_total)); ?></dd>
        </div>
        <div class="trip-cost__total-box">
            <dt class="trip-cost__label"><?php esc_html_e('Mỗi người', 'laca'); ?></dt>
            <dd class="trip-cost__total-val trip-cost__total-val--accent"><?php echo esc_html($fmt_vnd($per_person)); ?></dd>
        </div>
    </dl>

    <?php if ($grand_total > 0) : ?>
        <div class="trip-cost__bars">
            <?php foreach ($group_labels as $g_key => $g_label) :
                if (empty($group_totals[$g_key])) {
                    continue;
                }
                $g_amt = (int) $group_totals[$g_key];
                $pct   = (int) round(($g_amt / $grand_total) * 100);
            ?>
                <div class="trip-cost__bar-row">
                    <div class="trip-cost__bar-head">
                        <span><?php echo esc_html($g_label); ?></span>
                        <span class="ed-caption"><?php echo esc_html($fmt_vnd($g_amt) . ' (' . $pct . '%)'); ?></span>
                    </div>
                    <div class="trip-cost__bar-track" aria-hidden="true">
                        <span class="trip-cost__bar-fill" style="width: <?php echo esc_attr((string) $pct); ?>%;"></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <ul class="trip-cost__items">
        <?php foreach ($items as $it) : ?>
            <li class="trip-cost__item">
                <span class="trip-cost__item-name">
                    <span class="trip-cost__item-group"><?php echo esc_html($it['label']); ?></span>
                    <span><?php echo esc_html($it['name']); ?></span>
                </span>
                <strong class="trip-cost__item-amt"><?php echo esc_html($fmt_vnd($it['amount'])); ?></strong>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
