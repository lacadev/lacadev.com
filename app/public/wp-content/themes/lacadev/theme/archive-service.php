<?php
/**
 * App Layout: layouts/app.php
 *
 * Archive Service template (Minimal Monochrome Editorial — Style A: Large Numbered Rows).
 *
 * @link    https://codex.wordpress.org/Template_Hierarchy
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

global $wp_query;

$service_title = trim((string) getOption('service_page_title'));
if ($service_title === '') {
    $service_title = __('Dịch vụ', 'laca');
}

$service_desc = trim((string) getOption('service_page_description'));
if ($service_desc === '') {
    $service_desc = __('Ba việc mình làm tốt nhất — gọn, nhanh, dễ quản trị.', 'laca');
}

$bc_html    = function_exists('laca_seo_get_breadcrumbs') ? trim((string) laca_seo_get_breadcrumbs()) : '';
$paged      = max(1, (int) get_query_var('paged'));
$per_page   = max(1, (int) ($wp_query->query_vars['posts_per_page'] ?? get_option('posts_per_page', 10)));
$cs_counts  = function_exists('laca_cs_counts_by_service') ? laca_cs_counts_by_service() : [];
$cs_metrics = function_exists('laca_cs_headline_metrics_by_service') ? laca_cs_headline_metrics_by_service() : [];
?>

<div class="ed-service-archive archive-service">
    <header class="service-archive__hero">
        <div class="ed-wrap">
            <?php if ($bc_html !== '') : ?>
                <div class="service-archive__breadcrumb ed-meta">
                    <?php echo wp_kses_post($bc_html); ?>
                </div>
            <?php endif; ?>

            <h1 class="ed-h1 service-archive__title"><?php echo esc_html($service_title); ?></h1>

            <?php if ($service_desc !== '') : ?>
                <p class="service-archive__lead"><?php echo esc_html($service_desc); ?></p>
            <?php endif; ?>
        </div>
    </header>

    <section class="ed-section service-archive__section">
        <div class="ed-wrap">
            <?php if (have_posts()) :
                update_post_caches($GLOBALS['wp_query']->posts, 'service', true, true);
                $row_index = ($paged - 1) * $per_page;
            ?>
                <div class="service-archive__list">
                    <?php while (have_posts()) :
                        the_post();
                        $row_index++;
                        get_template_part('template-parts/loop-service-row', null, [
                            'index'      => $row_index,
                            'cs_counts'  => $cs_counts,
                            'cs_metrics' => $cs_metrics,
                        ]);
                    endwhile;
                    wp_reset_postdata(); ?>
                </div>

                <?php if (function_exists('laca_ed_pagination')) : ?>
                    <?php echo laca_ed_pagination($wp_query, $paged); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper ?>
                <?php endif; ?>
            <?php else : ?>
                <p class="ed-prose"><?php esc_html_e('Chưa có dịch vụ nào.', 'laca'); ?></p>
            <?php endif; ?>
        </div>
    </section>

    <?php
    $testimonial_html = render_block([
        'blockName'    => 'lacadev/testimonial-block',
        'attrs'        => [
            'mode'    => 'auto',
            'layout'  => 'grid',
            'count'   => 2,
            'surface' => 'alt',
        ],
        'innerBlocks'  => [],
        'innerHTML'    => '',
        'innerContent' => [],
    ]);
    if (trim($testimonial_html) !== '') {
        echo $testimonial_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered block markup
    }

    $logo_strip_html = render_block([
        'blockName'    => 'lacadev/logo-strip-block',
        'attrs'        => [],
        'innerBlocks'  => [],
        'innerHTML'    => '',
        'innerContent' => [],
    ]);
    if (trim($logo_strip_html) !== '') {
        echo $logo_strip_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered block markup
    }

    $process_html = render_block([
        'blockName'    => 'lacadev/process-block',
        'attrs'        => [
            'title'       => __('Cách mình làm', 'laca'),
            'description' => __('Quy trình gọn bốn bước — rõ đầu việc, rõ mốc thời gian và không phát sinh bất ngờ.', 'laca'),
            'steps'       => [
                [
                    'num'   => '01',
                    'title' => __('Lắng nghe', 'laca'),
                    'desc'  => __('Trao đổi mục tiêu, nội dung hiện có và những gì bạn thực sự cần từ website.', 'laca'),
                ],
                [
                    'num'   => '02',
                    'title' => __('Phác thảo', 'laca'),
                    'desc'  => __('Chốt cấu trúc trang, bố cục và phạm vi công việc bằng văn bản trước khi viết mã.', 'laca'),
                ],
                [
                    'num'   => '03',
                    'title' => __('Dựng & kiểm thử', 'laca'),
                    'desc'  => __('Lập trình theme gọn, kiểm tra tốc độ, SEO kỹ thuật và hiển thị trên điện thoại.', 'laca'),
                ],
                [
                    'num'   => '04',
                    'title' => __('Bàn giao & đồng hành', 'laca'),
                    'desc'  => __('Hướng dẫn tự cập nhật nội dung, theo dõi sau khi lên sóng và hỗ trợ khi cần mở rộng.', 'laca'),
                ],
            ],
        ],
        'innerBlocks'  => [],
        'innerHTML'    => '',
        'innerContent' => [],
    ]);
    if (trim($process_html) !== '') {
        echo $process_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered block markup
    }

    $cta_html = render_block([
        'blockName'    => 'lacadev/cta-band-block',
        'attrs'        => [],
        'innerBlocks'  => [],
        'innerHTML'    => '',
        'innerContent' => [],
    ]);
    if (trim($cta_html) !== '') {
        echo $cta_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered block markup
    }
    ?>
</div>
