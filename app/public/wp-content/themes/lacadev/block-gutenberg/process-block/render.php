<?php
/**
 * Process Block Render Template.
 */
$title       = !empty($attributes['title']) ? $attributes['title'] : '';
$description = !empty($attributes['description']) ? $attributes['description'] : '';
$steps       = !empty($attributes['steps']) && is_array($attributes['steps']) ? $attributes['steps'] : [];

$extra_class = !empty($attributes['className']) ? sanitize_text_field((string) $attributes['className']) : '';
$wrapper_cls = trim('block-process ' . $extra_class);
?>

<section class="<?php echo esc_attr($wrapper_cls); ?>">
    <div class="container">
        <?php if ($title || $description) : ?>
            <div class="block-header">
                <?php if ($title) : ?>
                    <h2 class="block-title"><?php echo esc_html($title); ?></h2>
                <?php endif; ?>
                <?php if ($description) : ?>
                    <div class="block-desc">
                        <?php echo wp_kses_post($description); ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="process-grid">
            <?php foreach ($steps as $step) :
                if (!is_array($step)) {
                    continue;
                }
                $step_time = isset($step['time']) ? trim((string) $step['time']) : '';
            ?>
                <div class="process-item staggered-item">
                    <div class="process-num"><?php echo esc_html((string) ($step['num'] ?? '')); ?></div>
                    <div class="process-info">
                        <?php if ($step_time !== '') : ?>
                            <div class="process-step-time ed-meta"><?php echo esc_html($step_time); ?></div>
                        <?php endif; ?>
                        <h3 class="process-step-title"><?php echo esc_html((string) ($step['title'] ?? '')); ?></h3>
                        <p class="process-step-desc"><?php echo esc_html((string) ($step['desc'] ?? '')); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
