<?php
global $post;
$postID = $post->ID;
$url = get_the_permalink($postID);
$title = get_the_title($postID);
$excerpt = get_the_excerpt($postID);
$first_letter = mb_substr($title, 0, 1);
$cs_counts = function_exists('laca_cs_counts_by_service') ? laca_cs_counts_by_service() : [];
$cs_count  = (int) ($cs_counts[(int) $postID] ?? 0);
?>

<article class="block-service__item loop-service">
	<a href="<?php echo esc_url($url); ?>" class="item__link">
		<span class="item__icon"><?php echo esc_html($first_letter); ?></span>
		
		<div class="content">
			<?php if ($title) : ?>
				<h3 class="item__title"><?php echo esc_html($title); ?></h3>
			<?php endif; ?>

			<?php if ($excerpt) : ?>
				<div class="item__desc">
					<?php echo esc_html($excerpt); ?>
				</div>
			<?php endif; ?>

			<?php if ($cs_count > 0) : ?>
				<p class="item__case-count ed-eyebrow">
					<?php
					/* translators: %d: number of case studies for this service */
					echo esc_html(sprintf(_n('%d dự án', '%d dự án', $cs_count, 'laca'), $cs_count));
					?>
				</p>
			<?php endif; ?>
		</div>
	</a>
</article>
