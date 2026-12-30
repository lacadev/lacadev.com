import { registerBlockType, registerBlockVariation } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import Edit from './edit';
import metadata from './block.json';

import './editor.scss';
import './style.scss';

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );

const HERO_VARIATIONS = [
	{
		name: 'center',
		title: __( 'Hero: Căn giữa', 'laca' ),
		description: __( 'Chữ căn giữa cùng ảnh rộng 16:7 phía dưới.', 'laca' ),
		isDefault: true,
		attributes: { layout: 'center' },
	},
	{
		name: 'split',
		title: __( 'Hero: Chia đôi', 'laca' ),
		description: __(
			'Chữ trái căn đáy, ảnh dọc 4:5 bên phải theo lưới 12 cột.',
			'laca'
		),
		attributes: { layout: 'split' },
	},
	{
		name: 'statement',
		title: __( 'Hero: Chỉ chữ', 'laca' ),
		description: __(
			'Tiêu đề khổ lớn tối giản, đường kẻ 1px và dòng giới thiệu 2 cột.',
			'laca'
		),
		attributes: { layout: 'statement' },
	},
	{
		name: 'fullbleed',
		title: __( 'Hero: Ảnh tràn viền', 'laca' ),
		description: __(
			'Ảnh 21:9 tràn hết chiều ngang màn hình, chữ 2 cột ngay dưới ảnh.',
			'laca'
		),
		attributes: { layout: 'fullbleed' },
	},
	{
		name: 'portrait',
		title: __( 'Hero: Chân dung', 'laca' ),
		description: __(
			'Ảnh chân dung nhỏ phía trên đoạn giới thiệu ngắn kiểu lá thư.',
			'laca'
		),
		attributes: { layout: 'portrait' },
	},
	{
		name: 'triptych',
		title: __( 'Hero: Ba khung ảnh', 'laca' ),
		description: __(
			'Tiêu đề căn trái và 3 khung ảnh so le có nhãn và liên kết.',
			'laca'
		),
		attributes: { layout: 'triptych' },
	},
];

HERO_VARIATIONS.forEach( ( variation ) => {
	registerBlockVariation( metadata.name, {
		...variation,
		isActive: [ 'layout' ],
		scope: [ 'inserter', 'transform' ],
	} );
} );
