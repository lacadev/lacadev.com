import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	useBlockEditContext,
} from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	TextareaControl,
	SelectControl,
	RangeControl,
	CheckboxControl,
	Disabled,
	Spinner,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { decodeEntities } from '@wordpress/html-entities';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';
import previewImage from './preview.png';

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		title = '',
		description = '',
		categoryIds = [],
		count = 8,
		orderBy = 'date',
	} = attributes;

	const blockProps = useBlockProps();

	const { hasWooProduct, categories } = useSelect( ( select ) => {
		const core = select( coreStore );
		const productType = core.getPostType( 'product' );
		const productCats = productType
			? core.getEntityRecords( 'taxonomy', 'product_cat', {
					per_page: 50,
					hide_empty: false,
			  } ) || []
			: [];
		return {
			hasWooProduct: Boolean( productType ),
			categories: productCats,
		};
	}, [] );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Lưới sản phẩm', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const toggleCategory = ( id ) => {
		const numeric = Number( id );
		const next = categoryIds.includes( numeric )
			? categoryIds.filter( ( item ) => item !== numeric )
			: [ ...categoryIds, numeric ];
		setAttributes( { categoryIds: next } );
	};

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Cài đặt lưới sản phẩm', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Tiêu đề', 'laca' ) }
						value={ title }
						placeholder={ __( 'Cửa hàng', 'laca' ) }
						onChange={ ( val ) => setAttributes( { title: val } ) }
					/>

					<TextareaControl
						label={ __( 'Mô tả ngắn', 'laca' ) }
						value={ description }
						placeholder={ __(
							'Mô tả ngắn cho bộ sưu tập sản phẩm (để trống sẽ ẩn)…',
							'laca'
						) }
						rows={ 3 }
						onChange={ ( val ) =>
							setAttributes( { description: val } )
						}
					/>

					<RangeControl
						label={ __( 'Số sản phẩm hiển thị', 'laca' ) }
						value={ count }
						min={ 1 }
						max={ 24 }
						onChange={ ( val ) => setAttributes( { count: val } ) }
					/>

					<SelectControl
						label={ __( 'Sắp xếp theo', 'laca' ) }
						value={ orderBy }
						options={ [
							{
								label: __( 'Mới nhất', 'laca' ),
								value: 'date',
							},
							{
								label: __( 'Giá thấp đến cao', 'laca' ),
								value: 'price-asc',
							},
							{
								label: __( 'Giá cao đến thấp', 'laca' ),
								value: 'price-desc',
							},
							{
								label: __( 'Bán chạy nhất', 'laca' ),
								value: 'popularity',
							},
							{
								label: __( 'Tên A → Z', 'laca' ),
								value: 'title',
							},
						] }
						onChange={ ( val ) =>
							setAttributes( { orderBy: val } )
						}
					/>

					{ hasWooProduct && categories.length > 0 && (
						<div className="product-grid-inspector-cats">
							<p className="product-grid-inspector-label">
								{ __(
									'Lọc theo danh mục sản phẩm (để trống = tất cả)',
									'laca'
								) }
							</p>
							{ categories.map( ( cat ) => (
								<CheckboxControl
									key={ cat.id }
									label={ decodeEntities( cat.name ) }
									checked={ categoryIds.includes( cat.id ) }
									onChange={ () => toggleCategory( cat.id ) }
								/>
							) ) }
						</div>
					) }

					{ ! hasWooProduct && (
						<p className="product-grid-inspector-help">
							{ __(
								'Sau khi cài và bật WooCommerce, danh sách danh mục sản phẩm sẽ hiện tại đây để bạn lọc.',
								'laca'
							) }
						</p>
					) }
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				<Disabled>
					<ServerSideRender
						block={ metadata.name }
						attributes={ attributes }
						LoadingResponsePlaceholder={ () => (
							<div className="ed-ssr-loading">
								<Spinner />
								<span>{ __( 'Đang tải…', 'laca' ) }</span>
							</div>
						) }
					/>
				</Disabled>
			</div>
		</>
	);
}
