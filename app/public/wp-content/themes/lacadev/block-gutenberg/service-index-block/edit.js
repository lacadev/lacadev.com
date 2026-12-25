import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import {
	useBlockProps,
	InspectorControls,
	RichText,
	useBlockEditContext,
} from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	TextareaControl,
	Button,
} from '@wordpress/components';
import previewImage from './preview.png';

const DEFAULT_PREVIEW_ITEMS = [
	{
		title: __( 'Tối ưu SEO', 'laca' ),
		description: __(
			'Cấu trúc kỹ thuật, schema dữ liệu có cấu trúc và tối ưu nội dung bền vững.',
			'laca'
		),
		tags: __( 'Technical SEO, Schema, Core Web Vitals', 'laca' ),
		url: '/dich-vu/#seo',
	},
	{
		title: __( 'Website WordPress', 'laca' ),
		description: __(
			'Thiết kế & lập trình theme chuẩn hiệu năng, nhẹ, dễ quản trị và mở rộng lâu dài.',
			'laca'
		),
		tags: __( 'Custom Theme, Gutenberg, Tốc độ', 'laca' ),
		url: '/dich-vu/#wp',
	},
	{
		title: __( 'Thiết kế thương hiệu', 'laca' ),
		description: __(
			'Hệ thống nhận diện tối giản, nhất quán từ logo, chữ viết tới giao diện số.',
			'laca'
		),
		tags: __( 'Logo, Visual System, Brand Guide', 'laca' ),
		url: '/dich-vu/#design',
	},
];

function parseTags( raw ) {
	if ( ! raw ) {
		return [];
	}
	return String( raw )
		.split( ',' )
		.map( ( t ) => t.trim() )
		.filter( Boolean );
}

