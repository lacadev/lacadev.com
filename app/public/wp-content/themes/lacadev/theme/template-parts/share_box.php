<?php
/**
 * Unified Editorial Share Box (borderless 18px icons, 40×40 touch area + Copy link).
 *
 * Used inside `.ed-post-end` on single posts and standalone on service/template singles.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

use SocialLinks\Page;

$permalink = (string) get_the_permalink();
$page      = new Page([
    'url'   => $permalink,
    'title' => get_the_title(),
    'text'  => get_the_excerpt(),
    'image' => (has_post_thumbnail() ? get_the_post_thumbnail_url(null, 'full') : ''),
]);

$fb_app_id = '';
if (class_exists(\App\Features\LacaSeo\Settings::class)) {
    $fb_app_id = trim((string) \App\Features\LacaSeo\Settings::get('titles.facebook_app_id', ''));
}
$messenger_url = $fb_app_id !== ''
    ? add_query_arg([
        'link'         => $permalink,
        'app_id'       => $fb_app_id,
        'redirect_uri' => $permalink,
    ], 'https://www.facebook.com/dialog/send')
    : '';
?>
<div class="ed-share share-post-clean">
    <span class="ed-share__label share-label ed-caption"><?php esc_html_e('Chia sẻ', 'laca'); ?></span>
    <ul class="ed-share__list social-share-links">
        <li class="ed-share__item facebook">
            <a
                class="ed-share__btn"
                href="<?php echo esc_url($page->facebook->shareUrl); ?>"
                target="_blank"
                rel="noopener noreferrer"
                data-share-popup="1"
                aria-label="<?php esc_attr_e('Chia sẻ lên Facebook', 'laca'); ?>"
            >
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12 2C6.477 2 2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.879V14.89h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.989C18.343 21.129 22 16.99 22 12c0-5.523-4.477-10-10-10z"/></svg>
            </a>
        </li>
        <li class="ed-share__item twitter">
            <a
                class="ed-share__btn"
                href="<?php echo esc_url($page->twitter->shareUrl); ?>"
                target="_blank"
                rel="noopener noreferrer"
                data-share-popup="1"
                aria-label="<?php esc_attr_e('Chia sẻ lên X (Twitter)', 'laca'); ?>"
            >
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
            </a>
        </li>
        <li class="ed-share__item linkedin">
            <a
                class="ed-share__btn"
                href="<?php echo esc_url($page->linkedin->shareUrl); ?>"
                target="_blank"
                rel="noopener noreferrer"
                data-share-popup="1"
                aria-label="<?php esc_attr_e('Chia sẻ lên LinkedIn', 'laca'); ?>"
            >
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>
            </a>
        </li>
        <?php if ($messenger_url !== '') : ?>
            <li class="ed-share__item messenger">
                <a
                    class="ed-share__btn"
                    href="<?php echo esc_url($messenger_url); ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    data-share-popup="1"
                    aria-label="<?php esc_attr_e('Chia sẻ qua Messenger', 'laca'); ?>"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12 2C6.477 2 2 6.145 2 11.243c0 2.91 1.448 5.507 3.713 7.207V22l3.4-1.868c.907.251 1.873.386 2.887.386 5.523 0 10-4.145 10-9.275C22 6.145 17.523 2 12 2zm1.005 12.487-2.548-2.717-4.97 2.717 5.468-5.804 2.61 2.717 4.908-2.717-5.468 5.804z"/></svg>
                </a>
            </li>
        <?php endif; ?>
        <li class="ed-share__item ed-share__item--copy">
            <button
                type="button"
                class="ed-share__btn ed-share__copy"
                data-copy-url="<?php echo esc_url($permalink); ?>"
                data-copied-text="<?php esc_attr_e('Đã sao chép liên kết', 'laca'); ?>"
                aria-label="<?php esc_attr_e('Sao chép liên kết', 'laca'); ?>"
            >
                <svg class="ed-share__icon-link" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                <svg class="ed-share__icon-check" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polyline points="20 6 9 17 4 12"/></svg>
            </button>
            <span class="screen-reader-text" role="status" aria-live="polite" data-copy-live></span>
        </li>
    </ul>
</div>
