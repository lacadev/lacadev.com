<?php
/**
 * App Layout: layouts/app.php
 *
 * Template Name: Sổ lưu bút
 *
 * Guestbook note wall using WordPress comments (HUB-IDEAS-38 E4).
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

the_post();
$page_id = (int) get_the_ID();
$bc_html = function_exists('laca_seo_get_breadcrumbs') ? trim((string) laca_seo_get_breadcrumbs()) : '';
$lead    = trim(wp_strip_all_tags((string) get_the_excerpt($page_id)));
if ($lead === '') {
    $lead = __('Ghé qua để lại vài dòng ngắn — lời nhắn sẽ hiển thị lên tường sau khi mình duyệt.', 'laca');
}

$notes = get_comments([
    'post_id' => $page_id,
    'status'  => 'approve',
    'orderby' => 'comment_date_gmt',
    'order'   => 'DESC',
    'number'  => 60,
]);
?>
<div class="ed-guestbook">
    <header class="ed-guestbook__hero">
        <div class="ed-wrap">
            <?php if ($bc_html !== '') : ?>
                <div class="ed-guestbook__bc ed-meta"><?php echo wp_kses_post($bc_html); ?></div>
            <?php endif; ?>
            <p class="ed-eyebrow"><?php esc_html_e('Lời nhắn từ người ghé Trạm', 'laca'); ?></p>
            <h1 class="ed-h1"><?php the_title(); ?></h1>
            <p class="ed-lead ed-guestbook__lead"><?php echo esc_html($lead); ?></p>
        </div>
    </header>

    <section class="ed-section ed-guestbook__composer">
        <div class="ed-wrap">
            <div class="ed-guestbook__form-wrap">
                <?php
                comment_form([
                    'title_reply'          => __('Viết một mảnh giấy note', 'laca'),
                    'title_reply_before'   => '<h2 class="ed-h3 ed-guestbook__form-title">',
                    'title_reply_after'    => '</h2>',
                    'comment_notes_before' => '',
                    'comment_notes_after'  => '<p class="ed-caption ed-guestbook__mod-note">' . esc_html__('Tối đa 280 ký tự. Lời nhắn được kiểm duyệt trước khi hiển thị.', 'laca') . '</p>',
                    'label_submit'         => __('Gửi lên tường', 'laca'),
                    'class_submit'         => 'ed-btn ed-btn--primary',
                    'comment_field'        => '<p class="ed-guestbook__field">'
                        . '<label for="comment">' . esc_html__('Lời nhắn', 'laca') . ' <span aria-hidden="true">*</span></label>'
                        . '<textarea id="comment" name="comment" rows="3" maxlength="280" required placeholder="' . esc_attr__('Để lại vài dòng ngắn (tối đa 280 ký tự)…', 'laca') . '"></textarea>'
                        . '</p>',
                ], $page_id);
                ?>
            </div>
        </div>
    </section>

    <section class="ed-section ed-section--alt ed-guestbook__wall-section" aria-label="<?php esc_attr_e('Tường lời nhắn', 'laca'); ?>">
        <div class="ed-wrap">
            <?php if (!empty($notes)) : ?>
                <div class="ed-guestbook__wall">
                    <?php foreach ($notes as $idx => $note) :
                        if (!$note instanceof \WP_Comment) {
                            continue;
                        }
                        $tone = ($idx % 3) + 1;
                        $tilt = ($idx % 2 === 0) ? 'left' : 'right';
                    ?>
                        <article class="ed-guestbook__note ed-guestbook__note--tone-<?php echo esc_attr((string) $tone); ?> ed-guestbook__note--tilt-<?php echo esc_attr($tilt); ?>">
                            <p class="ed-guestbook__note-text"><?php echo esc_html(trim((string) $note->comment_content)); ?></p>
                            <footer class="ed-guestbook__note-foot">
                                <strong class="ed-guestbook__note-author"><?php echo esc_html(trim((string) $note->comment_author)); ?></strong>
                                <time class="ed-meta" datetime="<?php echo esc_attr((string) get_comment_date('c', $note)); ?>">
                                    <?php echo esc_html((string) get_comment_date('d/m/Y', $note)); ?>
                                </time>
                            </footer>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else : ?>
                <p class="ed-caption"><?php esc_html_e('Chưa có lời nhắn nào. Hãy là người đầu tiên ký tên vào sổ lưu bút!', 'laca'); ?></p>
            <?php endif; ?>
        </div>
    </section>
</div>
