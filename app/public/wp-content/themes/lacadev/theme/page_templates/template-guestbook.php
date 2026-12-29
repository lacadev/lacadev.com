<?php
/**
 * App Layout: layouts/app.php
 *
 * Template Name: Sổ lưu bút
 *
 * Guestbook moodboard wall & live-preview note composer (HUB-GUESTBOOK-45).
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

$paper_groups  = function_exists('laca_guestbook_paper_groups') ? laca_guestbook_paper_groups() : [];
$aligns        = function_exists('laca_guestbook_aligns') ? laca_guestbook_aligns() : [];
$hand_fonts    = function_exists('laca_guestbook_hand_fonts') ? laca_guestbook_hand_fonts() : ['print' => __('Chữ in (dễ đọc)', 'laca')];
$default_hand  = function_exists('laca_guestbook_default_hand') ? laca_guestbook_default_hand() : 'print';
$sig_modes     = function_exists('laca_guestbook_sig_modes') ? laca_guestbook_sig_modes() : [];
$sig_styles    = function_exists('laca_guestbook_sig_styles') ? laca_guestbook_sig_styles() : [];
$fonts_payload = function_exists('laca_guestbook_font_payload') ? laca_guestbook_font_payload() : [];
$gb_sent       = isset($_GET['gb']) && sanitize_key((string) wp_unslash($_GET['gb'])) === 'sent'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$paged         = isset($_GET['gb-page']) ? max(1, absint($_GET['gb-page'])) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$wall          = function_exists('laca_guestbook_page_query')
    ? laca_guestbook_page_query($page_id, $paged, 24)
    : ['notes' => [], 'total' => 0, 'total_pages' => 1, 'paged' => 1, 'used_fonts' => []];

$notes       = $wall['notes'];
$total_pages = (int) $wall['total_pages'];
$curr_page   = (int) $wall['paged'];
$used_fonts  = $wall['used_fonts'];

// Safety net: ensure wall fonts are registered for late fallback if head hook did not run
if (!empty($used_fonts) && function_exists('laca_display_font_inline_fallback')) {
    laca_display_font_inline_fallback($used_fonts);
}

$today_str    = date_i18n('d/m/Y');
$today_iso    = date_i18n('Y-m-d');
$prefill_name = '';
if (is_user_logged_in()) {
    $cu           = wp_get_current_user();
    $prefill_name = trim((string) $cu->display_name);
} else {
    $commenter    = wp_get_current_commenter();
    $prefill_name = trim((string) ($commenter['comment_author'] ?? ''));
}

// Resolve initial handwriting inline CSS vars for the live preview card
$preview_hand_cls   = '';
$preview_hand_style = '--tilt: 0deg;';
if ($default_hand !== '' && $default_hand !== 'print' && function_exists('laca_display_font_stack')) {
    $dh_stack = laca_display_font_stack($default_hand);
    if ($dh_stack !== '') {
        $dh_weight          = function_exists('laca_display_font_weight') ? laca_display_font_weight($default_hand) : 400;
        $preview_hand_cls   = ' ed-gb-note--hand';
        $preview_hand_style .= sprintf('--gb-hand-font:%s;--gb-hand-weight:%d;', $dh_stack, $dh_weight);
    }
}

$sig_styles_payload = [];
foreach ($sig_styles as $sk => $sdef) {
    $sf = (string) ($sdef['font'] ?? '');
    $sig_styles_payload[$sk] = [
        'font'   => $sf,
        'stack'  => function_exists('laca_display_font_stack') ? laca_display_font_stack($sf) : '',
        'weight' => function_exists('laca_display_font_weight') ? laca_display_font_weight($sf) : 400,
    ];
}

// Build logged-in author + honeypot field (so logged-in admin sees the exact same form without "Logged in as...")
$logged_in_author_field = '';
if (is_user_logged_in()) {
    $logged_in_author_field = '<div class="ed-guestbook__field ed-guestbook__field--author">'
        . '<label for="author">' . esc_html__('Tên của bạn', 'laca') . ' <span aria-hidden="true">*</span></label>'
        . '<input id="author" name="author" type="text" value="' . esc_attr($prefill_name) . '" maxlength="60" required autocomplete="name" placeholder="' . esc_attr__('Tên hoặc biệt danh…', 'laca') . '" />'
        . '</div>'
        . '<p class="screen-reader-text" aria-hidden="true">'
        . '<label for="laca-gb-hp">' . esc_html__('Website', 'laca') . '</label>'
        . '<input id="laca-gb-hp" name="laca_gb_website" type="text" value="" tabindex="-1" autocomplete="off" />'
        . '</p>';
}

// Build composer controls (Title + Message + Counter + Paper picker + Style row + Live preview + Nonce)
ob_start();
?>
<?php echo $logged_in_author_field; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above ?>
<?php wp_nonce_field('laca_guestbook_submit', 'laca_gb_nonce'); ?>

<div class="ed-guestbook__field ed-guestbook__field--title">
    <label for="laca-gb-title"><?php esc_html_e('Tiêu đề (không bắt buộc)', 'laca'); ?></label>
    <input
        id="laca-gb-title"
        name="laca_gb_title"
        type="text"
        value=""
        maxlength="60"
        autocomplete="off"
        placeholder="<?php esc_attr_e('Vd: Gửi Trạm một lời chào', 'laca'); ?>"
    />
</div>

<div class="ed-guestbook__field ed-guestbook__field--place">
    <label for="laca-gb-place"><?php esc_html_e('Viết từ đâu? (không bắt buộc)', 'laca'); ?></label>
    <input
        id="laca-gb-place"
        name="laca_gb_place"
        type="text"
        value=""
        maxlength="40"
        autocomplete="address-level2"
        placeholder="<?php esc_attr_e('Vd: Đà Nẵng', 'laca'); ?>"
    />
</div>

<div class="ed-guestbook__field ed-guestbook__field--message">
    <label for="comment"><?php esc_html_e('Lời nhắn', 'laca'); ?> <span aria-hidden="true">*</span></label>
    <textarea
        id="comment"
        name="comment"
        rows="4"
        maxlength="280"
        required
        placeholder="<?php esc_attr_e('Để lại vài dòng ngắn (tối đa 280 ký tự)…', 'laca'); ?>"
    ></textarea>
    <span class="ed-gb-counter ed-meta" data-gb-counter aria-live="polite">0/280</span>
</div>

<fieldset class="ed-gb-papers">
    <legend class="ed-gb-legend"><?php esc_html_e('Chọn mẫu giấy', 'laca'); ?></legend>
    <?php foreach ($paper_groups as $g_key => $group) : ?>
        <div class="ed-gb-papers__group ed-gb-papers__group--<?php echo esc_attr($g_key); ?>">
            <p class="ed-gb-papers__group-label ed-caption"><?php echo esc_html($group['label']); ?></p>
            <div class="ed-gb-papers__grid">
                <?php foreach ($group['papers'] as $p_key => $p_label) :
                    $radio_id = 'laca-gb-paper-' . $p_key;
                    $checked  = ($p_key === 'card');
                    ?>
                    <label class="ed-gb-paper-opt" for="<?php echo esc_attr($radio_id); ?>">
                        <input
                            type="radio"
                            id="<?php echo esc_attr($radio_id); ?>"
                            name="laca_gb_paper"
                            value="<?php echo esc_attr($p_key); ?>"
                            class="ed-gb-paper-opt__input"
                            <?php checked($checked); ?>
                        />
                        <span class="ed-gb-paper-opt__card">
                            <span class="ed-gb-swatch ed-gb-note--<?php echo esc_attr($p_key); ?>" aria-hidden="true">
                                <span class="ed-gb-note__paper"></span>
                            </span>
                            <span class="ed-gb-paper-opt__label"><?php echo esc_html($p_label); ?></span>
                            <span class="ed-gb-paper-opt__check" aria-hidden="true">✓</span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
</fieldset>

<div class="ed-gb-style-row">
    <fieldset class="ed-gb-aligns">
        <legend class="ed-gb-legend"><?php esc_html_e('Căn lề', 'laca'); ?></legend>
        <div class="ed-gb-aligns__group">
            <?php foreach ($aligns as $a_key => $a_label) :
                $a_id = 'laca-gb-align-' . $a_key;
                ?>
                <label class="ed-gb-align-opt" for="<?php echo esc_attr($a_id); ?>">
                    <input
                        type="radio"
                        id="<?php echo esc_attr($a_id); ?>"
                        name="laca_gb_align"
                        value="<?php echo esc_attr($a_key); ?>"
                        class="ed-gb-align-opt__input"
                        aria-label="<?php echo esc_attr($a_label); ?>"
                        <?php checked($a_key === 'left'); ?>
                    />
                    <span class="ed-gb-align-opt__btn" title="<?php echo esc_attr($a_label); ?>">
                        <span class="ed-gb-align-icon ed-gb-align-icon--<?php echo esc_attr($a_key); ?>" aria-hidden="true">
                            <span></span><span></span><span></span>
                        </span>
                        <span class="screen-reader-text"><?php echo esc_html($a_label); ?></span>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>

    <div class="ed-gb-font-picker">
        <label class="ed-gb-legend" for="laca-gb-font"><?php esc_html_e('Font tiêu đề', 'laca'); ?></label>
        <select id="laca-gb-font" name="laca_gb_font" class="ed-gb-font-select" disabled>
            <option value=""><?php esc_html_e('Mặc định (font của site)', 'laca'); ?></option>
            <?php foreach ($fonts_payload as $f_item) : ?>
                <option value="<?php echo esc_attr($f_item['key']); ?>">
                    <?php echo esc_html($f_item['family']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="ed-gb-font-hint ed-caption" data-gb-font-hint>
            <?php esc_html_e('Nhập tiêu đề để dùng font', 'laca'); ?>
        </span>
    </div>

    <div class="ed-gb-hand-picker">
        <label class="ed-gb-legend" for="laca-gb-hand"><?php esc_html_e('Nét chữ', 'laca'); ?></label>
        <select id="laca-gb-hand" name="laca_gb_hand" class="ed-gb-font-select">
            <?php foreach ($hand_fonts as $h_key => $h_label) : ?>
                <option value="<?php echo esc_attr($h_key); ?>" <?php selected($h_key, $default_hand); ?>>
                    <?php echo esc_html($h_label); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
</div>

<fieldset class="ed-gb-sig-field">
    <legend class="ed-gb-legend"><?php esc_html_e('Ký tên', 'laca'); ?></legend>
    <div class="ed-gb-sig-modes">
        <?php foreach ($sig_modes as $sm_key => $sm_label) :
            $sm_id = 'laca-gb-sig-' . $sm_key;
            ?>
            <label class="ed-gb-sig-mode" for="<?php echo esc_attr($sm_id); ?>">
                <input
                    type="radio"
                    id="<?php echo esc_attr($sm_id); ?>"
                    name="laca_gb_sig"
                    value="<?php echo esc_attr($sm_key); ?>"
                    class="ed-gb-sig-mode__input"
                    <?php checked($sm_key === 'name'); ?>
                />
                <span class="ed-gb-sig-mode__btn"><?php echo esc_html($sm_label); ?></span>
            </label>
        <?php endforeach; ?>
    </div>

    <div class="ed-gb-sig-panel ed-gb-sig-panel--style" data-gb-sig-panel="style" hidden>
        <div class="ed-gb-sig-presets">
            <?php foreach ($sig_styles as $st_key => $st_def) :
                $st_id   = 'laca-gb-sig-style-' . $st_key;
                $st_info = $sig_styles_payload[$st_key] ?? ['stack' => '', 'weight' => 400];
                ?>
                <label class="ed-gb-sig-preset" for="<?php echo esc_attr($st_id); ?>">
                    <input
                        type="radio"
                        id="<?php echo esc_attr($st_id); ?>"
                        name="laca_gb_sig_style"
                        value="<?php echo esc_attr($st_key); ?>"
                        class="ed-gb-sig-preset__input"
                        <?php checked($st_key === 'sig-1'); ?>
                    />
                    <span class="ed-gb-sig-preset__card">
                        <span
                            class="ed-gb-sig-styled ed-gb-sig-styled--<?php echo esc_attr($st_key); ?>"
                            style="--gb-sig-font:<?php echo esc_attr((string) $st_info['stack']); ?>;--gb-sig-weight:<?php echo esc_attr((string) $st_info['weight']); ?>;"
                            data-gb-sig-sample
                        >
                            <?php echo esc_html($prefill_name !== '' ? $prefill_name : __('Tên bạn', 'laca')); ?>
                        </span>
                        <span class="ed-gb-sig-preset__label ed-caption"><?php echo esc_html((string) $st_def['label']); ?></span>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="ed-gb-sig-panel ed-gb-sig-panel--draw" data-gb-sig-panel="draw" hidden>
        <div class="ed-gb-sig-pad" data-gb-sig-pad>
            <canvas
                class="ed-gb-sig-canvas"
                width="300"
                height="100"
                aria-label="<?php esc_attr_e('Khung ký tên', 'laca'); ?>"
                data-gb-sig-canvas
            ></canvas>
        </div>
        <div class="ed-gb-sig-pad-actions">
            <button type="button" class="ed-btn ed-btn--secondary ed-gb-sig-clear" data-gb-sig-clear>
                <?php esc_html_e('Ký lại', 'laca'); ?>
            </button>
            <p class="ed-caption ed-gb-sig-a11y">
                <?php esc_html_e('Không ký được? Chọn Tên viết tay hoặc Chữ ký mẫu', 'laca'); ?>
            </p>
        </div>
        <input type="hidden" name="laca_gb_sig_path" value="" data-gb-sig-path />
    </div>
</fieldset>

<div class="ed-gb-preview-slot" aria-label="<?php esc_attr_e('Xem trước mảnh giấy note', 'laca'); ?>">
    <p class="ed-eyebrow ed-gb-preview-label"><?php esc_html_e('Xem trước', 'laca'); ?></p>
    <article
        class="ed-gb-note ed-gb-note--card ed-gb-note--align-left ed-gb-note--preview<?php echo esc_attr($preview_hand_cls); ?>"
        style="<?php echo esc_attr($preview_hand_style); ?>"
        data-gb-preview
    >
        <span class="ed-gb-note__paper" aria-hidden="true"></span>
        <span class="ed-gb-note__ornament" aria-hidden="true"></span>
        <h3 class="ed-gb-note__title" data-gb-preview-title hidden></h3>
        <p class="ed-gb-note__text is-placeholder" data-gb-preview-body>
            <?php esc_html_e('Lời nhắn của bạn sẽ hiện ở đây…', 'laca'); ?>
        </p>
        <footer class="ed-gb-note__foot">
            <p class="ed-gb-note__dateline" data-gb-preview-dateline>
                <?php
                echo function_exists('laca_guestbook_format_dateline_html')
                    ? laca_guestbook_format_dateline_html('', $today_str, $today_iso) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper
                    : '<time class="ed-gb-note__date" datetime="' . esc_attr($today_iso) . '">' . esc_html($today_str) . '</time>';
                ?>
            </p>
            <div class="ed-gb-note__signoff" data-gb-preview-signoff>
                <strong class="ed-gb-note__author" data-gb-preview-author-name>
                    <span class="ed-gb-note__dash" aria-hidden="true">— </span><span data-gb-preview-author><?php echo esc_html($prefill_name !== '' ? $prefill_name : __('Tên bạn', 'laca')); ?></span>
                </strong>
                <span class="ed-gb-sig-styled ed-gb-sig-styled--sig-1" data-gb-preview-sig-styled hidden></span>
                <svg class="ed-gb-note__sig" viewBox="0 0 300 100" role="img" aria-label="" data-gb-preview-sig-svg hidden>
                    <path d="" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" data-gb-preview-sig-path />
                </svg>
                <strong class="ed-gb-note__author ed-gb-note__author--sub" data-gb-preview-author-sub hidden>
                    <?php echo esc_html($prefill_name !== '' ? $prefill_name : __('Tên bạn', 'laca')); ?>
                </strong>
            </div>
        </footer>
    </article>
</div>
<?php
$composer_fields_html = (string) ob_get_clean();
$page_permalink       = (string) get_permalink($page_id);
?>

<div
    class="ed-guestbook"
    data-gb-root
    data-fonts="<?php echo esc_attr((string) wp_json_encode($fonts_payload)); ?>"
    data-preloaded-fonts="<?php echo esc_attr((string) wp_json_encode(array_values($used_fonts))); ?>"
    data-sig-styles="<?php echo esc_attr((string) wp_json_encode($sig_styles_payload)); ?>"
    data-default-hand="<?php echo esc_attr($default_hand); ?>"
    data-placeholder-body="<?php esc_attr_e('Lời nhắn của bạn sẽ hiện ở đây…', 'laca'); ?>"
    data-placeholder-author="<?php esc_attr_e('Tên bạn', 'laca'); ?>"
    data-font-hint-locked="<?php esc_attr_e('Nhập tiêu đề để dùng font', 'laca'); ?>"
    data-font-hint-ready="<?php esc_attr_e('Bấm mũi tên để đổi nhanh và xem trước ngay', 'laca'); ?>"
    data-today-display="<?php echo esc_attr($today_str); ?>"
    data-today-iso="<?php echo esc_attr($today_iso); ?>"
    data-date-fmt-place="<?php echo esc_attr(/* translators: 1: city or place where the note was written, 2: date formatted as d/m/Y */ __('%1$s, ngày %2$s', 'laca')); ?>"
    data-date-fmt-plain="<?php echo esc_attr(/* translators: %s: date formatted as d/m/Y */ __('Ngày %s', 'laca')); ?>"
    data-sig-aria-fmt="<?php echo esc_attr(/* translators: %s: author name */ __('Chữ ký của %s', 'laca')); ?>"
