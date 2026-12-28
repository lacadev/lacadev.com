/**
 * Core Block Extension: adds `lacaFont` decorative Vietnamese display font selector
 * to `core/quote`, `core/pullquote`, and `core/heading` without touching saved markup.
 *
 * Runs inside existing `theme-editor-js-bundle` (`dist/editor.js`).
 */

import { createElement as el, Fragment } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { addFilter } from '@wordpress/hooks';
import { createHigherOrderComponent } from '@wordpress/compose';
import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody } from '@wordpress/components';
import DisplayFontControl, {
	getDisplayFontMeta,
} from '../../../block-gutenberg/utils/display-font-control';

const TARGET_BLOCKS = [ 'core/quote', 'core/pullquote', 'core/heading' ];

// 1. Register `lacaFont` attribute (non-translatable, default '')
addFilter(
	'blocks.registerBlockType',
	'laca/display-font-attribute',
	( settings, name ) => {
		if ( ! TARGET_BLOCKS.includes( name ) ) {
			return settings;
		}
		return {
			...settings,
			attributes: {
				...( settings.attributes || {} ),
				lacaFont: {
					type: 'string',
					default: '',
				},
			},
		};
	}
);

// 2. Add "Font trang trí" InspectorControls panel
const withDisplayFontInspector = createHigherOrderComponent(
	( BlockEdit ) => ( props ) => {
		if ( ! TARGET_BLOCKS.includes( props.name ) ) {
			return el( BlockEdit, props );
		}

		const { attributes, setAttributes, name } = props;
		const { lacaFont = '', level = 2 } = attributes;
		const meta = getDisplayFontMeta( lacaFont );

		const isSmallHeading = name === 'core/heading' && Number( level ) >= 4;
		const isHeavyFont =
			meta && ( meta.group === 'poster' || meta.group === 'narrow' );

		let helpText = '';
		if ( isSmallHeading && isHeavyFont ) {
			helpText = __(
				'Lưu ý: font poster/hẹp đẹp nhất từ cỡ 28px trở lên (H1–H3).',
				'laca'
			);
		} else if ( meta && meta.thin && name !== 'core/heading' ) {
			helpText = __(
				'Font nét mảnh sẽ tự giữ cỡ tối thiểu 18px để dễ đọc.',
				'laca'
			);
		}

		return el(
			Fragment,
			null,
			el( BlockEdit, props ),
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{
						title: __( 'Font trang trí', 'laca' ),
						initialOpen: false,
					},
					el( DisplayFontControl, {
						label: __( 'Chọn font hiển thị', 'laca' ),
						value: lacaFont,
						defaultLabel: __( 'Font của theme', 'laca' ),
						help: helpText,
						onChange: ( val ) => setAttributes( { lacaFont: val } ),
					} )
				)
			)
		);
	},
	'withDisplayFontInspector'
);

addFilter(
	'editor.BlockEdit',
	'laca/display-font-inspector',
	withDisplayFontInspector
);

// 3. Live canvas preview in editor via BlockListBlock (does NOT mutate saved HTML)
const withDisplayFontPreview = createHigherOrderComponent(
	( BlockListBlock ) => ( props ) => {
		if ( ! TARGET_BLOCKS.includes( props.name ) ) {
			return el( BlockListBlock, props );
		}
		const slug = props.attributes?.lacaFont || '';
		const meta = getDisplayFontMeta( slug );
		if ( ! meta ) {
			return el( BlockListBlock, props );
		}

		const existingProps = props.wrapperProps || {};
		const extraClass = meta.thin
			? 'has-laca-font has-laca-font--thin'
			: 'has-laca-font';

		return el( BlockListBlock, {
			...props,
			className: props.className
				? `${ props.className } ${ extraClass }`
				: extraClass,
			wrapperProps: {
				...existingProps,
				style: {
					...( existingProps.style || {} ),
					'--laca-font': meta.stack,
					'--laca-font-weight': String( meta.weight ),
				},
			},
		} );
	},
	'withDisplayFontPreview'
);

addFilter(
	'editor.BlockListBlock',
	'laca/display-font-preview',
	withDisplayFontPreview
);
