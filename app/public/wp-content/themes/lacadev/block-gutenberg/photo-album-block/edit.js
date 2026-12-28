import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import {
	useBlockProps,
	InspectorControls,
	MediaUpload,
	MediaUploadCheck,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	RangeControl,
	TextControl,
	TextareaControl,
	ToggleControl,
	Button,
	Notice,
	Disabled,
} from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import DisplayFontControl from '../utils/display-font-control';
import {
	ResponsiveRangeControl,
	ResponsiveSelectControl,
} from '../utils/inspector-panels';

const FRAME_ALIGN_OPTIONS = [
	{ label: __( 'Trái', 'laca' ), value: 'left' },
	{ label: __( 'Giữa', 'laca' ), value: 'center' },
	{ label: __( 'Phải', 'laca' ), value: 'right' },
];

const MARGIN_MAP = {
	left: '0 auto 0 0',
	center: '0 auto',
	right: '0 0 0 auto',
};

const MAX_WIDTH_KEYS = {
	pc: 'maxWidth',
	tablet: 'maxWidthTablet',
	mobile: 'maxWidthMobile',
};

const CONTENT_ALIGN_KEYS = {
	pc: 'contentAlign',
	tablet: 'contentAlignTablet',
	mobile: 'contentAlignMobile',
};

const LAYOUT_DEFAULT_CAPS = {
	trio: 3,
	wave: 4,
	torn: 4,
	slanted: 5,
	bigword: 6,
	poster: 6,
	scrapbook: 7,
	diary: 8,
	'dated-grid': 9,
};

const LAYOUT_RANGE_LABELS = {
	mosaic: '5–12',
	masonry: '6+',
	scrapbook: '3–7',
	torn: '3–4',
	filmstrip: '4–8',
	strip: '5+',
	'dated-grid': '3–9',
	poster: '4–6',
	diary: '5–8',
	slanted: '4–5',
	trio: '3',
	wave: '4',
	bigword: '4–6',
};

const LEGACY_WIDTH_MAP = {
	content: 55,
	wide: 90,
	full: 100,
};

function normalizeWidth( raw, fallback ) {
	if ( typeof raw === 'string' && LEGACY_WIDTH_MAP[ raw ] !== undefined ) {
		return LEGACY_WIDTH_MAP[ raw ];
	}
	const num = Number( raw );
	if ( Number.isFinite( num ) && num > 0 ) {
		return Math.max( 20, Math.min( 100, Math.round( num ) ) );
	}
	return fallback;
}

