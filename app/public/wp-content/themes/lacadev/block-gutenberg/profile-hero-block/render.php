<?php
/**
 * Editorial Profile Hero Block Render Template.
 *
 * Centered portfolio intro: circular ~96px portrait, eyebrow, 2-line H1,
 * 1-sentence lead, quick actions (Copy email, Zalo, Download PDF), and
 * optional availability note. Flat editorial surface (no rounded box).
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

$portrait_id  = isset($attributes['portraitId']) ? absint($attributes['portraitId']) : 0;
$portrait_url = isset($attributes['portraitUrl']) ? trim((string) $attributes['portraitUrl']) : '';
if ($portrait_id <= 0 && $portrait_url === '' && wp_attachment_is_image(102)) {
    $portrait_id = 102;
}

$eyebrow = isset($attributes['eyebrow']) ? trim((string) $attributes['eyebrow']) : '';
$title   = isset($attributes['title']) ? trim((string) $attributes['title']) : '';
$lead    = isset($attributes['lead']) ? trim((string) $attributes['lead']) : '';
$note    = isset($attributes['availabilityNote']) ? trim((string) $attributes['availabilityNote']) : '';

$show_copy_email  = !isset($attributes['showCopyEmail']) || (bool) $attributes['showCopyEmail'];
$copy_email_label = !empty($attributes['copyEmailLabel'])
    ? trim((string) $attributes['copyEmailLabel'])
    : __('Copy email', 'laca');

$show_zalo  = !isset($attributes['showZalo']) || (bool) $attributes['showZalo'];
$zalo_label = !empty($attributes['zaloLabel'])
    ? trim((string) $attributes['zaloLabel'])
    : __('Nhắn Zalo', 'laca');

$pdf_id    = isset($attributes['pdfId']) ? absint($attributes['pdfId']) : 0;
$pdf_url   = $pdf_id > 0 ? (string) wp_get_attachment_url($pdf_id) : trim((string) ($attributes['pdfUrl'] ?? ''));
$pdf_label = !empty($attributes['pdfLabel'])
    ? trim((string) $attributes['pdfLabel'])
    : __('Tải hồ sơ PDF', 'laca');

$default_lang = function_exists('pll_default_language') ? (string) pll_default_language('slug') : '';

$read_option = static function (string $key) use ($default_lang): string {
    $val = '';
    if (function_exists('getOption')) {
        $val = trim((string) getOption($key));
    }
    $fallback_keys = $default_lang !== '' ? [$key . $default_lang, $key] : [$key];
    foreach ($fallback_keys as $fkey) {
        if ($val !== '') {
            break;
        }
        if (class_exists(\App\Helpers\ThemeOptionsCache::class)) {
            $val = trim((string) \App\Helpers\ThemeOptionsCache::get($fkey));
        }
        if ($val === '' && function_exists('carbon_get_theme_option')) {
            $val = trim((string) carbon_get_theme_option($fkey));
        }
        if ($val === '') {
            $raw_opt = get_option('_' . $fkey, '');
            if (is_scalar($raw_opt)) {
                $val = trim((string) $raw_opt);
            }
        }
    }
    return $val;
};

$email = '';
if ($show_copy_email) {
    $raw_email = $read_option('email');
    if ($raw_email !== '' && is_email($raw_email)) {
        $email = $raw_email;
    }
}

$zalo_href = '';
if ($show_zalo) {
    $raw_zalo = $read_option('zalo');
    if ($raw_zalo === '') {
        $raw_zalo = $read_option('phone_number');
    }
    if ($raw_zalo !== '') {
        if (preg_match('#^https?://#i', $raw_zalo)) {
            $zalo_href = $raw_zalo;
        } else {
            $digits = preg_replace('/[^0-9]/', '', $raw_zalo);
            if ($digits !== '') {
                $zalo_href = 'https://zalo.me/' . $digits;
            }
        }
    }
}

$has_actions = ($email !== '') || ($zalo_href !== '') || ($pdf_url !== '');

$classes = ['ed-section', 'block-profile-hero'];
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

<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>">
    <div class="ed-wrap">
        <div class="profile-hero__inner">
            <?php if ($portrait_id > 0) : ?>
                <div class="profile-hero__portrait">
                    <?php
                    echo wp_get_attachment_image($portrait_id, 'thumbnail', false, [
                        'loading'       => 'eager',
                        'fetchpriority' => 'high',
                        'decoding'      => 'async',
                        'alt'           => $eyebrow !== '' ? $eyebrow : get_bloginfo('name'),
                    ]);
                    ?>
                </div>
            <?php elseif ($portrait_url !== '') : ?>
                <div class="profile-hero__portrait">
                    <img
                        src="<?php echo esc_url($portrait_url); ?>"
                        width="96"
                        height="96"
                        loading="eager"
                        fetchpriority="high"
                        decoding="async"
                        alt="<?php echo esc_attr($eyebrow !== '' ? $eyebrow : get_bloginfo('name')); ?>"
                    >
                </div>
            <?php endif; ?>

            <?php if ($eyebrow !== '') : ?>
                <p class="profile-hero__eyebrow ed-eyebrow"><?php echo esc_html($eyebrow); ?></p>
            <?php endif; ?>

            <?php if ($title !== '') : ?>
                <h1 class="profile-hero__title ed-h1"><?php echo wp_kses($title, ['br' => []]); ?></h1>
            <?php endif; ?>

            <?php if ($lead !== '') : ?>
                <p class="profile-hero__lead ed-lead"><?php echo esc_html($lead); ?></p>
            <?php endif; ?>

            <?php if ($has_actions) : ?>
                <div class="profile-hero__actions">
                    <?php if ($email !== '') : ?>
                        <a
                            href="<?php echo esc_url('mailto:' . $email); ?>"
                            class="ed-btn ed-btn--secondary profile-hero__copy-email"
                            data-copy-email="<?php echo esc_attr($email); ?>"
                            data-default-text="<?php echo esc_attr($copy_email_label); ?>"
                            data-copied-text="<?php esc_attr_e('Đã copy', 'laca'); ?>"
                        >
                            <?php echo esc_html($copy_email_label); ?>
                        </a>
                    <?php endif; ?>

                    <?php if ($zalo_href !== '') : ?>
                        <a
                            href="<?php echo esc_url($zalo_href); ?>"
                            class="ed-btn ed-btn--secondary"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <?php echo esc_html($zalo_label); ?>
                        </a>
                    <?php endif; ?>

                    <?php if ($pdf_url !== '') : ?>
                        <a
                            href="<?php echo esc_url($pdf_url); ?>"
                            class="ed-btn ed-btn--ghost"
                            target="_blank"
                            rel="noopener noreferrer"
                            download
                        >
                            <?php echo esc_html($pdf_label); ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($note !== '') : ?>
                <p class="profile-hero__note ed-caption"><?php echo esc_html($note); ?></p>
            <?php endif; ?>
        </div>
    </div>
</section>
