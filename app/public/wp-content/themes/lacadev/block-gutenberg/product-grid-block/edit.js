import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	RichText,
	useBlockEditContext,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	RangeControl,
	CheckboxControl,
	Notice,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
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

	const blockProps = useBlockProps( {
		className: 'ed-section block-product-grid',
	} );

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

	const sampleCount = Math.min( Math.max( count, 1 ), 4 );

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Cài đặt lưới sản phẩm', 'laca' ) }
					initialOpen={ true }
				>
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
									label={ cat.name }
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

			<section { ...blockProps }>
				<div className="ed-wrap">
					<div className="product-grid__head">
						<RichText
							tagName="h2"
							className="ed-h2"
							value={ title }
							onChange={ ( val ) =>
								setAttributes( { title: val } )
							}
							placeholder={ __( 'Cửa hàng', 'laca' ) }
							allowedFormats={ [] }
						/>
						<RichText
							tagName="p"
							className="product-grid__desc"
							value={ description }
							onChange={ ( val ) =>
								setAttributes( { description: val } )
							}
							placeholder={ __(
								'Mô tả ngắn cho bộ sưu tập sản phẩm (để trống sẽ ẩn)…',
								'laca'
							) }
							allowedFormats={ [] }
						/>
					</div>

					{ ! hasWooProduct ? (
						<Notice status="warning" isDismissible={ false }>
							{ __(
								'WooCommerce chưa được kích hoạt. Khối lưới sản phẩm sẽ tự ẩn ngoài trang cho đến khi bật WooCommerce.',
								'laca'
							) }
						</Notice>
					) : (
						<div className="product-grid__list">
							{ Array.from( { length: sampleCount }, ( _, i ) => (
								<article
									key={ i }
									className="product-grid__card"
								>
									<div className="ed-media ed-media--empty product-grid__media">
										<span>{ __( 'Ảnh 1:1', 'laca' ) }</span>
									</div>
									<div className="product-grid__body">
										<div className="ed-meta">
											{ __( 'Danh mục', 'laca' ) }
										</div>
										<h3 className="product-grid__title">
											{ __( 'Sản phẩm mẫu', 'laca' ) } #
											{ i + 1 }
										</h3>
										<div className="product-grid__price">
											{ __(
												'Hiển thị giá WooCommerce',
												'laca'
											) }
										</div>
									</div>
								</article>
							) ) }
						</div>
					) }
				</div>
			</section>
		</>
	);
}
