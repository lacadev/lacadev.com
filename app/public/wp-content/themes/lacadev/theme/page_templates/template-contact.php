<?php
/**
 * Template Name: Contact Page
 *
 * App Layout: layouts/app.php
 *
 * Editorial Contact Page ("Thư tay, thân thiện" — grouped 2-section form on `--ed-paper-alt`).
 * Renders the selected Form builder form via `[laca_contact_form id="..."]`.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$page_id = (int) get_the_ID();

$contact_form_id = absint(carbon_get_post_meta($page_id, 'contact_form_id'));
if ($contact_form_id <= 0 && class_exists(\App\Databases\ContactFormTable::class)) {
    $contact_form_id = \App\Databases\ContactFormTable::ensureDefaultForm();
}

$contact_page_heading = trim((string) carbon_get_post_meta($page_id, 'contact_page_heading'));
if ($contact_page_heading === '') {
    $contact_page_heading = __('Kể mình nghe về dự án của bạn.', 'laca');
}

$contact_page_description = trim((string) carbon_get_post_meta($page_id, 'contact_page_description'));
if ($contact_page_description === '') {
    $contact_page_description = __('Gửi vài dòng về việc bạn cần — mình đọc hết và trả lời trong vòng 24 giờ.', 'laca');
}

$bc_html  = function_exists('laca_seo_get_breadcrumbs') ? trim((string) laca_seo_get_breadcrumbs()) : '';
$thumb_id = (int) get_post_thumbnail_id($page_id);

$email             = trim((string) getOption('email'));
$phone             = trim((string) getOption('phone_number'));
$zalo              = trim((string) getOption('zalo'));
$zalo_digits       = $zalo !== '' ? (string) preg_replace('/\D/', '', $zalo) : '';
$address           = trim((string) getOption('address'));
$address_locations = getOption('address_locations');
$address_locations = is_array($address_locations) ? $address_locations : [];

$site_name   = get_bloginfo('name');
$social_defs = [
    'facebook'  => 'Facebook',
    'linkedin'  => 'LinkedIn',
    'instagram' => 'Instagram',
    'tiktok'    => 'TikTok',
    'youtube'   => 'YouTube',
];
$active_socials = [];
foreach ($social_defs as $social_key => $social_label) {
    $social_url = trim((string) getOption($social_key));
    if ($social_url !== '') {
        $active_socials[] = [
            'key'   => $social_key,
            'url'   => $social_url,
            'label' => $social_label,
        ];
    }
}
?>

<div class="contact-page-template">
    <section class="contact-section">
        <div class="ed-wrap">
            <header class="contact-head">
                <?php if ($bc_html !== '') : ?>
                    <div class="contact-head__breadcrumb ed-meta">
                        <?php echo wp_kses_post($bc_html); ?>
                    </div>
                <?php endif; ?>

                <h1 class="ed-h1 contact-head__title"><?php echo esc_html($contact_page_heading); ?></h1>
            </header>

            <div class="contact-grid">
                <!-- Left Column: Friendly Letter Intro & Direct Contact Info -->
                <div class="contact-intro">
                    <div class="contact-intro__note">
                        <?php if ($thumb_id > 0 && function_exists('getResponsiveImage')) : ?>
                            <div class="contact-intro__avatar">
                                <?php
                                echo getResponsiveImage($thumb_id, 'thumbnail', [
                                    'loading'  => 'eager',
                                    'decoding' => 'async',
                                    'alt'      => esc_attr($site_name),
                                ]);
                                ?>
                            </div>
                        <?php endif; ?>
                        <p class="contact-intro__desc"><?php echo esc_html($contact_page_description); ?></p>
                    </div>

                    <p class="contact-status">
                        <span class="contact-status__dot" aria-hidden="true"></span>
                        <span><?php esc_html_e('Thường trả lời trong 24 giờ', 'laca'); ?></span>
                    </p>

                    <dl class="contact-details">
                        <?php if ($email !== '') : ?>
                            <div class="contact-details__item">
                                <dt class="contact-details__label"><?php esc_html_e('Email', 'laca'); ?></dt>
                                <dd class="contact-details__value">
                                    <a href="mailto:<?php echo esc_attr($email); ?>" class="contact-details__link">
                                        <?php echo esc_html($email); ?>
                                    </a>
                                </dd>
                            </div>
                        <?php endif; ?>

                        <?php if ($phone !== '') : ?>
                            <div class="contact-details__item">
                                <dt class="contact-details__label"><?php esc_html_e('Điện thoại', 'laca'); ?></dt>
                                <dd class="contact-details__value">
                                    <a href="tel:<?php echo esc_attr(str_replace(['.', ' '], '', $phone)); ?>" class="contact-details__link">
                                        <?php echo esc_html($phone); ?>
                                    </a>
                                </dd>
                            </div>
                        <?php endif; ?>

                        <?php if ($zalo_digits !== '') : ?>
                            <div class="contact-details__item">
                                <dt class="contact-details__label"><?php esc_html_e('Zalo', 'laca'); ?></dt>
                                <dd class="contact-details__value">
                                    <a href="<?php echo esc_url('https://zalo.me/' . $zalo_digits); ?>" target="_blank" rel="noopener nofollow" class="contact-details__link">
                                        <?php echo esc_html($zalo); ?>
                                    </a>
                                </dd>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($address_locations)) : ?>
                            <?php foreach ($address_locations as $location) :
                                $branch      = trim((string) ($location['branch'] ?? ''));
                                $loc_address = trim((string) ($location['address'] ?? ''));
                                if ($loc_address === '') {
                                    continue;
                                }
                            ?>
                                <div class="contact-details__item">
                                    <dt class="contact-details__label">
                                        <?php echo $branch !== '' ? esc_html($branch) : esc_html__('Địa điểm', 'laca'); ?>
                                    </dt>
                                    <dd class="contact-details__value contact-details__text"><?php echo esc_html($loc_address); ?></dd>
                                </div>
                            <?php endforeach; ?>
                        <?php elseif ($address !== '') : ?>
                            <div class="contact-details__item">
                                <dt class="contact-details__label"><?php esc_html_e('Địa điểm', 'laca'); ?></dt>
                                <dd class="contact-details__value contact-details__text"><?php echo esc_html($address); ?></dd>
                            </div>
                        <?php endif; ?>
                    </dl>

                    <?php if (!empty($active_socials)) : ?>
                        <div class="contact-social">
                            <?php foreach ($active_socials as $social_item) :
                                $icon_svg = function_exists('laca_ed_social_icon') ? laca_ed_social_icon($social_item['key']) : '';
                                /* translators: 1: social network name, 2: site name */
                                $social_aria = sprintf(__('%1$s của %2$s', 'laca'), $social_item['label'], $site_name);
                            ?>
                                <a
                                    href="<?php echo esc_url($social_item['url']); ?>"
                                    target="_blank"
                                    rel="noopener nofollow"
                                    class="contact-social__link"
                                    aria-label="<?php echo esc_attr($social_aria); ?>"
                                >
                                    <?php echo $icon_svg !== '' ? $icon_svg : esc_html($social_item['label']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- whitelisted static SVG ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Right Column: Form Builder Shortcode on Tinted Surface -->
                <div class="contact-form-wrapper">
                    <?php
                    if ($contact_form_id > 0) {
                        echo do_shortcode(sprintf('[laca_contact_form id="%d" class="contact-form-builder"]', $contact_form_id)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside ContactFormAjaxHandler::renderShortcode
                    } else {
                        echo '<p class="contact-form__empty ed-caption">' . esc_html__('Chưa cấu hình biểu mẫu liên hệ.', 'laca') . '</p>';
                    }
                    ?>
                    <p class="contact-form__privacy">
                        <?php esc_html_e('Mình chỉ dùng thông tin này để trả lời bạn.', 'laca'); ?>
                    </p>
                </div>
            </div>
        </div>
    </section>
</div>
