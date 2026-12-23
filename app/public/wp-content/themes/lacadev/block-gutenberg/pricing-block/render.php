<?php
/**
 * Editorial Pricing Block Render Template.
 *
 * Price has NO numeric default — empty price renders `__('Liên hệ', 'laca')`.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$title       = !empty($attributes['title']) ? (string) $attributes['title'] : __('Bảng giá tham khảo', 'laca');
$description = isset($attributes['description']) ? trim((string) $attributes['description']) : '';
$raw_plans   = !empty($attributes['plans']) && is_array($attributes['plans']) ? $attributes['plans'] : [];

$plans = [];
foreach ($raw_plans as $plan) {
    if (!is_array($plan)) {
        continue;
    }
    $name = trim((string) ($plan['name'] ?? ''));
    if ($name === '') {
        continue;
    }
    $raw_features = (string) ($plan['features'] ?? '');
    $features     = array_values(array_filter(
        array_map('trim', preg_split('/\r\n|\r|\n/', $raw_features) ?: []),
        static fn($line) => $line !== ''
    ));

    $price_val = trim((string) ($plan['price'] ?? ''));

    $plans[] = [
        'name'       => $name,
        'summary'    => trim((string) ($plan['summary'] ?? '')),
        'price'      => $price_val !== '' ? $price_val : __('Liên hệ', 'laca'),
        'features'   => $features,
        'buttonText' => !empty($plan['buttonText']) ? trim((string) $plan['buttonText']) : __('Trao đổi gói này', 'laca'),
        'buttonUrl'  => !empty($plan['buttonUrl']) ? trim((string) $plan['buttonUrl']) : home_url('/lien-he/'),
        'featured'   => !empty($plan['featured']),
    ];
}

if (empty($plans)) {
    return;
}

$classes = ['ed-section', 'block-pricing'];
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
        <div class="pricing__head">
            <h2 class="ed-h2"><?php echo esc_html($title); ?></h2>
            <?php if ($description !== '') : ?>
                <p class="pricing__desc"><?php echo esc_html($description); ?></p>
            <?php endif; ?>
        </div>

        <div class="pricing__grid">
            <?php foreach ($plans as $plan) : ?>
                <article class="pricing__card<?php echo $plan['featured'] ? ' pricing__card--featured' : ''; ?>">
                    <?php if ($plan['featured']) : ?>
                        <span class="pricing__badge ed-meta"><?php esc_html_e('Nhiều người chọn', 'laca'); ?></span>
                    <?php endif; ?>

                    <h3 class="pricing__name"><?php echo esc_html($plan['name']); ?></h3>

                    <?php if ($plan['summary'] !== '') : ?>
                        <p class="pricing__summary"><?php echo esc_html($plan['summary']); ?></p>
                    <?php endif; ?>

                    <div class="pricing__price"><?php echo esc_html($plan['price']); ?></div>

                    <?php if (!empty($plan['features'])) : ?>
                        <ul class="pricing__features">
                            <?php foreach ($plan['features'] as $feat) : ?>
                                <li class="pricing__feature">
                                    <span class="pricing__dot" aria-hidden="true"></span>
                                    <span><?php echo esc_html($feat); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <div class="pricing__action">
                        <a
                            class="ed-btn pricing__btn <?php echo $plan['featured'] ? 'ed-btn--primary' : 'ed-btn--secondary'; ?>"
                            href="<?php echo esc_url($plan['buttonUrl']); ?>"
                        >
                            <?php echo esc_html($plan['buttonText']); ?>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
