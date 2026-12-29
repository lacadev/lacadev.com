/**
 * Entry point for in-Media-Library 3D LUT grading:
 * - Extends wp.media.view.Attachment.Details & TwoColumn (Media Library grid, post/block editors, Theme Options)
 * - Binds the button on the single attachment edit screen (post.php?post=ID&action=edit)
 */

import { openLutModal } from './modal';

function getConfig() {
	return window.lacaLutGrading || {};
}

function bustImageElements( oldUrl, newUrl ) {
	if ( ! oldUrl || ! newUrl ) {
		return;
	}
	const cleanOld = oldUrl.split( '?' )[ 0 ];
	document.querySelectorAll( 'img' ).forEach( ( img ) => {
		const src = img.getAttribute( 'src' ) || '';
		if ( src && src.split( '?' )[ 0 ] === cleanOld ) {
			img.setAttribute( 'src', newUrl );
		}
	} );
}

function attachMediaButton( view ) {
	const cfg = getConfig();
	const allowed = Array.isArray( cfg.allowedMimes )
		? cfg.allowedMimes
		: [ 'image/jpeg', 'image/png', 'image/webp' ];
	const i18n = cfg.i18n || {};

	const model = view.model;
	if ( ! model || typeof model.get !== 'function' ) {
		return;
	}

	const mime = model.get( 'mime' );
	const nonces = model.get( 'nonces' );
	if ( ! allowed.includes( mime ) || ! nonces || ! nonces.update ) {
		return;
	}

	const root = view.el;
	if ( ! root || root.querySelector( '.laca-lut-trigger' ) ) {
		return;
	}

	const editLink =
		root.querySelector( 'a.edit-attachment' ) ||
		root.querySelector( '.edit-attachment' ) ||
		root.querySelector( '.actions' );

	if ( ! editLink ) {
		return;
	}

	const btn = document.createElement( 'button' );
	btn.type = 'button';
	const isTwoColumn = Boolean( root.querySelector( '.attachment-actions' ) );
	btn.className = isTwoColumn
		? 'button laca-lut-trigger'
		: 'button-link laca-lut-trigger';
	btn.textContent = i18n.openButton || 'Chỉnh màu (LUT)';

	btn.addEventListener( 'click', ( e ) => {
		e.preventDefault();
		const id = model.get( 'id' );
		const url = model.get( 'url' );
		const title = model.get( 'title' ) || model.get( 'filename' ) || '';

		openLutModal( {
			id,
			url,
			mime,
			title,
			onApplied( payload ) {
				if ( payload && payload.url ) {
					bustImageElements( url, payload.url );
				}
				if ( typeof model.fetch === 'function' ) {
					model.fetch( {
						success() {
							if ( payload && payload.url ) {
								model.set( 'url', payload.url );
							}
							if (
								payload &&
								payload.sizes &&
								typeof payload.sizes === 'object'
							) {
								const currentSizes = Object.assign(
									{},
									model.get( 'sizes' ) || {}
								);
								Object.keys( payload.sizes ).forEach( ( k ) => {
									currentSizes[ k ] = Object.assign(
										{},
										currentSizes[ k ] || {},
										payload.sizes[ k ]
									);
								} );
								model.set( 'sizes', currentSizes );
							}
							if ( typeof view.render === 'function' ) {
								view.render();
							}
						},
					} );
				}
			},
		} );
	} );

	if ( editLink.classList.contains( 'actions' ) ) {
		editLink.appendChild( btn );
	} else {
		editLink.insertAdjacentElement( 'afterend', btn );
	}
}

function patchWpMediaViews() {
	if (
		! window.wp ||
		! window.wp.media ||
		! window.wp.media.view ||
		! window.wp.media.view.Attachment ||
		! window.wp.media.view.Attachment.Details
	) {
		return;
	}

	const Details = window.wp.media.view.Attachment.Details;
	if ( ! Details.prototype.__lacaLutPatched ) {
		const origRender = Details.prototype.render;
		Details.prototype.render = function renderWithLut( ...args ) {
			const result = origRender.apply( this, args );
			attachMediaButton( this );
			return result;
		};
		Details.prototype.__lacaLutPatched = true;
	}

	const TwoColumn = Details.TwoColumn;
	if ( TwoColumn && ! TwoColumn.prototype.__lacaLutPatched ) {
		const origTwoColRender = TwoColumn.prototype.render;
		TwoColumn.prototype.render = function renderTwoColWithLut( ...args ) {
			const result = origTwoColRender.apply( this, args );
			attachMediaButton( this );
			return result;
		};
		TwoColumn.prototype.__lacaLutPatched = true;
	}
}

function bindEditScreenButtons() {
	document.addEventListener( 'click', ( e ) => {
		const btn = e.target.closest( '.laca-lut-open-btn' );
		if ( ! btn ) {
			return;
		}
		e.preventDefault();
		const id = parseInt(
			btn.getAttribute( 'data-attachment-id' ) || '0',
			10
		);
		const url = btn.getAttribute( 'data-attachment-url' ) || '';
		const mime = btn.getAttribute( 'data-attachment-mime' ) || '';
		const title = btn.getAttribute( 'data-attachment-title' ) || '';
		if ( ! id || ! url ) {
			return;
		}

		openLutModal( {
			id,
			url,
			mime,
			title,
			onApplied( payload ) {
				if ( payload && payload.url ) {
					btn.setAttribute( 'data-attachment-url', payload.url );
					bustImageElements( url, payload.url );
					const editImg = document.querySelector(
						'.wp_attachment_image img.thumbnail'
					);
					if ( editImg ) {
						const targetUrl =
							( payload.sizes &&
								payload.sizes.large &&
								payload.sizes.large.url ) ||
							( payload.sizes &&
								payload.sizes.medium &&
								payload.sizes.medium.url ) ||
							payload.url;
						editImg.setAttribute( 'src', targetUrl );
					}
				}
			},
		} );
	} );
}

function init() {
	patchWpMediaViews();
	bindEditScreenButtons();
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', init );
} else {
	init();
}