const LAYOUT_OPTIONS = [
	{
		value: 'mosaic',
		label: __( 'Lưới khảm', 'laca' ),
		min: 5,
		max: 12,
		hint: __( 'Đẹp nhất với 5–12 ảnh.', 'laca' ),
		icon: (
			<svg viewBox="0 0 48 36" fill="none" aria-hidden="true">
				<rect
					x="2"
					y="2"
					width="21"
					height="20"
					fill="currentColor"
					opacity="0.22"
					stroke="currentColor"
					strokeWidth="1.2"
				/>
				<rect
					x="25"
					y="2"
					width="21"
					height="9"
					fill="currentColor"
					opacity="0.14"
					stroke="currentColor"
					strokeWidth="1.2"
				/>
				<rect
					x="25"
					y="13"
					width="21"
					height="9"
					fill="currentColor"
					opacity="0.14"
					stroke="currentColor"
					strokeWidth="1.2"
				/>
				<rect
					x="2"
					y="24"
					width="21"
					height="10"
					fill="currentColor"
					opacity="0.14"
					stroke="currentColor"
					strokeWidth="1.2"
				/>
				<rect
					x="25"
					y="24"
					width="21"
					height="10"
					fill="currentColor"
					opacity="0.14"
					stroke="currentColor"
					strokeWidth="1.2"
				/>
			</svg>
		),
	},
	{
		value: 'masonry',
		label: __( 'Cột so le', 'laca' ),
		min: 6,
		max: 24,
		hint: __( 'Đẹp nhất với 6+ ảnh (giữ tỉ lệ gốc).', 'laca' ),
		icon: (
			<svg viewBox="0 0 48 36" fill="none" aria-hidden="true">
				<rect
					x="2"
					y="2"
					width="13"
					height="18"
					fill="currentColor"
					opacity="0.2"
					stroke="currentColor"
					strokeWidth="1.2"
				/>
				<rect
					x="2"
					y="22"
					width="13"
					height="12"
					fill="currentColor"
					opacity="0.12"
					stroke="currentColor"
					strokeWidth="1.2"
				/>
				<rect
					x="17.5"
					y="2"
					width="13"
					height="12"
					fill="currentColor"
					opacity="0.12"
					stroke="currentColor"
					strokeWidth="1.2"
				/>
				<rect
					x="17.5"
					y="16"
					width="13"
					height="18"
					fill="currentColor"
					opacity="0.2"
					stroke="currentColor"
					strokeWidth="1.2"
				/>
				<rect
					x="33"
					y="2"
					width="13"
					height="15"
					fill="currentColor"
					opacity="0.2"
					stroke="currentColor"
					strokeWidth="1.2"
				/>
				<rect
					x="33"
					y="19"
					width="13"
					height="15"
					fill="currentColor"
					opacity="0.12"
					stroke="currentColor"
					strokeWidth="1.2"
				/>
			</svg>
		),
	},
	{
		value: 'scrapbook',
		label: __( 'Nhật ký dán ảnh', 'laca' ),
		min: 3,
		max: 7,
		hint: __(
			'Đẹp nhất với 3–7 ảnh (polaroid 3 cỡ chồng lên nhau).',
			'laca'
		),
		icon: (
			<svg viewBox="0 0 48 36" fill="none" aria-hidden="true">
				<g transform="rotate(-7 15 15)">
					<rect
						x="4"
						y="4"
						width="20"
						height="22"
						fill="currentColor"
						opacity="0.15"
						stroke="currentColor"
						strokeWidth="1.2"
					/>
					<rect
						x="3"
						y="2"
						width="8"
						height="3"
						fill="currentColor"
						opacity="0.45"
					/>
				</g>
				<g transform="rotate(6 33 20)">
					<rect
						x="22"
						y="9"
						width="21"
						height="23"
						fill="currentColor"
						opacity="0.22"
						stroke="currentColor"
						strokeWidth="1.2"
					/>
					<rect
						x="34"
						y="7"
						width="8"
						height="3"
						fill="currentColor"
						opacity="0.45"
					/>
				</g>
			</svg>
		),
	},
	{
		value: 'torn',
		label: __( 'Collage giấy xé', 'laca' ),
		min: 3,
		max: 4,
		hint: __( 'Đẹp nhất với 3–4 ảnh (ảnh viền xé + dải ghi chú).', 'laca' ),
		icon: (
			<svg viewBox="0 0 48 36" fill="none" aria-hidden="true">
				<polygon
					points="3,3 23,2 24,14 2,15"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1.1"
				/>
				<polygon
					points="26,4 46,3 45,15 25,14"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1.1"
				/>
				<path
					d="M2 18 L10 17 L18 19 L28 17 L38 19 L46 18 L46 23 L38 24 L28 22 L18 24 L10 22 L2 23 Z"
					fill="currentColor"
					opacity="0.38"
				/>
				<polygon
					points="3,26 24,25 23,34 2,34"
					fill="currentColor"
					opacity="0.14"
					stroke="currentColor"
					strokeWidth="1.1"
				/>
				<polygon
					points="26,25 46,26 45,34 25,33"
					fill="currentColor"
					opacity="0.14"
					stroke="currentColor"
					strokeWidth="1.1"
				/>
			</svg>
		),
	},
	{
		value: 'filmstrip',
		label: __( 'Dải chữ dọc', 'laca' ),
		min: 4,
		max: 8,
		hint: __(
			'Đẹp nhất với 4–8 ảnh (chữ dọc bên trái + tiêu đề lớn).',
			'laca'
		),
		icon: (
			<svg viewBox="0 0 48 36" fill="none" aria-hidden="true">
				<line
					x1="5"
					y1="4"
					x2="5"
					y2="26"
					stroke="currentColor"
					strokeWidth="2"
					strokeDasharray="2 2"
				/>
				<rect
					x="11"
					y="3"
					width="16"
					height="19"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1.2"
				/>
				<rect
					x="30"
					y="7"
					width="16"
					height="19"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1.2"
				/>
				<rect
					x="11"
					y="30"
					width="24"
					height="3"
					fill="currentColor"
					opacity="0.45"
				/>
			</svg>
		),
	},
	{
		value: 'strip',
		label: __( 'Dải ngang cuộn', 'laca' ),
		min: 5,
		max: 24,
		hint: __( 'Đẹp nhất với 5+ ảnh (cuộn ngang có nút ‹ ›).', 'laca' ),
		icon: (
			<svg viewBox="0 0 48 36" fill="none" aria-hidden="true">
				<rect
					x="2"
					y="8"
					width="14"
					height="20"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1.2"
				/>
				<rect
					x="18"
					y="8"
					width="14"
					height="20"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1.2"
				/>
				<rect
					x="34"
					y="8"
					width="12"
					height="20"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1.2"
				/>
			</svg>
		),
	},
	{
		value: 'dated-grid',
		label: __( 'Nhật ký theo ngày', 'laca' ),
		min: 3,
		max: 9,
		hint: __(
			'Đẹp nhất với 3–9 ảnh (ảnh cùng chú thích liên tiếp gom thành nhóm địa điểm).',
			'laca'
		),
		icon: (
			<svg viewBox="0 0 48 36" fill="none" aria-hidden="true">
				<rect
					x="2"
					y="3"
					width="10"
					height="4"
					fill="currentColor"
					opacity="0.6"
				/>
				<rect
					x="15"
					y="3"
					width="9"
					height="13"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1.1"
				/>
				<rect
					x="26"
					y="3"
					width="9"
					height="13"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1.1"
				/>
				<rect
					x="37"
					y="3"
					width="9"
					height="13"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1.1"
				/>
				<rect
					x="2"
					y="20"
					width="10"
					height="4"
					fill="currentColor"
					opacity="0.6"
				/>
				<rect
					x="15"
					y="20"
					width="9"
					height="13"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1.1"
				/>
				<rect
					x="26"
					y="20"
					width="9"
					height="13"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1.1"
				/>
				<rect
					x="37"
					y="20"
					width="9"
					height="13"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1.1"
				/>
			</svg>
		),
	},
	{
		value: 'poster',
		label: __( 'Poster chữ lớn', 'laca' ),
		min: 4,
		max: 6,
		hint: __(
			'Đẹp nhất với 4–6 ảnh (cột trái chữ xếp chồng bằng dấu |, cột phải 2 cột ảnh so le).',
			'laca'
		),
		icon: (
			<svg viewBox="0 0 48 36" fill="none" aria-hidden="true">
				<rect
					x="2"
					y="14"
					width="16"
					height="4"
					fill="currentColor"
					opacity="0.65"
				/>
				<rect
					x="2"
					y="20"
					width="14"
					height="4"
					fill="currentColor"
					opacity="0.65"
				/>
				<rect
					x="2"
					y="26"
					width="12"
					height="4"
					fill="currentColor"
					opacity="0.35"
				/>
				<rect
					x="21"
					y="2"
					width="11"
					height="15"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1.1"
				/>
				<rect
					x="21"
					y="19"
					width="11"
					height="15"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1.1"
				/>
				<rect
					x="35"
					y="7"
					width="11"
					height="15"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1.1"
				/>
				<rect
					x="35"
					y="24"
					width="11"
					height="10"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1.1"
				/>
			</svg>
		),
	},
	{
		value: 'diary',
		label: __( 'Travel diary', 'laca' ),
		min: 5,
		max: 8,
		hint: __(
			'Đẹp nhất với 5–8 ảnh (lưới vuông 3×3 phẳng, ô giữa chứa tiêu đề và ghi chú).',
			'laca'
		),
		icon: (
			<svg viewBox="0 0 48 36" fill="none" aria-hidden="true">
				<rect
					x="3"
					y="2"
					width="12"
					height="9"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1"
				/>
				<rect
					x="18"
					y="2"
					width="12"
					height="9"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1"
				/>
				<rect
					x="33"
					y="2"
					width="12"
					height="9"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1"
				/>
				<rect
					x="3"
					y="13.5"
					width="12"
					height="9"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1"
				/>
				<rect
					x="18"
					y="13.5"
					width="12"
					height="9"
					fill="currentColor"
					opacity="0.4"
					stroke="currentColor"
					strokeWidth="1"
				/>
				<rect
					x="33"
					y="13.5"
					width="12"
					height="9"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1"
				/>
				<rect
					x="3"
					y="25"
					width="12"
					height="9"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1"
				/>
				<rect
					x="18"
					y="25"
					width="12"
					height="9"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1"
				/>
				<rect
					x="33"
					y="25"
					width="12"
					height="9"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1"
				/>
			</svg>
		),
	},
	{
		value: 'slanted',
		label: __( 'Khung cắt chéo', 'laca' ),
		min: 4,
		max: 5,
		hint: __(
			'Đẹp nhất với 4–5 ảnh (một dải ngang có khe cắt chéo 6° song song).',
			'laca'
		),
		icon: (
			<svg viewBox="0 0 48 36" fill="none" aria-hidden="true">
				<rect
					x="2"
					y="2"
					width="18"
					height="3"
					fill="currentColor"
					opacity="0.55"
				/>
				<polygon
					points="2,9 13,9 11,33 2,33"
					fill="currentColor"
					opacity="0.2"
					stroke="currentColor"
					strokeWidth="1"
				/>
				<polygon
					points="15,9 24,9 22,33 13,33"
					fill="currentColor"
					opacity="0.16"
					stroke="currentColor"
					strokeWidth="1"
				/>
				<polygon
					points="26,9 35,9 33,33 24,33"
					fill="currentColor"
					opacity="0.2"
					stroke="currentColor"
					strokeWidth="1"
				/>
				<polygon
					points="37,9 46,9 46,33 35,33"
					fill="currentColor"
					opacity="0.16"
					stroke="currentColor"
					strokeWidth="1"
				/>
			</svg>
		),
	},
	{
		value: 'trio',
		label: __( 'Bộ ba tối giản', 'laca' ),
		min: 3,
		max: 3,
		hint: __(
			'Đẹp nhất với 3 ảnh (1 ảnh đứng 4:5 bên trái + 2 ảnh ngang 3:2 và tiêu đề bên phải).',
			'laca'
		),
		icon: (
			<svg viewBox="0 0 48 36" fill="none" aria-hidden="true">
				<rect
					x="2"
					y="2"
					width="24"
					height="31"
					fill="currentColor"
					opacity="0.22"
					stroke="currentColor"
					strokeWidth="1.2"
				/>
				<rect
					x="29"
					y="7"
					width="17"
					height="10"
					fill="currentColor"
					opacity="0.16"
					stroke="currentColor"
					strokeWidth="1.1"
				/>
				<rect
					x="29"
					y="19"
					width="17"
					height="10"
					fill="currentColor"
					opacity="0.16"
					stroke="currentColor"
					strokeWidth="1.1"
				/>
				<rect
					x="29"
					y="31"
					width="13"
					height="3"
					fill="currentColor"
					opacity="0.5"
				/>
			</svg>
		),
	},
	{
		value: 'wave',
		label: __( 'Dải sóng', 'laca' ),
		min: 4,
		max: 4,
		hint: __(
			'Đẹp nhất với 4 ảnh (lưới 2×2 + một dòng chữ uốn nhẹ ở giữa).',
			'laca'
		),
		icon: (
			<svg viewBox="0 0 48 36" fill="none" aria-hidden="true">
				<rect
					x="2"
					y="2"
					width="20"
					height="12"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1.1"
				/>
				<rect
					x="26"
					y="2"
					width="20"
					height="12"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1.1"
				/>
				<path
					d="M6 19 Q16 16.5 24 18.5 T42 18"
					stroke="currentColor"
					strokeWidth="1.6"
					fill="none"
					opacity="0.7"
				/>
				<rect
					x="2"
					y="22"
					width="20"
					height="12"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1.1"
				/>
				<rect
					x="26"
					y="22"
					width="20"
					height="12"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1.1"
				/>
			</svg>
		),
	},
	{
		value: 'bigword',
		label: __( 'Chữ dọc lớn', 'laca' ),
		min: 4,
		max: 6,
		hint: __(
			'Đẹp nhất với 4–6 ảnh (cột chữ dọc tách riêng bên trái + lưới 3 cột ảnh bên phải).',
			'laca'
		),
		icon: (
			<svg viewBox="0 0 48 36" fill="none" aria-hidden="true">
				<rect
					x="3"
					y="3"
					width="5"
					height="30"
					fill="currentColor"
					opacity="0.65"
				/>
				<rect
					x="12"
					y="3"
					width="10"
					height="14"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1"
				/>
				<rect
					x="24"
					y="3"
					width="10"
					height="14"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1"
				/>
				<rect
					x="36"
					y="3"
					width="10"
					height="14"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1"
				/>
				<rect
					x="12"
					y="19"
					width="10"
					height="14"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1"
				/>
				<rect
					x="24"
					y="19"
					width="10"
					height="14"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1"
				/>
				<rect
					x="36"
					y="19"
					width="10"
					height="14"
					fill="currentColor"
					opacity="0.18"
					stroke="currentColor"
					strokeWidth="1"
				/>
			</svg>
		),
	},
];

