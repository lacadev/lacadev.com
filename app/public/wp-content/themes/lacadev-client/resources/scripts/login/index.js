/* eslint-disable no-console, no-unused-vars, no-alert */
// eslint-disable-next-line no-unused-vars
import '@styles/login';
import { initLoginSky } from './sky';

document.addEventListener( 'DOMContentLoaded', () => {
	initLoginSky();

	const dynamicConfig = window.loginI18n || {};
	const loginHeaderLink = document.querySelector( '#login h1 a' );
	if ( loginHeaderLink ) {
		if ( dynamicConfig.homeUrl ) {
			loginHeaderLink.setAttribute( 'href', dynamicConfig.homeUrl );
		}
		loginHeaderLink.removeAttribute( 'target' );
		if ( dynamicConfig.logoUrl ) {
			loginHeaderLink.style.backgroundImage = `url("${ dynamicConfig.logoUrl }")`;
		}
	}

	// 1. CÂU CHỮ — lấy từ PHP (__() + .po, có thể ghi đè ở Theme Options), không ghi cứng ở JS
	const currentLang = document.documentElement.lang.includes( 'en' )
		? 'en'
		: 'vi';
	// Parent PHP < 3.7 chưa có `strings` → đọc `locales[lang]` kiểu cũ (câu chào dạng HTML có <br />)
	const legacyLocale = ( dynamicConfig.locales || {} )[ currentLang ];
	const i18n = dynamicConfig.strings || { ...( legacyLocale || {} ) };
	if ( ! dynamicConfig.strings && i18n.welcomeText ) {
		i18n.welcomeText = i18n.welcomeText.replace( /<br\s*\/?>/gi, '' );
	}

	const setLabelText = ( label, text ) => {
		if ( label && text && label.childNodes && label.childNodes[ 0 ] ) {
			label.childNodes[ 0 ].textContent = text;
		}
	};

	const loginForm = document.getElementById( 'loginform' );
	const registerForm = document.getElementById( 'registerform' );
	const lostForm = document.getElementById( 'lostpasswordform' );

	if ( loginForm ) {
		setLabelText(
			loginForm.querySelector( 'label[for="user_login"]' ),
			i18n.userLabel
		);
		const userLogin = loginForm.querySelector( '#user_login' );
		if ( userLogin && i18n.userPlaceholder ) {
			userLogin.setAttribute( 'placeholder', i18n.userPlaceholder );
		}

		setLabelText(
			loginForm.querySelector( 'label[for="user_pass"]' ),
			i18n.passLabel
		);
		const userPass = loginForm.querySelector( '#user_pass' );
		if ( userPass && i18n.passPlaceholder ) {
			userPass.setAttribute( 'placeholder', i18n.passPlaceholder );
		}
	}

	if ( registerForm ) {
		setLabelText(
			registerForm.querySelector( 'label[for="user_login"]' ),
			i18n.registerUserLabel
		);
		const regUser = registerForm.querySelector( '#user_login' );
		if ( regUser && i18n.registerUserPlaceholder ) {
			regUser.setAttribute( 'placeholder', i18n.registerUserPlaceholder );
		}

		setLabelText(
			registerForm.querySelector( 'label[for="user_email"]' ),
			i18n.registerEmailLabel
		);
		const regEmail = registerForm.querySelector( '#user_email' );
		if ( regEmail && i18n.registerEmailPlaceholder ) {
			regEmail.setAttribute(
				'placeholder',
				i18n.registerEmailPlaceholder
			);
		}
	}

	if ( lostForm ) {
		setLabelText(
			lostForm.querySelector( 'label[for="user_login"]' ),
			i18n.lostUserLabel
		);
	}

	// Rename footer links according to target action
	document.querySelectorAll( '#nav a' ).forEach( ( link ) => {
		try {
			const url = new URL( link.href, window.location.href );
			const action = url.searchParams.get( 'action' );
			if ( action === 'lostpassword' ) {
				if ( i18n.forgetPwd ) {
					link.textContent = i18n.forgetPwd;
				}
			} else if (
				action === 'login' ||
				( ! action && url.pathname.endsWith( 'wp-login.php' ) )
			) {
				if ( i18n.loginLink ) {
					link.textContent = i18n.loginLink;
				}
			}
		} catch ( err ) {
			// Ignore malformed href
		}
	} );

	const backLink = document.querySelector( '#backtoblog a' );
	if ( backLink && i18n.backToBlog ) {
		backLink.textContent = i18n.backToBlog;
	}

	// Move links into a horizontal container
	const nav = document.getElementById( 'nav' );
	const back = document.getElementById( 'backtoblog' );
	const loginDiv = document.getElementById( 'login' );

	if ( nav && back && loginDiv ) {
		const footerLinks = document.createElement( 'div' );
		footerLinks.className = 'login-footer-links';
		footerLinks.appendChild( nav );
		footerLinks.appendChild( back );
		loginDiv.appendChild( footerLinks );
	}

	// 2. CUSTOM LANGUAGE TOGGLE
	const switcher = document.querySelector( '.language-switcher' );
	const switcherForm = document.querySelector( '.language-switcher form' );
	const switcherSelect = document.querySelector(
		'.language-switcher select'
	);

	if ( switcher && loginDiv ) {
		// Place toggle ABOVE the form/logo
		loginDiv.prepend( switcher );

		if ( switcherForm && switcherSelect ) {
			const langWrapper = document.createElement( 'div' );
			langWrapper.className = 'alp-lang-toggle';

			[
				[ 'vi', 'vi', i18n.langVi ],
				[ 'en_US', 'en', i18n.langEn ],
			].forEach( ( [ value, code, label ] ) => {
				const btn = document.createElement( 'button' );
				btn.type = 'button';
				btn.dataset.lang = value;
				btn.textContent = label || code;
				if ( currentLang === code ) {
					btn.classList.add( 'active' );
				}
				langWrapper.appendChild( btn );
			} );

			switcherForm.appendChild( langWrapper );

			langWrapper.querySelectorAll( 'button' ).forEach( ( btn ) => {
				btn.addEventListener( 'click', ( e ) => {
					const targetLang = e.target.getAttribute( 'data-lang' );
					if ( switcherSelect.value !== targetLang ) {
						switcherSelect.value = targetLang;
						switcherForm.submit();
					}
				} );
			} );
		}
	}

	// 3. TYPEWRITER EFFECT
	const welcomeDiv = document.createElement( 'div' );
	welcomeDiv.className = 'welcome';

	const logo = document.querySelector( '#login h1' );
	if ( logo ) {
		logo.insertAdjacentElement( 'afterend', welcomeDiv );
	}

	const welcomeText = i18n.welcomeText || '';
	let charIndex = 0;

	// Gõ từng ký tự bằng text node; '\n' thành <br> — không dùng innerHTML
	function typeWriter() {
		if ( charIndex < welcomeText.length ) {
			const ch = welcomeText.charAt( charIndex );
			if ( ch === '\n' ) {
				welcomeDiv.appendChild( document.createElement( 'br' ) );
			} else if ( ch !== '\r' ) {
				welcomeDiv.appendChild( document.createTextNode( ch ) );
			}
			charIndex++;

			const speed = Math.random() * ( 150 - 50 ) + 50;
			setTimeout( typeWriter, speed );
		} else {
			welcomeDiv.classList.add( 'typed-done' );
		}
	}

	setTimeout( typeWriter, 600 );
} );
