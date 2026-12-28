import { createElement as el } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { SelectControl } from '@wordpress/components';

export function getDisplayFontsList() {
	if (
		typeof window !== 'undefined' &&
		Array.isArray( window.lacaDisplayFonts )
	) {
		return window.lacaDisplayFonts;
	}
	return [];
}

export function getDisplayFontMeta( slug ) {
	if ( ! slug ) {
		return null;
	}
	return getDisplayFontsList().find( ( item ) => item.slug === slug ) || null;
}

export function getDisplayFontStyle( slug ) {
	const meta = getDisplayFontMeta( slug );
	if ( ! meta ) {
		return {};
	}
	return {
		fontFamily: meta.stack,
		fontWeight: meta.weight,
		fontSynthesis: 'none',
	};
}

/**
 * Shared SelectControl with <optgroup> grouped decorative Vietnamese fonts.
 * Reads exclusively from `window.lacaDisplayFonts` (PHP single source of truth).
 * Uses native <select> via SelectControl children so arrow keys preview immediately.
 *
 * @param {Object}   props
 * @param {string}   props.label          Control label.
 * @param {string}   props.value          Selected font slug ('' = default).
 * @param {Function} props.onChange       Change handler receiving new slug.
 * @param {string}   [props.help]         Optional helper text.
 * @param {string[]} [props.groups]       Optional whitelist of group keys ('hand'|'caps'|'poster'|'narrow'|'round').
 * @param {string}   [props.defaultLabel] Label for empty '' option.
 */
export default function DisplayFontControl( {
	label,
	value = '',
	onChange,
	help,
	groups,
	defaultLabel,
} ) {
	const allFonts = getDisplayFontsList();
	const allowed =
		Array.isArray( groups ) && groups.length > 0 ? groups : null;

	const grouped = [];
	const groupMap = {};

	allFonts.forEach( ( font ) => {
		if ( allowed && ! allowed.includes( font.group ) ) {
			return;
		}
		if ( ! groupMap[ font.group ] ) {
			groupMap[ font.group ] = {
				key: font.group,
				label: font.groupLabel || font.group,
				items: [],
			};
			grouped.push( groupMap[ font.group ] );
		}
		groupMap[ font.group ].items.push( font );
	} );

	const emptyLabel = defaultLabel || __( 'Mặc định (theo bố cục)', 'laca' );

	const flatValues = [ '' ];
	grouped.forEach( ( grp ) => {
		grp.items.forEach( ( item ) => {
			flatValues.push( item.slug );
		} );
	} );

	const handleKeyDown = ( event ) => {
		if ( event.key !== 'ArrowDown' && event.key !== 'ArrowUp' ) {
			return;
		}
		event.preventDefault();
		const idx = flatValues.indexOf( value || '' );
		const delta = event.key === 'ArrowDown' ? 1 : -1;
		const nextIdx = Math.max(
			0,
			Math.min( flatValues.length - 1, ( idx < 0 ? 0 : idx ) + delta )
		);
		if ( nextIdx !== idx ) {
			onChange( flatValues[ nextIdx ] );
		}
	};

	return el(
		SelectControl,
		{
			label,
			value: value || '',
			onChange: ( val ) => onChange( val || '' ),
			onKeyDown: handleKeyDown,
			help,
		},
		el( 'option', { value: '' }, emptyLabel ),
		grouped.map( ( grp ) =>
			el(
				'optgroup',
				{ key: grp.key, label: grp.label },
				grp.items.map( ( item ) =>
					el(
						'option',
						{ key: item.slug, value: item.slug },
						item.label
					)
				)
			)
		)
	);
}
