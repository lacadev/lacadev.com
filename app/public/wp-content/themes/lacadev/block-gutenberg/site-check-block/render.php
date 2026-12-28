<?php
/**
 * Site Check Block Render Template (HUB-IDEAS-38 A1).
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

$eyebrow     = isset($attributes['eyebrow']) ? trim((string) $attributes['eyebrow']) : '';
$title       = isset($attributes['title']) ? trim((string) $attributes['title']) : '';
$lead        = isset($attributes['lead']) ? trim((string) $attributes['lead']) : '';
$placeholder = !empty($attributes['placeholder']) ? trim((string) $attributes['placeholder']) : 'https://tenmien.com';
$button_text = !empty($attributes['buttonText']) ? trim((string) $attributes['buttonText']) : __('Kiểm tra', 'laca');
$show_guide  = !array_key_exists('showGuide', $attributes) || !empty($attributes['showGuide']);

$guide_criteria = [
    [
        'name' => __('HTTPS và chứng chỉ SSL', 'laca'),
        'desc' => __('Kiểm tra trang có chạy giao thức bảo mật HTTPS và tự chuyển hướng từ HTTP hay không.', 'laca'),
    ],
    [
        'name' => __('Thời gian phản hồi & dung lượng HTML', 'laca'),
        'desc' => __('Đo tốc độ phản hồi máy chủ ban đầu (TTFB) và độ gọn của mã HTML trả về.', 'laca'),
    ],
    [
        'name' => __('Thẻ tiêu đề (<title>)', 'laca'),
        'desc' => __('Đảm bảo có thẻ tiêu đề duy nhất với độ dài khuyến nghị 30–60 ký tự cho Google.', 'laca'),
    ],
    [
        'name' => __('Thẻ mô tả (meta description)', 'laca'),
        'desc' => __('Kiểm tra sự hiện diện và độ dài 70–160 ký tự của đoạn mô tả hiển thị trên kết quả tìm kiếm.', 'laca'),
    ],
    [
        'name' => __('Tiêu đề chính (<h1>)', 'laca'),
        'desc' => __('Xác nhận trang có đúng 1 thẻ H1 rõ ràng xác định chủ đề trọng tâm.', 'laca'),
    ],
    [
        'name' => __('Thuộc tính alt cho hình ảnh', 'laca'),
        'desc' => __('Rà soát tỷ lệ ảnh có mô tả alt phục vụ SEO hình ảnh và trình đọc màn hình.', 'laca'),
    ],
    [
        'name' => __('Thẻ canonical', 'laca'),
        'desc' => __('Kiểm tra khai báo URL chuẩn để tránh trùng lặp nội dung trên công cụ tìm kiếm.', 'laca'),
    ],
    [
        'name' => __('Trạng thái lập chỉ mục (robots)', 'laca'),
        'desc' => __('Phát hiện sớm thẻ noindex vô tình chặn Google lập chỉ mục trang công khai.', 'laca'),
    ],
    [
        'name' => __('Thẻ viewport di động', 'laca'),
        'desc' => __('Đảm bảo trang khai báo viewport chuẩn để hiển thị đúng trên điện thoại.', 'laca'),
    ],
    [
        'name' => __('Ngôn ngữ tài liệu (html lang)', 'laca'),
        'desc' => __('Kiểm tra thuộc tính lang trên thẻ html giúp trình duyệt và máy tìm kiếm nhận đúng ngôn ngữ.', 'laca'),
    ],
    [
        'name' => __('Thẻ chia sẻ Open Graph', 'laca'),
        'desc' => __('Kiểm tra og:title và og:image để đường dẫn hiển thị đầy đủ khi chia sẻ lên mạng xã hội.', 'laca'),
    ],
    [
        'name' => __('Biểu tượng tab trình duyệt (Favicon)', 'laca'),
        'desc' => __('Xác nhận trang có khai báo biểu tượng nhận diện trên tab trình duyệt và kết quả tìm kiếm.', 'laca'),
    ],
    [
        'name' => __('Dữ liệu có cấu trúc (JSON-LD Schema)', 'laca'),
        'desc' => __('Kiểm tra các khối Schema JSON-LD hợp lệ giúp Google hiểu rõ thực thể và loại nội dung trang.', 'laca'),
    ],
];

$contact_url = function_exists('laca_ed_contact_url') ? (string) laca_ed_contact_url() : home_url('/lien-he/');
$endpoint    = rest_url('laca/v1/site-check');
$nonce_url   = rest_url('laca/v1/nonce');
$nonce       = wp_create_nonce('laca_site_check_nonce');

$classes = ['ed-section', 'block-site-check'];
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

$i18n = [
    'loading'         => __('Đang đọc trang của bạn…', 'laca'),
    'scoreLabel'      => __('Điểm tổng', 'laca'),
    'responseLabel'   => __('Phản hồi', 'laca'),
    'sizeLabel'       => __('HTML', 'laca'),
    'psiTitle'        => __('Tốc độ thực tế (PageSpeed)', 'laca'),
    'psiUnavailable'  => __('Chưa đo được tốc độ', 'laca'),
    'psiPerf'         => __('Hiệu năng', 'laca'),
    'psiLcp'          => 'LCP',
    'psiCls'          => 'CLS',
    'psiInp'          => 'INP',
    'statusFail'      => __('Cần sửa', 'laca'),
    'statusWarn'      => __('Nên tối ưu', 'laca'),
    'statusPass'      => __('Đạt', 'laca'),
    'fixHeading'      => __('Gợi ý khắc phục:', 'laca'),
    'helpCta'         => __('Nhờ mình sửa giúp', 'laca'),
    'sendHeading'     => __('Gửi kết quả cho tôi', 'laca'),
    'sendPlaceholder' => __('Email của bạn…', 'laca'),
    'sendButton'      => __('Gửi kết quả', 'laca'),
    'sending'         => __('Đang gửi…', 'laca'),
    'errGeneric'      => __('Không thể kiểm tra lúc này. Vui lòng thử lại sau.', 'laca'),
    'errUrl'          => __('Vui lòng nhập địa chỉ website hợp lệ.', 'laca'),
    'errEmail'        => __('Vui lòng nhập địa chỉ email hợp lệ.', 'laca'),
];
?>
<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    class="<?php echo esc_attr(implode(' ', $classes)); ?>"
    data-site-check
    data-endpoint="<?php echo esc_url($endpoint); ?>"
    data-nonce-url="<?php echo esc_url($nonce_url); ?>"
    data-nonce="<?php echo esc_attr($nonce); ?>"
    data-contact-url="<?php echo esc_url($contact_url); ?>"
    data-i18n="<?php echo esc_attr((string) wp_json_encode($i18n)); ?>"
>
    <div class="ed-wrap">
        <?php if ($eyebrow !== '' || $title !== '' || $lead !== '') : ?>
            <div class="site-check__head">
                <?php if ($eyebrow !== '') : ?>
                    <p class="site-check__eyebrow ed-eyebrow"><?php echo esc_html($eyebrow); ?></p>
                <?php endif; ?>
                <?php if ($title !== '') : ?>
                    <h2 class="ed-h2 site-check__title"><?php echo esc_html($title); ?></h2>
                <?php endif; ?>
                <?php if ($lead !== '') : ?>
                    <p class="site-check__lead ed-lead"><?php echo esc_html($lead); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <form class="site-check__form" data-sc-form novalidate>
            <label class="screen-reader-text" for="laca-sc-url"><?php esc_html_e('Địa chỉ website cần kiểm tra', 'laca'); ?></label>
            <input
                id="laca-sc-url"
                type="url"
                name="url"
                class="site-check__input"
                placeholder="<?php echo esc_attr($placeholder); ?>"
                autocomplete="url"
                required
                data-sc-input
            />
            <button type="submit" class="ed-btn ed-btn--primary site-check__submit" data-sc-submit>
                <?php echo esc_html($button_text); ?>
            </button>
        </form>

        <div class="site-check__error" role="alert" hidden data-sc-error></div>

        <div class="site-check__loading" aria-live="polite" hidden data-sc-loading>
            <p class="site-check__loading-text"><?php esc_html_e('Đang đọc trang của bạn…', 'laca'); ?></p>
            <div class="site-check__skeleton" aria-hidden="true">
                <span class="site-check__skel-bar"></span>
                <span class="site-check__skel-bar"></span>
                <span class="site-check__skel-bar"></span>
            </div>
        </div>

        <div class="site-check__results" hidden data-sc-results></div>

        <?php if ($show_guide) : ?>
            <div class="site-check__guide">
                <h3 class="ed-h3 site-check__guide-title"><?php esc_html_e('Công cụ kiểm tra những gì', 'laca'); ?></h3>
                <ul class="site-check__guide-grid">
                    <?php foreach ($guide_criteria as $item) : ?>
                        <li class="site-check__guide-item">
                            <strong class="site-check__guide-name"><?php echo esc_html($item['name']); ?></strong>
                            <p class="site-check__guide-desc"><?php echo esc_html($item['desc']); ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="ed-caption site-check__guide-scoring">
                    <strong><?php esc_html_e('Cách tính điểm:', 'laca'); ?></strong>
                    <?php esc_html_e('Thang 100 điểm theo trọng số của 13 tiêu chí — mỗi tiêu chí Đạt tính 100% trọng số, Nên tối ưu tính 50% và Cần sửa tính 0%.', 'laca'); ?>
                </p>
            </div>
        <?php endif; ?>
    </div>
</section>