function stripHtml( value ) {
	return String( value || '' )
		.replace( /<[^>]*>/g, '' )
		.trim();
}

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const { title, linkText, linkUrl, items = [] } = attributes;
	const [ openIndex, setOpenIndex ] = useState( 0 );

	const blockProps = useBlockProps( {
		className: 'ed-section block-service-index',
	} );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Danh mục dịch vụ', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const displayItems = items.length > 0 ? items : DEFAULT_PREVIEW_ITEMS;

	const updateItem = ( index, key, value ) => {
		const base =
			items.length > 0 ? [ ...items ] : [ ...DEFAULT_PREVIEW_ITEMS ];
		base[ index ] = { ...base[ index ], [ key ]: value };
		setAttributes( { items: base } );
	};

	const addItem = () => {
		const base =
			items.length > 0 ? [ ...items ] : [ ...DEFAULT_PREVIEW_ITEMS ];
		const next = [
			...base,
			{
				title: '',
				description: '',
				tags: '',
				url: '',
			},
		];
		setAttributes( { items: next } );
		setOpenIndex( next.length - 1 );
	};

	const removeItem = ( index ) => {
		const next = items.filter( ( _, i ) => i !== index );
		setAttributes( { items: next } );
		setOpenIndex( Math.max( 0, index - 1 ) );
	};

	const moveItem = ( index, direction ) => {
		const target = direction === 'up' ? index - 1 : index + 1;
		if ( target < 0 || target >= items.length ) {
			return;
		}
		const next = [ ...items ];
		[ next[ index ], next[ target ] ] = [ next[ target ], next[ index ] ];
		setAttributes( { items: next } );
		setOpenIndex( target );
	};

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Liên kết tiêu đề', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Chữ liên kết', 'laca' ) }
						value={ linkText }
						placeholder={ __( 'Tất cả dịch vụ', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { linkText: val } )
						}
					/>
					<TextControl
						label={ __( 'Đường dẫn liên kết', 'laca' ) }
						value={ linkUrl }
						placeholder="/dich-vu/"
						help={ __(
							'Để trống sẽ dẫn về trang /dich-vu/.',
							'laca'
						) }
						onChange={ ( val ) =>
							setAttributes( { linkUrl: val } )
						}
					/>
				</PanelBody>

				<PanelBody
					title={ __( 'Danh sách dịch vụ', 'laca' ) }
					initialOpen={ true }
				>
					{ items.length === 0 && (
						<p className="ed-inspector-hint">
							{ __(
								'Đang hiển thị 3 dịch vụ mẫu mặc định. Bấm nút bên dưới để tùy chỉnh danh sách riêng.',
								'laca'
							) }
						</p>
					) }

					{ items.map( ( item, index ) => {
						const isOpen = openIndex === index;
						const itemLabel = stripHtml( item.title );
						const prefix = sprintf(
							/* translators: %d: item number in repeater */
							__( 'Mục %d', 'laca' ),
							index + 1
						);
						return (
							<div key={ index } className="ed-repeater-card">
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
											{ itemLabel
												? `${ prefix } — ${ itemLabel }`
												: prefix }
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
													moveItem( index, 'up' )
												}
											/>
											<Button
												size="small"
												icon="arrow-down-alt2"
												label={ __( 'Xuống', 'laca' ) }
												disabled={
													index === items.length - 1
												}
												onClick={ () =>
													moveItem( index, 'down' )
												}
											/>
											<Button
												size="small"
												isDestructive
												icon="no-alt"
												label={ __(
													'Xóa mục',
													'laca'
												) }
												onClick={ () =>
													removeItem( index )
												}
											/>
										</div>
										<TextControl
											label={ __(
												'Tên dịch vụ',
												'laca'
											) }
											value={ item.title || '' }
											placeholder={ __(
												'Website WordPress',
												'laca'
											) }
											onChange={ ( val ) =>
												updateItem(
													index,
													'title',
													val
												)
											}
										/>
										<TextareaControl
											label={ __( 'Mô tả ngắn', 'laca' ) }
											value={ item.description || '' }
											rows={ 3 }
											onChange={ ( val ) =>
												updateItem(
													index,
													'description',
													val
												)
											}
										/>
										<TextControl
											label={ __(
												'Thẻ nổi bật (phân cách dấu phẩy)',
												'laca'
											) }
											value={ item.tags || '' }
											placeholder={ __(
												'Custom Theme, Gutenberg, SEO',
												'laca'
											) }
											help={ __(
												'Mỗi từ khóa cách nhau bởi dấu phẩy sẽ hiển thị thành 1 chip nhỏ.',
												'laca'
											) }
											onChange={ ( val ) =>
												updateItem( index, 'tags', val )
											}
										/>
										<TextControl
											label={ __( 'Đường dẫn', 'laca' ) }
											value={ item.url || '' }
											placeholder="/dich-vu/#website"
											onChange={ ( val ) =>
												updateItem( index, 'url', val )
											}
										/>
									</div>
								) }
							</div>
						);
					} ) }

					<Button
						variant="primary"
						onClick={ addItem }
						style={ { width: '100%', justifyContent: 'center' } }
					>
						{ __( 'Thêm dịch vụ', 'laca' ) }
					</Button>
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				<div className="ed-wrap">
					<div className="ed-section-head">
						<RichText
							tagName="h2"
							className="ed-h2"
							value={ title }
							onChange={ ( val ) =>
								setAttributes( { title: val } )
							}
							placeholder={ __( 'Dịch vụ chính', 'laca' ) }
							allowedFormats={ [] }
						/>
						{ linkText && (
							<span className="ed-section-head__link">
								{ linkText }
							</span>
						) }
					</div>

					<div className="service-index__list">
						{ displayItems.map( ( item, index ) => {
							const tags = parseTags( item.tags );
							return (
								<article
									key={ index }
									className="service-index__row"
								>
									<h3 className="service-index__name">
										<RichText
											tagName="span"
											className="service-index__title-link"
											value={ item.title || '' }
											onChange={ ( val ) =>
												updateItem(
													index,
													'title',
													val
												)
											}
											placeholder={ __(
												'Tên dịch vụ',
												'laca'
											) }
											allowedFormats={ [] }
										/>
									</h3>
									<div className="service-index__detail">
										<RichText
											tagName="p"
											className="service-index__desc"
											value={ item.description || '' }
											onChange={ ( val ) =>
												updateItem(
													index,
													'description',
													val
												)
											}
											placeholder={ __(
												'Mô tả ngắn',
												'laca'
											) }
											allowedFormats={ [] }
										/>
										{ tags.length > 0 && (
											<p className="service-index__tags ed-meta">
												{ tags.join( ' | ' ) }
											</p>
										) }
									</div>
									<span className="ed-link service-index__more">
										{ __( 'Chi tiết', 'laca' ) }
									</span>
								</article>
							);
						} ) }
					</div>
				</div>
			</section>
		</>
	);
}
