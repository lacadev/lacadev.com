<?php
/**
 * Compare Table Block Render Template (HUB-IDEAS-38 B3).
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$raw_options = !empty($attributes['options']) && is_array($attributes['options']) ? array_slice($attributes['options'], 0, 3) : [];
$options     = [];
foreach ($raw_options as $opt) {
    if (!is_array($opt)) {
        continue;
    }
    $name = trim((string) ($opt['name'] ?? ''));
    if ($name === '') {
        continue;
    }
    $options[] = [
        'name'        => $name,
        'imageId'     => !empty($opt['imageId']) ? absint($opt['imageId']) : 0,
        'imageUrl'    => !empty($opt['imageUrl']) ? esc_url_raw((string) $opt['imageUrl']) : '',
        'recommended' => !empty($opt['recommended']),
    ];
}

if (empty($options)) {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('Thêm 2–3 lựa chọn trong thanh cài đặt bên phải.', 'laca') . '</div>';
    }
    return;
}

$raw_rows = !empty($attributes['rows']) && is_array($attributes['rows']) ? $attributes['rows'] : [];
$rows     = [];
$totals   = array_fill(0, count($options), 0.0);
$scored   = array_fill(0, count($options), 0);

foreach ($raw_rows as $r) {
    if (!is_array($r)) {
        continue;
    }
    $label = trim((string) ($r['label'] ?? ''));
    $vals  = isset($r['values']) && is_array($r['values']) ? $r['values'] : [];
    if ($label === '') {
        continue;
    }
    $clean_vals = [];
    foreach ($options as $c_idx => $opt) {
        $raw_v = isset($vals[$c_idx]) ? trim((string) $vals[$c_idx]) : '';
        if ($raw_v !== '' && is_numeric($raw_v)) {
            $num = (float) $raw_v;
            if ($num >= 0 && $num <= 10) {
                $totals[$c_idx] += $num;
                $scored[$c_idx]++;
            }
        }
        $clean_vals[] = $raw_v !== '' ? $raw_v : '—';
    }
    $rows[] = ['label' => $label, 'values' => $clean_vals];
}

$has_scores = max($scored) > 0;
$max_score  = max($scored) * 10;

$raw_picks = !empty($attributes['picks']) && is_array($attributes['picks']) ? $attributes['picks'] : [];
$picks     = [];
foreach ($raw_picks as $pk) {
    if (!is_array($pk)) {
        continue;
    }
    $sc = trim((string) ($pk['scenario'] ?? ''));
    $ch = trim((string) ($pk['choice'] ?? ''));
    if ($sc === '' && $ch === '') {
        continue;
    }
    $picks[] = ['scenario' => $sc, 'choice' => $ch];
}

$surface     = isset($attributes['surface']) && in_array((string) $attributes['surface'], ['default', 'alt', 'ink'], true) ? (string) $attributes['surface'] : 'default';
$eyebrow     = isset($attributes['eyebrow']) ? trim((string) $attributes['eyebrow']) : '';
$title       = isset($attributes['title']) ? trim((string) $attributes['title']) : '';
$picks_title = !empty($attributes['picksTitle']) ? trim((string) $attributes['picksTitle']) : __('Nên chọn gì khi…', 'laca');

$classes = ['ed-section', 'block-compare-table'];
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

$fmt_num = static function (float $n): string {
    $r = round($n, 1);
    return floor($r) === $r ? (string) (int) $r : (string) $r;
};
?>
<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>">
    <div class="ed-wrap">
        <?php if ($eyebrow !== '' || $title !== '') : ?>
            <div class="compare-tbl__head">
                <?php if ($eyebrow !== '') : ?>
                    <p class="ed-eyebrow compare-tbl__eyebrow"><?php echo esc_html($eyebrow); ?></p>
                <?php endif; ?>
                <?php if ($title !== '') : ?>
                    <h2 class="ed-h2 compare-tbl__title"><?php echo esc_html($title); ?></h2>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="compare-tbl__desktop">
            <table class="compare-tbl__table">
                <thead>
                    <tr>
                        <th scope="col"><?php esc_html_e('Tiêu chí', 'laca'); ?></th>
                        <?php foreach ($options as $opt) : ?>
                            <th scope="col" class="<?php echo $opt['recommended'] ? 'is-recommended' : ''; ?>">
                                <?php if ($opt['imageId'] > 0 && function_exists('getResponsiveImage')) : ?>
                                    <span class="compare-tbl__thumb">
                                        <?php echo getResponsiveImage($opt['imageId'], 'thumbnail', ['alt' => $opt['name'], 'loading' => 'lazy', 'decoding' => 'async']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                    </span>
                                <?php elseif ($opt['imageUrl'] !== '') : ?>
                                    <span class="compare-tbl__thumb">
                                        <img src="<?php echo esc_url($opt['imageUrl']); ?>" alt="<?php echo esc_attr($opt['name']); ?>" loading="lazy" decoding="async" />
                                    </span>
                                <?php endif; ?>
                                <span class="compare-tbl__opt-name"><?php echo esc_html($opt['name']); ?></span>
                                <?php if ($opt['recommended']) : ?>
                                    <span class="compare-tbl__badge"><?php esc_html_e('Khuyên dùng', 'laca'); ?></span>
                                <?php endif; ?>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r) : ?>
                        <tr>
                            <th scope="row"><?php echo esc_html($r['label']); ?></th>
                            <?php foreach ($r['values'] as $c_idx => $v) : ?>
                                <td class="<?php echo !empty($options[$c_idx]['recommended']) ? 'is-recommended' : ''; ?>">
                                    <?php
                                    if (is_numeric($v) && (float) $v >= 0 && (float) $v <= 10) {
                                        echo '<strong class="compare-tbl__score">' . esc_html($v) . '/10</strong>';
                                    } else {
                                        echo esc_html($v);
                                    }
                                    ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <?php if ($has_scores) : ?>
                    <tfoot>
                        <tr class="compare-tbl__total-row">
                            <th scope="row"><?php esc_html_e('Tổng điểm', 'laca'); ?></th>
                            <?php foreach ($options as $c_idx => $opt) : ?>
                                <td class="<?php echo $opt['recommended'] ? 'is-recommended' : ''; ?>">
                                    <strong><?php echo esc_html($fmt_num($totals[$c_idx]) . '/' . $max_score); ?></strong>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        </div>

        <div class="compare-tbl__mobile">
            <?php foreach ($options as $c_idx => $opt) : ?>
                <article class="compare-tbl__card<?php echo $opt['recommended'] ? ' is-recommended' : ''; ?>">
                    <header class="compare-tbl__card-head">
                        <h3 class="ed-h3 compare-tbl__card-title"><?php echo esc_html($opt['name']); ?></h3>
                        <?php if ($opt['recommended']) : ?>
                            <span class="compare-tbl__badge"><?php esc_html_e('Khuyên dùng', 'laca'); ?></span>
                        <?php endif; ?>
                    </header>
                    <?php if ($has_scores) : ?>
                        <p class="compare-tbl__card-total">
                            <span class="ed-meta"><?php esc_html_e('Tổng điểm', 'laca'); ?></span>
                            <strong><?php echo esc_html($fmt_num($totals[$c_idx]) . '/' . $max_score); ?></strong>
                        </p>
                    <?php endif; ?>
                    <dl class="compare-tbl__card-list">
                        <?php foreach ($rows as $r) : ?>
                            <div class="compare-tbl__card-row">
                                <dt><?php echo esc_html($r['label']); ?></dt>
                                <dd><?php echo esc_html($r['values'][$c_idx] ?? '—'); ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($picks)) : ?>
            <div class="compare-tbl__picks">
                <h3 class="ed-h3 compare-tbl__picks-title"><?php echo esc_html($picks_title); ?></h3>
                <ul class="compare-tbl__picks-list">
                    <?php foreach ($picks as $pk) : ?>
                        <li class="compare-tbl__pick">
                            <span class="compare-tbl__pick-scenario"><?php echo esc_html($pk['scenario']); ?></span>
                            <strong class="compare-tbl__pick-choice"><?php echo esc_html($pk['choice']); ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</section>
