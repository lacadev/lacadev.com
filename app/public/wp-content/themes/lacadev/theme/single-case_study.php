<?php
/**
 * App Layout: layouts/app.php
 *
 * Single Case Study template (Minimal Monochrome Editorial).
 * Order per HUB-CASE-10 spec:
 * 1. Breadcrumb
 * 2. Hero (services + year eyebrow, H1, outcome, info strip: client/industry, duration, year, site URL, stack)
 * 3. Wide featured image (fetchpriority=high)
 * 4. Metrics bar (1–4 cells with source)
 * 5. Gutenberg content (.ed-prose)
 * 6. Before / After comparison (only when both images exist)
 * 7. Client testimonial quote (only when both quote & name exist; NO Review schema)
 * 8. Project gallery (2-col responsive, lazy)
 * 9. CTA band ("Cần làm điều tương tự?")
 * 10. Related case studies ("Dự án khác", 2 items sharing primary service)
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$post_id = (int) get_the_ID();

if (post_password_required($post_id)) {
    $archive_url     = (string) get_post_type_archive_link('case_study');
    $protected_meta  = function_exists('laca_cs_meta') ? laca_cs_meta($post_id) : [];
    $protected_title = (string) get_the_title($post_id);
    if (!empty($protected_meta['anonymous']) && function_exists('laca_cs_scrub_client')) {
        $protected_title = laca_cs_scrub_client($protected_title, $protected_meta);
    }
    ?>
    <article class="ed-cs-single ed-cs-single--protected">
        <header class="ed-cs-hero">
            <div class="ed-wrap">
                <nav class="ed-cs-hero__breadcrumb ed-meta" aria-label="<?php esc_attr_e('Đường dẫn trang', 'laca'); ?>">
                    <a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Trang chủ', 'laca'); ?></a>
                    <span class="ed-cs-hero__bc-sep" aria-hidden="true">/</span>
                    <?php if ($archive_url !== '') : ?>
                        <a href="<?php echo esc_url($archive_url); ?>"><?php esc_html_e('Dự án tiêu biểu', 'laca'); ?></a>
                        <span class="ed-cs-hero__bc-sep" aria-hidden="true">/</span>
                    <?php endif; ?>
                    <span aria-current="page"><?php echo esc_html($protected_title); ?></span>
                </nav>

                <h1 class="ed-cs-hero__title"><?php echo esc_html($protected_title); ?></h1>
            </div>
        </header>

        <div class="ed-cs-content">
            <div class="ed-wrap">
                <div class="ed-reading-col">
                    <div class="post-body ed-prose">
                        <?php echo get_the_password_form($post_id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress core password form ?>
                    </div>
                </div>
            </div>
        </div>
    </article>
    <?php
    return;
}

$meta    = function_exists('laca_cs_meta') ? laca_cs_meta($post_id) : [];
$svc_map = function_exists('laca_cs_services_map') ? laca_cs_services_map() : [];

$raw_title = (string) get_the_title($post_id);
$title     = function_exists('laca_cs_scrub_client') ? laca_cs_scrub_client($raw_title, $meta) : $raw_title;
$outcome   = !empty($meta['outcome'])
    ? (function_exists('laca_cs_scrub_client') ? laca_cs_scrub_client((string) $meta['outcome'], $meta) : (string) $meta['outcome'])
    : '';

// Build service tag names (cs_services fallback to cs_primary_service).
$service_ids = !empty($meta['services']) ? $meta['services'] : [];
if (empty($service_ids) && !empty($meta['primary_service'])) {
    $service_ids = [(int) $meta['primary_service']];
}
$service_names = [];
foreach ($service_ids as $sid) {
    if (isset($svc_map[$sid])) {
        $service_names[] = (string) $svc_map[$sid]['title'];
    }
}
$eyebrow_parts = array_filter([
    implode(' · ', $service_names),
    (string) ($meta['year'] ?? ''),
], static fn($v) => $v !== '');
$eyebrow_line = implode(' · ', $eyebrow_parts);

$client_display = function_exists('laca_cs_display_client') ? laca_cs_display_client($meta) : '';
$duration       = (string) ($meta['duration'] ?? '');
$year           = (string) ($meta['year'] ?? '');
$site_url       = empty($meta['anonymous']) ? (string) ($meta['url'] ?? '') : '';
$site_host      = $site_url !== '' ? (string) wp_parse_url($site_url, PHP_URL_HOST) : '';
$stack          = is_array($meta['stack'] ?? null) ? $meta['stack'] : [];
$metrics        = is_array($meta['metrics'] ?? null) ? $meta['metrics'] : [];

$thumb_id        = (int) get_post_thumbnail_id($post_id);
$before_id       = (int) ($meta['before_img'] ?? 0);
$after_id        = (int) ($meta['after_img'] ?? 0);
$quote_avatar_id = (int) ($meta['quote_avatar'] ?? 0);
$raw_gallery_ids = is_array($meta['gallery'] ?? null) ? $meta['gallery'] : [];

// Batch-prime attachment caches for before/after, avatar, and gallery in 1 call before image checks.
$attach_to_prime = array_values(array_unique(array_filter(array_merge(
    [$thumb_id, $before_id, $after_id, $quote_avatar_id],
    $raw_gallery_ids
))));
if (!empty($attach_to_prime)) {
    _prime_post_caches($attach_to_prime, false, true);
}

$has_ba     = ($before_id > 0 && $after_id > 0 && wp_attachment_is_image($before_id) && wp_attachment_is_image($after_id));
$quote_text = !empty($meta['quote'])
    ? (function_exists('laca_cs_scrub_client') ? laca_cs_scrub_client((string) $meta['quote'], $meta) : (string) $meta['quote'])
    : '';
$quote_name = !empty($meta['quote_name'])
    ? (function_exists('laca_cs_scrub_client') ? laca_cs_scrub_client((string) $meta['quote_name'], $meta) : (string) $meta['quote_name'])
    : '';
$quote_role = !empty($meta['quote_role'])
    ? (function_exists('laca_cs_scrub_client') ? laca_cs_scrub_client((string) $meta['quote_role'], $meta) : (string) $meta['quote_role'])
    : '';
$has_quote   = ($quote_text !== '' && $quote_name !== '');
$gallery_ids = array_values(array_filter(
    $raw_gallery_ids,
    static fn(int $aid): bool => $aid > 0 && wp_attachment_is_image($aid)
));

$primary_svc_id = (int) ($meta['primary_service'] ?? 0);
$primary_svc    = ($primary_svc_id > 0 && isset($svc_map[$primary_svc_id])) ? $svc_map[$primary_svc_id] : null;
$related_posts  = function_exists('laca_cs_related') ? laca_cs_related($post_id, $primary_svc_id, 2) : [];

$archive_url = (string) get_post_type_archive_link('case_study');
$bc_html     = function_exists('laca_seo_get_breadcrumbs') ? trim((string) laca_seo_get_breadcrumbs()) : '';
if ($bc_html !== '') {
    $bc_html = wp_kses_post($bc_html);
    if (function_exists('laca_cs_scrub_client_html') && !empty($meta['anonymous'])) {
        $bc_html = laca_cs_scrub_client_html($bc_html, $meta);
    }
}

$contact_url = '';
$contact_pages = get_pages([
    'meta_key'   => '_wp_page_template',
    'meta_value' => 'page_templates/template-contact.php',
    'number'     => 1,
]);
if (!empty($contact_pages) && $contact_pages[0] instanceof \WP_Post) {
    $contact_url = (string) get_permalink((int) $contact_pages[0]->ID);
}
if ($contact_url === '') {
    $contact_url = home_url('/lien-he/');
}

ob_start();
theContent();
$body_html = (string) ob_get_clean();
if (function_exists('laca_cs_scrub_client_html') && !empty($meta['anonymous'])) {
    $body_html = laca_cs_scrub_client_html($body_html, $meta);
}
?>

<article class="ed-cs-single">
    <header class="ed-cs-hero">
        <div class="ed-wrap">
            <?php if ($bc_html !== '') : ?>
                <div class="ed-cs-hero__breadcrumb ed-meta">
                    <?php echo $bc_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized with wp_kses_post + laca_cs_scrub_client_html ?>
                </div>
            <?php else : ?>
                <nav class="ed-cs-hero__breadcrumb ed-meta" aria-label="<?php esc_attr_e('Đường dẫn trang', 'laca'); ?>">
                    <a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Trang chủ', 'laca'); ?></a>
                    <span class="ed-cs-hero__bc-sep" aria-hidden="true">/</span>
                    <?php if ($archive_url !== '') : ?>
                        <a href="<?php echo esc_url($archive_url); ?>"><?php esc_html_e('Dự án tiêu biểu', 'laca'); ?></a>
                        <span class="ed-cs-hero__bc-sep" aria-hidden="true">/</span>
                    <?php endif; ?>
                    <span aria-current="page"><?php echo esc_html($title); ?></span>
                </nav>
            <?php endif; ?>

            <?php if ($eyebrow_line !== '') : ?>
                <p class="ed-cs-hero__eyebrow ed-eyebrow"><?php echo esc_html($eyebrow_line); ?></p>
            <?php endif; ?>

            <h1 class="ed-cs-hero__title"><?php echo esc_html($title); ?></h1>

            <?php if ($outcome !== '') : ?>
                <p class="ed-cs-hero__outcome"><?php echo esc_html($outcome); ?></p>
            <?php endif; ?>

            <?php if ($client_display !== '' || $duration !== '' || $year !== '' || $site_url !== '') : ?>
                <dl class="ed-cs-meta">
                    <?php if ($client_display !== '') : ?>
                        <div class="ed-cs-meta__item">
                            <dt class="ed-cs-meta__label">
                                <?php echo !empty($meta['anonymous']) ? esc_html__('Lĩnh vực', 'laca') : esc_html__('Khách hàng', 'laca'); ?>
                            </dt>
                            <dd class="ed-cs-meta__val"><?php echo esc_html($client_display); ?></dd>
                        </div>
                    <?php endif; ?>

                    <?php if ($duration !== '') : ?>
                        <div class="ed-cs-meta__item">
                            <dt class="ed-cs-meta__label"><?php esc_html_e('Thời gian', 'laca'); ?></dt>
                            <dd class="ed-cs-meta__val"><?php echo esc_html($duration); ?></dd>
                        </div>
                    <?php endif; ?>

                    <?php if ($year !== '') : ?>
                        <div class="ed-cs-meta__item">
                            <dt class="ed-cs-meta__label"><?php esc_html_e('Năm', 'laca'); ?></dt>
                            <dd class="ed-cs-meta__val"><?php echo esc_html($year); ?></dd>
                        </div>
                    <?php endif; ?>

                    <?php if ($site_url !== '') : ?>
                        <div class="ed-cs-meta__item ed-cs-meta__item--url">
                            <dt class="ed-cs-meta__label"><?php esc_html_e('Website', 'laca'); ?></dt>
                            <dd class="ed-cs-meta__val">
                                <a class="ed-cs-meta__link" href="<?php echo esc_url($site_url); ?>" target="_blank" rel="noopener"><?php echo esc_html($site_host !== '' ? $site_host : $site_url); ?><span class="ed-cs-meta__ext" aria-hidden="true">&nbsp;↗</span></a>
                            </dd>
                        </div>
                    <?php endif; ?>
                </dl>
            <?php endif; ?>

            <?php if (!empty($stack)) : ?>
                <ul class="ed-cs-stack" aria-label="<?php esc_attr_e('Công nghệ sử dụng', 'laca'); ?>">
                    <?php foreach ($stack as $tech) :
                        $tech_disp = function_exists('laca_cs_scrub_client') ? laca_cs_scrub_client((string) $tech, $meta) : (string) $tech;
                        ?>
                        <li class="ed-cs-stack__item"><?php echo esc_html($tech_disp); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($thumb_id > 0 && function_exists('getResponsivePostThumbnail')) : ?>
        <div class="ed-cs-cover">
            <div class="ed-wrap">
                <div class="ed-media ed-media--16x9 ed-cs-cover__media">
                    <?php
                    echo getResponsivePostThumbnail($post_id, 'large', [
                        'alt'           => $title,
                        'fetchpriority' => 'high',
                        'loading'       => 'eager',
                        'decoding'      => 'async',
                    ]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in getResponsiveImage
                    ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($metrics)) : ?>
        <section class="ed-cs-metrics" aria-label="<?php esc_attr_e('Kết quả đo được', 'laca'); ?>">
            <div class="ed-wrap">
                <div class="ed-cs-metrics__grid ed-cs-metrics__grid--<?php echo esc_attr((string) count($metrics)); ?>">
                    <?php foreach ($metrics as $m) :
                        $m_before   = function_exists('laca_cs_scrub_client') ? laca_cs_scrub_client((string) $m['before'], $meta) : (string) $m['before'];
                        $m_after    = function_exists('laca_cs_scrub_client') ? laca_cs_scrub_client((string) $m['after'], $meta) : (string) $m['after'];
                        $m_unit     = function_exists('laca_cs_scrub_client') ? laca_cs_scrub_client((string) $m['unit'], $meta) : (string) $m['unit'];
                        $m_label    = function_exists('laca_cs_scrub_client') ? laca_cs_scrub_client((string) $m['label'], $meta) : (string) $m['label'];
                        $m_source   = function_exists('laca_cs_scrub_client') ? laca_cs_scrub_client((string) $m['source'], $meta) : (string) $m['source'];
                        $after_fmt  = laca_cs_format_metric_value($m_after, $m_unit);
                        $before_fmt = $m_before !== '' ? laca_cs_format_metric_value($m_before, $m_unit) : '';
                        ?>
                        <div class="ed-cs-metrics__card">
                            <div class="ed-cs-metrics__after"><?php echo esc_html($after_fmt); ?></div>
                            <?php if ($before_fmt !== '') : ?>
                                <div class="ed-cs-metrics__delta">
                                    <?php
                                    /* translators: 1: value before, 2: value after */
                                    echo esc_html(sprintf(__('%1$s → %2$s', 'laca'), $before_fmt, $after_fmt));
                                    ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($m_label !== '') : ?>
                                <div class="ed-cs-metrics__label"><?php echo esc_html($m_label); ?></div>
                            <?php endif; ?>
                            <div class="ed-cs-metrics__source"><?php echo esc_html($m_source); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if (trim($body_html) !== '') : ?>
        <div class="ed-cs-content">
            <div class="ed-wrap">
                <div class="ed-reading-col">
                    <div class="post-body ed-prose">
                        <?php echo $body_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered post content ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($has_ba) : ?>
        <section class="ed-cs-compare" aria-label="<?php esc_attr_e('So sánh trước và sau', 'laca'); ?>">
            <div class="ed-wrap">
                <div class="ed-cs-section-head">
                    <h2 class="ed-h2"><?php esc_html_e('Trước & Sau', 'laca'); ?></h2>
                </div>
                <div class="ed-cs-compare__grid">
                    <figure class="ed-cs-compare__item">
                        <div class="ed-media ed-media--16x10">
                            <?php
                            echo getResponsiveImage($before_id, 'desktop', [
                                'alt'      => __('Giao diện trước khi cải tiến', 'laca'),
                                'loading'  => 'lazy',
                                'decoding' => 'async',
                            ]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in getResponsiveImage
                            ?>
                        </div>
                        <figcaption class="ed-cs-compare__cap ed-eyebrow"><?php esc_html_e('Trước', 'laca'); ?></figcaption>
                    </figure>

                    <figure class="ed-cs-compare__item">
                        <div class="ed-media ed-media--16x10">
                            <?php
                            echo getResponsiveImage($after_id, 'desktop', [
                                'alt'      => __('Giao diện sau khi cải tiến', 'laca'),
                                'loading'  => 'lazy',
                                'decoding' => 'async',
                            ]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in getResponsiveImage
                            ?>
                        </div>
                        <figcaption class="ed-cs-compare__cap ed-eyebrow"><?php esc_html_e('Sau', 'laca'); ?></figcaption>
                    </figure>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($has_quote) :
        $avatar_initial = mb_strtoupper(mb_substr($quote_name, 0, 1));
        ?>
        <section class="ed-cs-quote" aria-label="<?php esc_attr_e('Lời nhận xét từ khách hàng', 'laca'); ?>">
            <div class="ed-wrap">
                <div class="ed-reading-col">
                    <figure class="ed-cs-quote__card">
                        <blockquote class="ed-cs-quote__text">
                            <p><?php echo esc_html($quote_text); ?></p>
                        </blockquote>
                        <figcaption class="ed-cs-quote__author">
                            <?php if ($quote_avatar_id > 0 && wp_attachment_is_image($quote_avatar_id)) : ?>
                                <span class="ed-cs-quote__avatar">
                                    <?php
                                    echo wp_get_attachment_image($quote_avatar_id, 'thumbnail', false, [
                                        'alt'      => $quote_name,
                                        'width'    => 48,
                                        'height'   => 48,
                                        'loading'  => 'lazy',
                                        'decoding' => 'async',
                                    ]);
                                    ?>
                                </span>
                            <?php else : ?>
                                <span class="ed-cs-quote__avatar ed-cs-quote__avatar--initial" aria-hidden="true">
                                    <?php echo esc_html($avatar_initial); ?>
                                </span>
                            <?php endif; ?>
                            <div class="ed-cs-quote__author-meta">
                                <span class="ed-cs-quote__name"><?php echo esc_html($quote_name); ?></span>
                                <?php if ($quote_role !== '') : ?>
                                    <span class="ed-cs-quote__role"><?php echo esc_html($quote_role); ?></span>
                                <?php endif; ?>
                            </div>
                        </figcaption>
                    </figure>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if (!empty($gallery_ids)) : ?>
        <section class="ed-cs-gallery" aria-label="<?php esc_attr_e('Hình ảnh dự án', 'laca'); ?>">
            <div class="ed-wrap">
                <div class="ed-cs-section-head">
                    <h2 class="ed-h2"><?php esc_html_e('Hình ảnh dự án', 'laca'); ?></h2>
                </div>
                <div class="ed-cs-gallery__grid">
                    <?php foreach ($gallery_ids as $gid) :
                        $g_alt = trim((string) get_post_meta($gid, '_wp_attachment_image_alt', true));
                        $g_cap = trim((string) wp_get_attachment_caption($gid));
                        if (function_exists('laca_cs_scrub_client') && !empty($meta['anonymous'])) {
                            $g_alt = laca_cs_scrub_client($g_alt, $meta);
                            $g_cap = laca_cs_scrub_client($g_cap, $meta);
                        }
                        $g_attr = [
                            'alt'      => $g_alt,
                            'loading'  => 'lazy',
                            'decoding' => 'async',
                        ];
                        if ($g_alt === '') {
                            $g_attr['data-decorative'] = '1';
                        }
                        ?>
                        <figure class="ed-cs-gallery__item">
                            <div class="ed-media ed-media--4x3">
                                <?php
                                echo getResponsiveImage($gid, 'tablet', $g_attr); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in getResponsiveImage
                                ?>
                            </div>
                            <?php if ($g_cap !== '') : ?>
                                <figcaption class="ed-cs-gallery__cap"><?php echo esc_html($g_cap); ?></figcaption>
                            <?php endif; ?>
                        </figure>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php
    $cta_attrs = [
        'title'       => __('Cần làm điều tương tự?', 'laca'),
        'description' => __('Chia sẻ mục tiêu và hiện trạng website của bạn để nhận đề xuất giải pháp cụ thể.', 'laca'),
        'primaryText' => __('Liên hệ tư vấn', 'laca'),
        'primaryUrl'  => $contact_url,
        'layout'      => 'stack',
    ];
    if (is_array($primary_svc) && !empty($primary_svc['url'])) {
        /* translators: %s: primary service title */
        $cta_attrs['secondaryText'] = sprintf(__('Xem dịch vụ %s', 'laca'), (string) $primary_svc['title']);
        $cta_attrs['secondaryUrl']  = (string) $primary_svc['url'];
    } else {
        $svc_archive = (string) get_post_type_archive_link('service');
        if ($svc_archive !== '') {
            $cta_attrs['secondaryText'] = __('Xem tất cả dịch vụ', 'laca');
            $cta_attrs['secondaryUrl']  = $svc_archive;
        }
    }

    echo render_block([
        'blockName'    => 'lacadev/cta-band-block',
        'attrs'        => $cta_attrs,
        'innerBlocks'  => [],
        'innerHTML'    => '',
        'innerContent' => [],
    ]);
    ?>

    <?php if (!empty($related_posts)) : ?>
        <section class="ed-cs-related" aria-label="<?php esc_attr_e('Dự án khác', 'laca'); ?>">
            <div class="ed-wrap">
                <div class="ed-cs-section-head">
                    <h2 class="ed-h2"><?php esc_html_e('Dự án khác', 'laca'); ?></h2>
                    <?php if ($archive_url !== '') : ?>
                        <a class="ed-link" href="<?php echo esc_url($archive_url); ?>">
                            <?php esc_html_e('Xem tất cả dự án →', 'laca'); ?>
                        </a>
                    <?php endif; ?>
                </div>

                <div class="ed-cs-grid">
                    <?php foreach ($related_posts as $rel) :
                        if (!$rel instanceof \WP_Post) {
                            continue;
                        }
                        echo laca_ed_post_card((int) $rel->ID, 'case-study', [
                            'heading_tag' => 'h3',
                            'image_size'  => 'tablet',
                        ]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper
                    endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>
</article>