export default function Edit( { attributes, setAttributes } ) {
	const {
		images = [],
		layout = 'mosaic',
		title = '',
		note = '',
		meta = '',
		tone = 'color',
		showCaptions = false,
		lightbox = true,
		showAll = false,
		visibleCount = 0,
		maxWidth = 70,
		maxWidthTablet = 100,
		maxWidthMobile = 100,
		contentAlign = 'center',
		contentAlignTablet = 'center',
		contentAlignMobile = 'center',
		headAlign = 'left',
		titleFont = '',
		noteFont = '',
		captionFont = '',
		wordFont = '',
	} = attributes;

	const [ openIndex, setOpenIndex ] = useState( 0 );
	const [ dragIndex, setDragIndex ] = useState( -1 );

	const mwPc = normalizeWidth( maxWidth, 70 );
	const mwTablet = normalizeWidth( maxWidthTablet, 100 );
	const mwMobile = normalizeWidth( maxWidthMobile, 100 );
	const alignPc = MARGIN_MAP[ contentAlign ] ? contentAlign : 'center';
	const alignTablet = MARGIN_MAP[ contentAlignTablet ]
		? contentAlignTablet
		: 'center';
	const alignMobile = MARGIN_MAP[ contentAlignMobile ]
		? contentAlignMobile
		: 'center';
	const effectiveHeadAlign = headAlign === 'center' ? 'center' : 'left';

	const responsiveVars = {
		'--mw-pc': `${ mwPc }%`,
		'--mw-tablet': `${ mwTablet }%`,
		'--mw-mobile': `${ mwMobile }%`,
		'--align-margin-pc': MARGIN_MAP[ alignPc ],
		'--align-margin-tablet': MARGIN_MAP[ alignTablet ],
		'--align-margin-mobile': MARGIN_MAP[ alignMobile ],
	};

	const blockProps = useBlockProps( {
		className: 'block-photo-album-editor-wrap',
	} );

	const thumbMap = useSelect(
		( select ) => {
			const core = select( coreStore );
			const map = {};
			images.forEach( ( img ) => {
				if ( img?.id ) {
					const media = core.getMedia( img.id );
					const url =
						media?.media_details?.sizes?.thumbnail?.source_url ||
						media?.media_details?.sizes?.medium?.source_url ||
						media?.source_url ||
						'';
					if ( url ) {
						map[ img.id ] = url;
					}
				}
			} );
			return map;
		},
		[ images ]
	);

	const activeLayoutObj =
		LAYOUT_OPTIONS.find( ( opt ) => opt.value === layout ) ||
		LAYOUT_OPTIONS[ 0 ];

	const totalImages = images.length;
	const layoutDefaultCap = LAYOUT_DEFAULT_CAPS[ layout ] || totalImages || 1;
	const effectiveVisibleCount =
		visibleCount > 0
			? Math.min( visibleCount, Math.max( 1, totalImages ) )
			: Math.min( layoutDefaultCap, Math.max( 1, totalImages ) );
	const rangeLabel = LAYOUT_RANGE_LABELS[ layout ] || '4–6';

	const outsideIdealRange =
		! showAll &&
		visibleCount === 0 &&
		totalImages > 0 &&
		( totalImages < activeLayoutObj.min ||
			totalImages > activeLayoutObj.max );

	const onSelectImages = ( selected ) => {
		const list = Array.isArray( selected ) ? selected : [ selected ];
		const next = list
			.filter( ( m ) => m && m.id )
			.map( ( m ) => {
				const existing = images.find( ( img ) => img.id === m.id );
				return {
					id: m.id,
					alt:
						existing?.alt !== undefined
							? existing.alt
							: m.alt || '',
					caption:
						existing?.caption !== undefined
							? existing.caption
							: m.caption || '',
				};
			} );
		setAttributes( { images: next } );
	};

	const updateItem = ( index, field, value ) => {
		const next = [ ...images ];
		next[ index ] = { ...next[ index ], [ field ]: value };
		setAttributes( { images: next } );
	};

	const moveImage = ( fromIndex, toIndex ) => {
		if (
			fromIndex === toIndex ||
			fromIndex < 0 ||
			toIndex < 0 ||
			fromIndex >= images.length ||
			toIndex >= images.length
		) {
			return;
		}
		const next = [ ...images ];
		const [ moved ] = next.splice( fromIndex, 1 );
		next.splice( toIndex, 0, moved );
		setAttributes( { images: next } );
		setOpenIndex( toIndex );
	};

	const removeImage = ( index ) => {
		setAttributes( {
			images: images.filter( ( _, i ) => i !== index ),
		} );
		setOpenIndex( Math.max( 0, index - 1 ) );
	};

	const ssrAttributes = {
		...attributes,
		maxWidth: mwPc,
		maxWidthTablet: mwTablet,
		maxWidthMobile: mwMobile,
		contentAlign: alignPc,
		contentAlignTablet: alignTablet,
		contentAlignMobile: alignMobile,
		headAlign: effectiveHeadAlign,
	};
	delete ssrAttributes.align;

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Bố cục', 'laca' ) }
					initialOpen={ true }
				>
					<div
						className="pa-layout-grid"
						role="group"
						aria-label={ __( 'Chọn bố cục album', 'laca' ) }
					>
						{ LAYOUT_OPTIONS.map( ( opt ) => {
							const selected = layout === opt.value;
							return (
								<button
									key={ opt.value }
									type="button"
									aria-pressed={ selected }
									className={ `pa-layout-tile${
										selected ? ' is-selected' : ''
									}` }
									onClick={ () => {
										const patch = { layout: opt.value };
										if (
											opt.value === 'poster' &&
											tone === 'color'
										) {
											patch.tone = 'mono';
										}
										setAttributes( patch );
									} }
								>
									{ opt.icon }
									<span>{ opt.label }</span>
								</button>
							);
						} ) }
					</div>
					{ outsideIdealRange ? (
						<Notice status="info" isDismissible={ false }>
							{ activeLayoutObj.hint }
						</Notice>
					) : (
						<p className="pa-layout-help">
							{ activeLayoutObj.hint }
						</p>
					) }
					<ToggleControl
						label={ __( 'Hiện tất cả ảnh', 'laca' ) }
						checked={ !! showAll }
						onChange={ ( val ) =>
							setAttributes( { showAll: !! val } )
						}
					/>
					{ ! showAll && (
						<div className="pa-visible-count-control">
							<div className="pa-visible-count-control__head">
								<span className="pa-visible-count-control__label">
									{ __( 'Số ảnh hiển thị', 'laca' ) }
								</span>
								<Button
									variant="secondary"
									size="small"
									disabled={ visibleCount === 0 }
									onClick={ () =>
										setAttributes( { visibleCount: 0 } )
									}
								>
									{ __( 'Theo bố cục', 'laca' ) }
								</Button>
							</div>
							<RangeControl
								value={ effectiveVisibleCount }
								min={ 1 }
								max={ Math.max( 1, totalImages ) }
								step={ 1 }
								help={ sprintf(
									/* translators: %s: recommended photo count range for the selected layout */
									__(
										'Bố cục này đẹp nhất với %s ảnh. Ảnh dư sẽ gộp vào nhãn "+N".',
										'laca'
									),
									rangeLabel
								) }
								onChange={ ( val ) =>
									setAttributes( {
										visibleCount: Math.max(
											1,
											Number( val ) || 1
										),
									} )
								}
							/>
						</div>
					) }
					<ResponsiveRangeControl
						label={ __( 'Độ rộng khung (%)', 'laca' ) }
						help={ __(
							'Tính theo bề rộng màn hình, kể cả khi album nằm trong bài viết.',
							'laca'
						) }
						min={ 20 }
						max={ 100 }
						step={ 5 }
						valuesByDevice={ {
							pc: mwPc,
							tablet: mwTablet,
							mobile: mwMobile,
						} }
						onChange={ ( device, val ) => {
							const patch = {
								[ MAX_WIDTH_KEYS[ device ] ]: val,
							};
							if ( attributes.align ) {
								patch.align = undefined;
							}
							setAttributes( patch );
						} }
					/>
				</PanelBody>

				<PanelBody
					title={ __( 'Căn lề', 'laca' ) }
					initialOpen={ false }
				>
					<ResponsiveSelectControl
						label={ __( 'Vị trí khung', 'laca' ) }
						options={ FRAME_ALIGN_OPTIONS }
						valuesByDevice={ {
							pc: alignPc,
							tablet: alignTablet,
							mobile: alignMobile,
						} }
						onChange={ ( device, val ) =>
							setAttributes( {
								[ CONTENT_ALIGN_KEYS[ device ] ]: val,
							} )
						}
					/>
					<SelectControl
						label={ __( 'Căn chữ tiêu đề / ghi chú', 'laca' ) }
						value={ effectiveHeadAlign }
						options={ [
							{ label: __( 'Trái', 'laca' ), value: 'left' },
							{ label: __( 'Giữa', 'laca' ), value: 'center' },
						] }
						onChange={ ( val ) =>
							setAttributes( { headAlign: val } )
						}
					/>
				</PanelBody>

				<PanelBody
					title={ __( 'Nội dung', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Tiêu đề album (tuỳ chọn)', 'laca' ) }
						value={ title }
						help={
							layout === 'poster'
								? __(
										'Dùng dấu | để ngắt từng dòng chữ lớn (vd: HÀ GIANG | MÙA THU).',
										'laca'
								  )
								: undefined
						}
						onChange={ ( val ) => setAttributes( { title: val } ) }
					/>
					<TextControl
						label={ __( 'Dòng phụ (ngày · địa điểm)', 'laca' ) }
						value={ meta }
						placeholder={ __( '10/2025 · Hà Giang', 'laca' ) }
						onChange={ ( val ) => setAttributes( { meta: val } ) }
					/>
					<TextareaControl
						label={ __(
							'Ghi chú ngắn (chữ viết tay / dải sóng)',
							'laca'
						) }
						value={ note }
						placeholder={ __( '3 NGÀY · 5 THÀNH PHỐ', 'laca' ) }
						onChange={ ( val ) => setAttributes( { note: val } ) }
					/>

					<MediaUploadCheck>
						<MediaUpload
							onSelect={ onSelectImages }
							allowedTypes={ [ 'image' ] }
							multiple={ true }
							gallery={ true }
							value={ images.map( ( img ) => img.id ) }
							render={ ( { open } ) => (
								<Button
									variant="primary"
									onClick={ open }
									style={ {
										width: '100%',
										justifyContent: 'center',
										marginBottom: '12px',
									} }
								>
									{ images.length > 0
										? __( 'Chọn lại / Thêm ảnh', 'laca' )
										: __( 'Chọn ảnh cho album', 'laca' ) }
								</Button>
							) }
						/>
					</MediaUploadCheck>

					{ images.map( ( img, index ) => {
						const isOpen = openIndex === index;
						const label = sprintf(
							/* translators: %d: image number in album */
							__( 'Ảnh %d', 'laca' ),
							index + 1
						);
						const shortCap = String( img.caption || '' ).trim();
						return (
							<div
								key={ `${ img.id }-${ index }` }
								className="ed-repeater-card"
							>
								<div className="ed-repeater-card__head">
									<Button
										variant="tertiary"
										className="ed-repeater-card__toggle"
										onClick={ () =>
											setOpenIndex( isOpen ? -1 : index )
										}
										aria-expanded={ isOpen }
									>
										<span>
											{ shortCap
												? `${ label } — ${ shortCap }`
												: label }
										</span>
										<span>{ isOpen ? '▾' : '▸' }</span>
									</Button>
								</div>
								{ isOpen && (
									<div className="ed-repeater-card__body">
										<div className="ed-repeater-card__actions">
											<Button
												size="small"
												icon="arrow-up-alt2"
												label={ __( 'Lên', 'laca' ) }
												disabled={ index === 0 }
												onClick={ () =>
													moveImage(
														index,
														index - 1
													)
												}
											/>
											<Button
												size="small"
												icon="arrow-down-alt2"
												label={ __( 'Xuống', 'laca' ) }
												disabled={
													index === images.length - 1
												}
												onClick={ () =>
													moveImage(
														index,
														index + 1
													)
												}
											/>
											<Button
												size="small"
												isDestructive
												icon="no-alt"
												label={ __( 'Gỡ ảnh', 'laca' ) }
												onClick={ () =>
													removeImage( index )
												}
											/>
										</div>
										<TextControl
											label={ __(
												'Văn bản thay thế (alt)',
												'laca'
											) }
											value={ img.alt || '' }
											placeholder={ __(
												'Để trống để lấy alt từ Media Library',
												'laca'
											) }
											onChange={ ( val ) =>
												updateItem( index, 'alt', val )
											}
										/>
										<TextControl
											label={ __( 'Chú thích', 'laca' ) }
											value={ img.caption || '' }
											placeholder={ __(
												'Nhập chú thích ngắn…',
												'laca'
											) }
											onChange={ ( val ) =>
												updateItem(
													index,
													'caption',
													val
												)
											}
										/>
									</div>
								) }
							</div>
						);
					} ) }
				</PanelBody>

				<PanelBody
					title={ __( 'Font chữ', 'laca' ) }
					initialOpen={ false }
				>
					{ ! [ 'poster', 'bigword', 'dated-grid' ].includes(
						layout
					) && (
						<DisplayFontControl
							label={ __( 'Font tiêu đề album', 'laca' ) }
							value={ titleFont }
							onChange={ ( val ) =>
								setAttributes( { titleFont: val } )
							}
						/>
					) }
					{ [ 'scrapbook', 'torn' ].includes( layout ) && (
						<>
							<DisplayFontControl
								label={ __( 'Font ghi chú (note)', 'laca' ) }
								value={ noteFont }
								groups={ [ 'hand' ] }
								onChange={ ( val ) =>
									setAttributes( { noteFont: val } )
								}
							/>
							<DisplayFontControl
								label={ __(
									'Font chú thích ảnh (caption)',
									'laca'
								) }
								value={ captionFont }
								groups={ [ 'hand', 'round' ] }
								onChange={ ( val ) =>
									setAttributes( { captionFont: val } )
								}
							/>
						</>
					) }
					{ [
						'poster',
						'bigword',
						'dated-grid',
						'filmstrip',
					].includes( layout ) && (
						<DisplayFontControl
							label={ __(
								'Font chữ lớn (Poster / Dọc / Địa điểm)',
								'laca'
							) }
							value={ wordFont }
							groups={ [ 'poster', 'narrow', 'caps' ] }
							onChange={ ( val ) =>
								setAttributes( { wordFont: val } )
							}
						/>
					) }
				</PanelBody>

				<PanelBody
					title={ __( 'Giao diện', 'laca' ) }
					initialOpen={ false }
				>
					<SelectControl
						label={ __( 'Tông màu ảnh', 'laca' ) }
						value={ tone }
						options={ [
							{
								label: __( 'Màu gốc', 'laca' ),
								value: 'color',
							},
							{
								label: __(
									'Trắng đen (rê chuột hiện màu)',
									'laca'
								),
								value: 'mono',
							},
						] }
						onChange={ ( val ) =>
							setAttributes( {
								tone: val === 'mono' ? 'mono' : 'color',
							} )
						}
					/>
					<ToggleControl
						label={ __( 'Hiện chú thích dưới ảnh', 'laca' ) }
						help={ __(
							'Poster, Travel diary, Khung cắt chéo và Chữ dọc lớn chỉ hiện chú thích trong lightbox; Nhật ký theo ngày dùng chú thích làm tên địa điểm.',
							'laca'
						) }
						checked={ !! showCaptions }
						onChange={ ( val ) =>
							setAttributes( { showCaptions: !! val } )
						}
					/>
					<ToggleControl
						label={ __( 'Mở lightbox xem ảnh lớn', 'laca' ) }
						checked={ !! lightbox }
						onChange={ ( val ) =>
							setAttributes( { lightbox: !! val } )
						}
					/>
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				{ images.length > 1 && (
					<div className="pa-dnd-bar">
						<span className="pa-dnd-bar__label">
							{ __( 'Kéo thả để đổi thứ tự ảnh:', 'laca' ) }
						</span>
						{ images.map( ( img, idx ) => (
							<div
								key={ `dnd-${ img.id }-${ idx }` }
								className={ `pa-dnd-thumb${
									dragIndex === idx ? ' is-dragging' : ''
								}` }
								draggable
								onDragStart={ () => setDragIndex( idx ) }
								onDragOver={ ( ev ) => ev.preventDefault() }
								onDrop={ ( ev ) => {
									ev.preventDefault();
									if ( dragIndex >= 0 && dragIndex !== idx ) {
										moveImage( dragIndex, idx );
									}
									setDragIndex( -1 );
								} }
								onDragEnd={ () => setDragIndex( -1 ) }
							>
								{ thumbMap[ img.id ] ? (
									<img src={ thumbMap[ img.id ] } alt="" />
								) : null }
								<span className="pa-dnd-thumb__idx">
									{ idx + 1 }
								</span>
							</div>
						) ) }
					</div>
				) }

				<div
					className="block-photo-album__maxwidth block-photo-album__maxwidth--editor"
					style={ responsiveVars }
				>
					<Disabled>
						<ServerSideRender
							block="lacadev/photo-album-block"
							attributes={ ssrAttributes }
						/>
					</Disabled>
				</div>
			</div>
		</>
	);
}
