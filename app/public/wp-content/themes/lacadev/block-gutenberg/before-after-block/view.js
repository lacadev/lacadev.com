( function () {
	const initStage = ( stage ) => {
		if ( ! stage || stage.dataset.baReady === '1' ) {
			return;
		}
		stage.dataset.baReady = '1';
		const range = stage.querySelector( '[data-ba-range]' );
		if ( ! range ) {
			return;
		}
		const beforeLabel = stage.dataset.beforeLabel || '';
		const afterLabel = stage.dataset.afterLabel || '';
		const tpl = stage.dataset.valuetextTpl || '%1$d%%';

		const update = () => {
			const val = Math.max(
				0,
				Math.min( 100, Number( range.value ) || 0 )
			);
			stage.style.setProperty( '--ba-pos', `${ val }%` );
			range.setAttribute(
				'aria-valuetext',
				tpl
					.replace( '%1$d', String( val ) )
					.replace( '%2$s', beforeLabel )
					.replace( '%3$s', afterLabel )
			);
		};

		range.addEventListener( 'input', update );
		range.addEventListener( 'change', update );
		update();
	};

	const boot = () => {
		document.querySelectorAll( '[data-before-after]' ).forEach( initStage );
	};

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