>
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

    <section id="gb-composer" class="ed-section ed-guestbook__composer">
        <div class="ed-wrap">
            <?php if ($gb_sent) : ?>
                <div class="ed-gb-status" role="status" aria-live="polite">
                    <?php esc_html_e('Đã dán note! Mình sẽ duyệt sớm rồi nó sẽ hiện lên tường.', 'laca'); ?>
                </div>
            <?php endif; ?>

            <div class="ed-guestbook__form-wrap">
                <?php
                comment_form([
                    'title_reply'          => __('Viết một mảnh giấy note', 'laca'),
                    'title_reply_before'   => '<h2 class="ed-h3 ed-guestbook__form-title">',
                    'title_reply_after'    => '</h2>',
                    'logged_in_as'         => '',
                    'comment_notes_before' => '',
                    'comment_notes_after'  => '',
                    'label_submit'         => __('Dán lên tường', 'laca'),
                    'class_submit'         => 'ed-btn ed-btn--primary ed-gb-submit-btn',
                    'submit_field'         => '<div class="form-submit ed-gb-submit">%1$s %2$s<p class="ed-caption ed-guestbook__mod-note">' . esc_html__('Không cần tài khoản. Lời nhắn hiện lên tường sau khi mình duyệt.', 'laca') . '</p></div>',
                    'comment_field'        => $composer_fields_html,
                ], $page_id);
                ?>
            </div>
        </div>
    </section>

    <section id="gb-wall" class="ed-section ed-section--alt ed-guestbook__wall-section" aria-label="<?php esc_attr_e('Tường lời nhắn', 'laca'); ?>">
        <div class="ed-wrap">
            <?php if (!empty($notes)) : ?>
                <div class="ed-guestbook__wall">
                    <?php foreach ($notes as $note) :
                        if (!$note instanceof \WP_Comment) {
                            continue;
                        }
                        $style = function_exists('laca_guestbook_note_style')
                            ? laca_guestbook_note_style($note)
                            : [
                                'title'     => '',
                                'place'     => '',
                                'paper'     => 'card',
                                'align'     => 'left',
                                'font'      => '',
                                'hand'      => $default_hand,
                                'sig'       => 'name',
                                'sig_style' => 'sig-1',
                                'sig_path'  => '',
                                'tilt'      => 0,
                                'edge'      => 'a',
                            ];

                        $edge_cls   = (!empty($style['edge']) && $style['edge'] === 'b') ? ' ed-gb-note--edge-b' : '';
                        $hand_cls   = '';
                        $card_style = sprintf('--tilt:%ddeg;', (int) $style['tilt']);

                        if ($style['hand'] !== '' && $style['hand'] !== 'print' && function_exists('laca_display_font_stack')) {
                            $h_stack = laca_display_font_stack($style['hand']);
                            if ($h_stack !== '') {
                                $h_weight    = function_exists('laca_display_font_weight') ? laca_display_font_weight($style['hand']) : 400;
                                $hand_cls    = ' ed-gb-note--hand';
                                $card_style .= sprintf('--gb-hand-font:%s;--gb-hand-weight:%d;', $h_stack, $h_weight);
                            }
                        }

                        $title_cls   = ['ed-gb-note__title'];
                        $title_style = '';
                        if ($style['title'] !== '' && $style['font'] !== '' && function_exists('laca_display_font_stack')) {
                            $f_stack = laca_display_font_stack($style['font']);
                            if ($f_stack !== '') {
                                $f_weight    = function_exists('laca_display_font_weight') ? laca_display_font_weight($style['font']) : 400;
                                $f_thin      = function_exists('laca_display_font_is_thin') ? laca_display_font_is_thin($style['font']) : false;
                                $title_cls[] = 'has-laca-font';
                                if ($f_thin) {
                                    $title_cls[] = 'has-laca-font--thin';
                                }
                                $title_style = sprintf(
                                    ' style="--laca-font:%s;--laca-font-weight:%d;"',
                                    esc_attr($f_stack),
                                    $f_weight
                                );
                            }
                        }

                        $author_name  = trim((string) $note->comment_author);
                        $date_display = (string) get_comment_date('d/m/Y', $note);
                        $date_iso     = (string) get_comment_date('Y-m-d', $note);
                        $dateline     = function_exists('laca_guestbook_format_dateline_html')
                            ? laca_guestbook_format_dateline_html($style['place'], $date_display, $date_iso)
                            : '<time class="ed-gb-note__date" datetime="' . esc_attr($date_iso) . '">' . esc_html($date_display) . '</time>';

                        $sig_mode      = $style['sig'];
                        $verified_path = ($sig_mode === 'draw' && function_exists('laca_guestbook_sanitize_sig_path'))
                            ? laca_guestbook_sanitize_sig_path($style['sig_path'])
                            : '';
                        if ($sig_mode === 'draw' && $verified_path === '') {
                            $sig_mode = 'name';
                        }
                        ?>
                        <article
                            class="ed-gb-note ed-gb-note--<?php echo esc_attr($style['paper']); ?> ed-gb-note--align-<?php echo esc_attr($style['align']); ?><?php echo esc_attr($edge_cls . $hand_cls); ?>"
                            style="<?php echo esc_attr($card_style); ?>"
                        >
                            <span class="ed-gb-note__paper" aria-hidden="true"></span>
                            <span class="ed-gb-note__ornament" aria-hidden="true"></span>
                            <?php if ($style['title'] !== '') : ?>
                                <h3 class="<?php echo esc_attr(implode(' ', $title_cls)); ?>"<?php echo $title_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                                    <?php echo esc_html($style['title']); ?>
                                </h3>
                            <?php endif; ?>

                            <p class="ed-gb-note__text">
                                <?php echo nl2br(esc_html(trim((string) $note->comment_content))); ?>
                            </p>

                            <footer class="ed-gb-note__foot">
                                <p class="ed-gb-note__dateline">
                                    <?php echo $dateline; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside laca_guestbook_format_dateline_html ?>
                                </p>
                                <div class="ed-gb-note__signoff">
                                    <?php if ($sig_mode === 'draw') :
                                        /* translators: %s: author name */
                                        $sig_aria = sprintf(__('Chữ ký của %s', 'laca'), $author_name);
                                        ?>
                                        <svg
                                            class="ed-gb-note__sig"
                                            viewBox="0 0 300 100"
                                            role="img"
                                            aria-label="<?php echo esc_attr($sig_aria); ?>"
                                        >
                                            <path
                                                d="<?php echo esc_attr($verified_path); ?>"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2.2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            />
                                        </svg>
                                        <strong class="ed-gb-note__author ed-gb-note__author--sub"><?php echo esc_html($author_name); ?></strong>
                                    <?php elseif ($sig_mode === 'style') :
                                        $st_key  = $style['sig_style'];
                                        $st_info = $sig_styles_payload[$st_key] ?? ($sig_styles_payload['sig-1'] ?? ['stack' => '', 'weight' => 400]);
                                        ?>
                                        <strong
                                            class="ed-gb-sig-styled ed-gb-sig-styled--<?php echo esc_attr($st_key); ?>"
                                            style="--gb-sig-font:<?php echo esc_attr((string) $st_info['stack']); ?>;--gb-sig-weight:<?php echo esc_attr((string) $st_info['weight']); ?>;"
                                        >
                                            <?php echo esc_html($author_name); ?>
                                        </strong>
                                    <?php else : ?>
                                        <strong class="ed-gb-note__author">
                                            <span class="ed-gb-note__dash" aria-hidden="true">— </span><?php echo esc_html($author_name); ?>
                                        </strong>
                                    <?php endif; ?>
                                </div>
                            </footer>
                        </article>
                    <?php endforeach; ?>
                </div>

                <?php if ($total_pages > 1) : ?>
                    <nav class="ed-gb-pagination" aria-label="<?php esc_attr_e('Phân trang sổ lưu bút', 'laca'); ?>">
                        <?php if ($curr_page > 1) :
                            $newer_url = ($curr_page - 1) <= 1
                                ? $page_permalink . '#gb-wall'
                                : add_query_arg('gb-page', $curr_page - 1, $page_permalink) . '#gb-wall';
                            ?>
                            <a class="ed-link ed-gb-pagination__prev" href="<?php echo esc_url($newer_url); ?>">
                                <?php esc_html_e('← Note mới hơn', 'laca'); ?>
                            </a>
                        <?php else : ?>
                            <span></span>
                        <?php endif; ?>

                        <?php if ($curr_page < $total_pages) :
                            $older_url = add_query_arg('gb-page', $curr_page + 1, $page_permalink) . '#gb-wall';
                            ?>
                            <a class="ed-link ed-gb-pagination__next" href="<?php echo esc_url($older_url); ?>">
                                <?php esc_html_e('Note cũ hơn →', 'laca'); ?>
                            </a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php else : ?>
                <p class="ed-caption"><?php esc_html_e('Chưa có lời nhắn nào. Hãy là người đầu tiên ký tên vào sổ lưu bút!', 'laca'); ?></p>
            <?php endif; ?>
        </div>
    </section>
</div>
