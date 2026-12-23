/**
 * Reading Progress Bar + Estimated Read Time
 *
 * - Progress bar: thanh mỏng ở top page, track vị trí cuộn trong bài viết.
 * - Read time: inject "X phút đọc" vào `.post-hero` hoặc sau `h1` trong single post.
 *
 * Chỉ chạy trên trang single post/page có class `.single-post-template`.
 *
 * @package
 */

export function initReadingProgress() {
	// Chỉ chạy trên trang single post
	const article = document.querySelector( '.single-post-template' );
	if ( ! article ) {
		return;
	}

	const postBody = article.querySelector( '.post-body' );
	if ( ! postBody ) {
		return;
	}

	// ── 1. Reading Progress Bar ────────────────────────────────────────────
	const bar = document.createElement( 'div' );
	bar.id = 'laca-reading-bar';
	bar.style.cssText = `
		position: fixed;
		top: 0;
		left: 0;
		width: 0%;
		height: 3px;
		background: var(--ed-accent, var(--primary-color, #e8792b));
		z-index: 9999;
		transition: width 0.1s linear;
		border-radius: 0 2px 2px 0;
		pointer-events: none;
	`;
	document.body.prepend( bar );

	function updateProgressBar() {
		const rect = postBody.getBoundingClientRect();
		const totalHeight = postBody.offsetHeight;
		const scrolled = Math.max( 0, -rect.top );
		const pct = Math.min( 100, ( scrolled / totalHeight ) * 100 );
		bar.style.width = pct + '%';
	}

	window.addEventListener( 'scroll', updateProgressBar, { passive: true } );
	updateProgressBar();

	// Thời gian đọc đã được render từ server bằng `laca_ed_reading_time()` trong post-hero.php
	// để đồng nhất giữa hero và thẻ bài viết (tránh lệch số và tránh chuỗi cứng tiếng Việt trong JS).
}
