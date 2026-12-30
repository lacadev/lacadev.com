/* eslint-disable no-unused-vars */
import './public-path.js';
import '@images/favicon.ico';
import '@styles/tailwind.css'; // Tailwind v3: PostCSS only, no sass-loader
import '@styles/theme';
import './pages/global.js';
import './pages/login.js';
import './pages/register.js';
import './pages/search.js';
import './ajax-search.js';

import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

import { loadSwal } from './utils/swal.js';
window.loadSwal = loadSwal;

import {
	initAnimations,
	animateText,
	setupGsap404,
} from './components/animations.js';
import { initToggleDarkMode } from './components/dark-mode.js';
import { initHeaderScroll, initDesktopMenu } from './components/header.js';
import { initMobileMenu } from './components/mobile-menu.js';
import { initPageLoader, shouldShowLoader } from './components/loader.js';
import { initAboutLacaHero } from './pages/about-laca.js';
import { initCommentForm } from './pages/comments.js';
import { initGuestbookComposer } from './pages/guestbook.js';
import { initFloatingContact } from './components/floating-contact.js';
import {
	initScrollReveal,
	initCounters,
	initRippleEffect,
} from './micro-interactions.js';
import { initReadingProgress } from './components/reading-progress.js';
import { initContactFormMultiSteps } from './components/contact-form-multistep.js';
import { initPostAudio } from './components/post-audio.js';
import { initNewsletterForms } from './components/newsletter-form.js';
import { initNotebookSearch } from './components/notebook-search.js';
import { initProfileCopyEmail } from './components/profile-hero.js';
import { initCopyLink } from './components/copy-link.js';
import { initArchiveInstantNav } from './components/archive-instant-nav.js';
import {
	initShopQuantityButtons,
	initHeaderCartSync,
} from './components/shop-qty.js';
import { initCartDrawer } from './components/cart-drawer.js';
import { initSepayPayment } from './components/sepay-payment.js';
import {
	initBackToTop,
	initCopyCode,
	initImageLightbox,
	initRatingStarsA11y,
	initAuthorAvatarFallback,
} from './components/ui-utilities.js';

gsap.registerPlugin( ScrollTrigger );

// ─── Device check ────────────────────────────────────────────────────────────
const isMobile =
	window.matchMedia && window.matchMedia( '(max-width: 768px)' ).matches;

// Show loader ngay trước DOMContentLoaded để tránh flash of content
if ( ! isMobile && shouldShowLoader() ) {
	document.documentElement.classList.add( 'loading' );
}

// ─── GSAP context — reverted on each navigation ───────────────────────────────
let gsapCtx;

// ─── Per-page features: re-run on every Barba navigation ─────────────────────
// Binds to content inside the Barba container. Previous GSAP context is reverted
// before each re-init to prevent stale ScrollTriggers and infinite tweens
// (e.g. 404 spaceman) from leaking across page navigations.
function initPageFeatures() {
	// Revert previous GSAP context: kills all tweens + ScrollTriggers from last page
	if ( gsapCtx ) {
		gsapCtx.revert();
	}

	gsapCtx = gsap.context( () => {
		if ( ! isMobile ) {
			setupGsap404();
			initAnimations();
			animateText();
		}
		initAboutLacaHero();
	} );

	// Scroll-reveal and counters must re-observe new DOM nodes on each navigation
	initScrollReveal();
	initCounters();

	initCommentForm();
	initGuestbookComposer();
	initReadingProgress();
	initContactFormMultiSteps();
	initCopyCode();
	initImageLightbox();
	initRatingStarsA11y();
	initAuthorAvatarFallback();
	initPostAudio();
	initNewsletterForms();
	initNotebookSearch();
	initProfileCopyEmail();
	initCopyLink();
	initSepayPayment();

	setTimeout( () => ScrollTrigger.refresh(), 500 );
}

/**
 * Re-initialize idempotent UI features inside a swapped DOM region
 * (e.g. instant archive navigation). Never re-binds document/window listeners.
 *
 * @param {Document|Element} root Swapped container element.
 */
export function initSwappedRegion( root = document ) {
	if ( ! root ) {
		return;
	}

	initScrollReveal( root );
	initCounters( root );
	initCopyCode( root );
	initImageLightbox( root );
	initRatingStarsA11y( root );
	initAuthorAvatarFallback( root );
	initNewsletterForms();
	initGuestbookComposer( root );
	initNotebookSearch( root );
	initProfileCopyEmail( root );

	// Ensure swapped images trigger a debounced layout refresh once decoded.
	let refreshTimer = null;
	const scheduleRefresh = () => {
		if ( refreshTimer ) {
			window.clearTimeout( refreshTimer );
		}
		refreshTimer = window.setTimeout( () => {
			refreshTimer = null;
			ScrollTrigger.refresh();
		}, 120 );
	};

	const imgs = root.querySelectorAll( 'img' );
	imgs.forEach( ( imgEl ) => {
		if ( ! imgEl.complete ) {
			imgEl.addEventListener( 'load', scheduleRefresh, { once: true } );
		}
	} );

	ScrollTrigger.refresh();
}

// ─── Bootstrap ───────────────────────────────────────────────────────────────
document.addEventListener( 'DOMContentLoaded', () => {
	// Persistent features: bind to header/nav elements that survive in-page swaps.
	// Called ONCE — safe to call again if needed.
	initHeaderScroll();
	initDesktopMenu();
	initMobileMenu();
	initToggleDarkMode();
	initBackToTop(); // single fixed button — must only run once
	initFloatingContact(); // bottom-right floating contact group — must only run once
	initArchiveInstantNav( initSwappedRegion ); // document-level delegation — must only run once
	initShopQuantityButtons(); // document-level delegation — must only run once
	initHeaderCartSync(); // page-cache-safe cart badge sync
	initCartDrawer(); // slide-over cart drawer — persistent outside swap region

	initPageFeatures();
	initPageLoader( isMobile );
} );
