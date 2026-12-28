<?php
/**
 * App Layout: layouts/app.php
 *
 * Single Snippet Template (HUB-IDEAS-38 B2).
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

the_post();
$post_id     = (int) get_the_ID();
$archive_url = (string) get_post_type_archive_link('snippet');
$tags        = get_the_terms($post_id, 'snippet_tag');
$lang        = trim((string) get_post_meta($post_id, '_snippet_language', true));
$runtime     = trim((string) get_post_meta($post_id, '_snippet_runtime', true));
$excerpt     = trim(wp_strip_all_tags((string) get_the_excerpt($post_id)));
$bc_html     = function_exists('laca_seo_get_breadcrumbs') ? trim((string) laca_seo_get_breadcrumbs()) : '';
?>
<article
    class="ed-single-snippet"
    data-snippet-copy-root
    data-copy-label="<?php esc_attr_e('Copy', 'laca'); ?>"
    data-copied-label="<?php esc_attr_e('Đã copy', 'laca'); ?>"
    data-copy-aria="<?php esc_attr_e('Sao chép đoạn mã', 'laca'); ?>"
>
    <header class="ed-single-snippet__hero">
        <div class="ed-wrap">
            <div class="ed-reading-col">
                <?php if ($bc_html !== '') : ?>
                    <div class="ed-single-snippet__bc ed-meta"><?php echo wp_kses_post($bc_html); ?></div>
                <?php endif; ?>

                <div class="ed-single-snippet__meta ed-meta">
                    <?php if ($lang !== '') : ?><span><?php echo esc_html($lang); ?></span><?php endif; ?>
                    <?php if ($runtime !== '') : ?>
                        <?php if ($lang !== '') : ?><span aria-hidden="true"> · </span><?php endif; ?>
                        <span><?php echo esc_html($runtime); ?></span>
                    <?php endif; ?>
                    <?php if (is_array($tags) && !empty($tags)) : ?>
                        <span aria-hidden="true"> · </span>
                        <span><?php echo esc_html(implode(', ', wp_list_pluck($tags, 'name'))); ?></span>
                    <?php endif; ?>
                </div>

                <h1 class="ed-h1 ed-single-snippet__title"><?php the_title(); ?></h1>

                <?php if ($excerpt !== '') : ?>
                    <p class="ed-lead ed-single-snippet__lead"><?php echo esc_html($excerpt); ?></p>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <div class="ed-wrap">
        <div class="ed-reading-col ed-single-snippet__body post-body">
            <?php theContent(); ?>

            <p class="ed-single-snippet__back">
                <a class="ed-link" href="<?php echo esc_url($archive_url); ?>">
                    <?php esc_html_e('← Xem tất cả Snippets', 'laca'); ?>
                </a>
            </p>
        </div>
    </div>
</article>

<script>
(function () {
    var root = document.querySelector('[data-snippet-copy-root]');
    if (!root) return;
    var copyLabel = root.dataset.copyLabel || 'Copy';
    var copiedLabel = root.dataset.copiedLabel || 'Copied';
    var copyAria = root.dataset.copyAria || copyLabel;

    function fallbackCopy(text) {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); } catch (e) {}
        document.body.removeChild(ta);
    }

    root.querySelectorAll('pre > code').forEach(function (code) {
        var pre = code.parentElement;
        if (!pre || pre.querySelector('.ed-snippet-copy-btn')) return;
        pre.classList.add('ed-snippet-pre');
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ed-snippet-copy-btn';
        btn.textContent = copyLabel;
        btn.setAttribute('aria-label', copyAria);
        btn.addEventListener('click', function () {
            var txt = code.innerText || code.textContent || '';
            var done = function () {
                btn.textContent = copiedLabel;
                btn.classList.add('is-copied');
                setTimeout(function () {
                    btn.textContent = copyLabel;
                    btn.classList.remove('is-copied');
                }, 1800);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(txt).then(done).catch(function () {
                    fallbackCopy(txt);
                    done();
                });
            } else {
                fallbackCopy(txt);
                done();
            }
        });
        pre.appendChild(btn);
    });
})();
</script>
