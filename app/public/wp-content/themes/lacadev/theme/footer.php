<?php

/**
 * Theme footer partial.
 *
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package WPEmergeTheme
 */
?>

        </main>

<!-- footer -->
<?php
$contact_url = function_exists('laca_ed_contact_url') ? laca_ed_contact_url() : '';
$logo_data   = function_exists('laca_ed_logo_data') ? laca_ed_logo_data() : ['light_url' => '', 'dark_url' => '', 'width' => 130, 'height' => 44];
$site_name   = get_bloginfo('name');
$site_desc   = trim((string) get_bloginfo('description'));
if ($site_desc === '') {
    $site_desc = __('Thiết kế & lập trình WordPress tinh gọn, tối ưu SEO — cùng ghi chép nghề và nhật ký hành trình.', 'laca');
}
?>
<footer class="site-footer">
    <div class="ed-wrap">
        <?php if ($contact_url !== '') : ?>
            <div class="footer-cta">
                <p class="cta-label"><?php esc_html_e('HÃY CÙNG NHAU LA CÀ VÀ', 'laca'); ?></p>
                <a href="<?php echo esc_url($contact_url); ?>" class="cta-main-link"><?php esc_html_e('viết nên hành trình mới', 'laca'); ?></a>
            </div>
        <?php endif; ?>

        <div class="footer-grid">
            <div class="footer-col footer-col--brand">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="footer-brand__link" aria-label="<?php echo esc_attr($site_name); ?>">
                    <?php if (!empty($logo_data['dark_url'])) : ?>
                        <img
                            src="<?php echo esc_url($logo_data['dark_url']); ?>"
                            class="footer-brand__logo"
                            width="<?php echo esc_attr((string) $logo_data['width']); ?>"
                            height="<?php echo esc_attr((string) $logo_data['height']); ?>"
                            loading="lazy"
                            decoding="async"
                            alt="<?php echo esc_attr($site_name); ?>"
                        >
                    <?php else : ?>
                        <span class="footer-brand__name"><?php echo esc_html($site_name); ?></span>
                    <?php endif; ?>
                </a>
                <p class="footer-brand__desc"><?php echo esc_html($site_desc); ?></p>
            </div>

            <div class="footer-col">
                <h2 class="footer-title"><?php esc_html_e('Điểm dừng', 'laca'); ?></h2>
                <nav class="footer-nav" aria-label="<?php esc_attr_e('Menu chân trang', 'laca'); ?>">
                    <?php
                    wp_nav_menu([
                        'menu'           => 'footer-menu',
                        'theme_location' => 'footer-menu',
                        'container'      => false,
                        'fallback_cb'    => false,
                        'menu_class'     => 'footer-links',
                    ]);
                    ?>
                </nav>
            </div>

            <div class="footer-col">
                <h2 class="footer-title"><?php esc_html_e('Ping tôi', 'laca'); ?></h2>
                <?php
                $phone = getOption('phone_number');
                $email = getOption('email');
                ?>
                <div class="footer-content">
                    <?php if ($phone) : ?>
                        <p><a href="tel:<?php echo esc_attr(str_replace(['.', ' '], '', $phone)); ?>"><?php echo esc_html($phone); ?></a></p>
                    <?php endif; ?>
                    <?php if ($email) : ?>
                        <p><a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a></p>
                    <?php endif; ?>
                    <?php if ($contact_url !== '') : ?>
                        <p><a href="<?php echo esc_url($contact_url); ?>"><?php esc_html_e('Gửi yêu cầu dự án', 'laca'); ?></a></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="footer-col">
                <h2 class="footer-title"><?php esc_html_e('Gặp tôi tại', 'laca'); ?></h2>
                <?php
                $socials = [
                    'facebook'  => 'Facebook',
                    'linkedin'  => 'LinkedIn',
                    'instagram' => 'Instagram',
                    'tiktok'    => 'TikTok',
                    'youtube'   => 'YouTube',
                ];
                ?>
                <div class="footer-socials">
                    <?php foreach ($socials as $key => $label) :
                        $url = getOption($key);
                        if ($url) : ?>
                            <a href="<?php echo esc_url($url); ?>" target="_blank" rel="nofollow noopener" class="social-link"><?php echo esc_html($label); ?></a>
                        <?php endif;
                    endforeach; ?>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <div class="footer-copyright">
                &copy; <?php echo esc_html(date_i18n('Y')); ?> <?php echo esc_html($site_name); ?>. <?php esc_html_e('Bảo lưu mọi quyền.', 'laca'); ?>
            </div>
            <div class="footer-legal">
                <?php
                $privacy_policy_url = getOption('privacy_policy_url');
                if (!$privacy_policy_url) {
                    $privacy_policy_url = get_privacy_policy_url();
                }

                $terms_of_use_url = getOption('terms_of_use_url');
                if (!$terms_of_use_url) {
                    $terms_page = get_page_by_path('terms-of-use');
                    if (!$terms_page) {
                        $terms_page = get_page_by_path('dieu-khoan-su-dung');
                    }
                    if ($terms_page instanceof WP_Post) {
                        $terms_of_use_url = get_permalink($terms_page->ID);
                    }
                }
                ?>
                <?php if ($privacy_policy_url) : ?>
                    <a href="<?php echo esc_url($privacy_policy_url); ?>"><?php esc_html_e('Chính sách bảo mật', 'laca'); ?></a>
                <?php endif; ?>
                <?php if ($terms_of_use_url) : ?>
                    <a href="<?php echo esc_url($terms_of_use_url); ?>"><?php esc_html_e('Điều khoản sử dụng', 'laca'); ?></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</footer>
<!-- footer end -->

</div>
<!-- container-wrapper end -->


<?php wp_footer(); ?>
</body>

</html>