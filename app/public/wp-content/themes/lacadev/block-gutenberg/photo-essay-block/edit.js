import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import {
	useBlockProps,
	InspectorControls,
	RichText,
	MediaUpload,
	MediaUploadCheck,
	useBlockEditContext,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	Button,
	Notice,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import DisplayFontControl, {
	getDisplayFontStyle,
} from '../utils/display-font-control';
import previewImage from './preview.png';

function stripHtml( value ) {
	return String( value || '' )
		.replace( /<[^>]*>/g, '' )
		.trim();
}

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		eyebrow = '',
		title = '',
		linkText = '',
		linkUrl = '',
		layout = 'wide-2tall',
		images = [],
		titleFont = '',
	} = attributes;
	const titleStyle = getDisplayFontStyle( titleFont );
	const [ openIndex, setOpenIndex ] = useState( 0 );

	const hasHead = Boolean( eyebrow || title || ( linkText && linkUrl ) );

	const blockProps = useBlockProps( {
		className: `block-photo-essay block-photo-essay--${ layout }${
			hasHead ? ' block-photo-essay--headed' : ''
		}`,
	} );

	const resolvedMediaMap = useSelect(
		( select ) => {
			const core = select( coreStore );
			const map = {};
			images.forEach( ( img ) => {
				if ( img?.id ) {
					const media = core.getMedia( img.id );
					const url =
						media?.media_details?.sizes?.large?.source_url ||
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

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Phóng sự ảnh', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const onSelectImages = ( selected ) => {
		const list = Array.isArray( selected ) ? selected : [ selected ];
		const next = list
			.filter( ( m ) => m && m.id )
			.map( ( m ) => {
				const existing = images.find( ( img ) => img.id === m.id );
				return {
					id: m.id,
					url: m.url || existing?.url || '',
					caption:
						existing?.caption !== undefined
							? existing.caption
							: m.caption || '',
				};
			} );
		setAttributes( { images: next } );
	};

	const updateCaption = ( index, val ) => {
		const next = [ ...images ];
		next[ index ] = { ...next[ index ], caption: val };
		setAttributes( { images: next } );
	};

	const moveImage = ( index, direction ) => {
		const target = direction === 'up' ? index - 1 : index + 1;
		if ( target < 0 || target >= images.length ) {
			return;
		}
		const next = [ ...images ];
		[ next[ index ], next[ target ] ] = [ next[ target ], next[ index ] ];
		setAttributes( { images: next } );
		setOpenIndex( target );
	};

	const removeImage = ( index ) => {
		setAttributes( {
			images: images.filter( ( _, i ) => i !== index ),
		} );
		setOpenIndex( Math.max( 0, index - 1 ) );
	};

	const visibleImages =
		layout === 'single-wide' ? images.slice( 0, 1 ) : images;

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Tiêu đề & Liên kết (tùy chọn)', 'laca' ) }
					initialOpen={ false }
				>
					<TextControl
						label={ __( 'Nhãn nhỏ (Eyebrow)', 'laca' ) }
						value={ eyebrow }
						onChange={ ( val ) =>
							setAttributes( { eyebrow: val } )
						}
					/>
					<TextControl
						label={ __( 'Tiêu đề', 'laca' ) }
						value={ title }
						placeholder={ __( 'Ngoài giờ làm', 'laca' ) }
						onChange={ ( val ) => setAttributes( { title: val } ) }
					/>
					<DisplayFontControl
						label={ __( 'Font tiêu đề', 'laca' ) }
						value={ titleFont }
						defaultLabel={ __( 'Font của theme', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { titleFont: val } )
						}
					/>
					<TextControl
						label={ __( 'Chữ liên kết', 'laca' ) }
						value={ linkText }
						placeholder={ __( 'Xem Hành trình →', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { linkText: val } )
						}
					/>
					<TextControl
						label={ __( 'Đường dẫn liên kết', 'laca' ) }
						value={ linkUrl }
						placeholder="/category/hanh-trinh/"
						onChange={ ( val ) =>
							setAttributes( { linkUrl: val } )
						}
					/>
				</PanelBody>

				<PanelBody
					title={ __( 'Bố cục & Thư viện ảnh', 'laca' ) }
					initialOpen={ true }
				>
					<SelectControl
						label={ __( 'Kiểu bố cục', 'laca' ) }
						value={ layout }
						options={ [
							{
								label: __(
									'1 ngang 21:9 + 2 dọc 4:5 (wide-2tall)',
									'laca'
								),
								value: 'wide-2tall',
							},
							{
								label: __( 'Lưới 3 cột 4:5 (grid-3)', 'laca' ),
								value: 'grid-3',
							},
							{
								label: __(
									'1 ảnh ngang rộng 21:9 (single-wide)',
									'laca'
								),
								value: 'single-wide',
							},
						] }
						onChange={ ( val ) => setAttributes( { layout: val } ) }
					/>

					<MediaUploadCheck>
						<MediaUpload
							onSelect={ onSelectImages }
							allowedTypes={ [ 'image' ] }
							multiple={ layout !== 'single-wide' }
							gallery={ layout !== 'single-wide' }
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
										: __( 'Chọn ảnh phóng sự', 'laca' ) }
								</Button>
							) }
						/>
					</MediaUploadCheck>

					{ images.map( ( img, index ) => {
						const isOpen = openIndex === index;
						const captionLabel = stripHtml( img.caption );
						const prefix = sprintf(
							/* translators: %d: item number in repeater */
							__( 'Mục %d', 'laca' ),
							index + 1
						);
						return (
							<div
								key={ ( img.id || 0 ) + '-' + index }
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
											{ captionLabel
												? `${ prefix } — ${ captionLabel }`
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
													moveImage( index, 'up' )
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
													moveImage( index, 'down' )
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
												'Chú thích (tùy chọn)',
												'laca'
											) }
											value={ img.caption || '' }
											placeholder={ __(
												'Nhập chú thích dưới ảnh…',
												'laca'
											) }
											onChange={ ( val ) =>
												updateCaption( index, val )
											}
										/>
									</div>
								) }
							</div>
						);
					} ) }
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				<div className="ed-wrap">
					{ hasHead && (
						<div className="ed-section-head photo-essay__head">
							<div className="photo-essay__head-text">
								{ eyebrow && (
									<p className="ed-eyebrow photo-essay__eyebrow">
										{ eyebrow }
									</p>
								) }
								{ title && (
									<h2 className="ed-h2" style={ titleStyle }>
										{ title }
									</h2>
								) }
							</div>
							{ linkText && linkUrl && (
								<span className="ed-section-head__link">
									{ linkText }
								</span>
							) }
						</div>
					) }

					{ visibleImages.length === 0 ? (
						<Notice status="info" isDismissible={ false }>
							{ __(
								'Chưa chọn ảnh nào. Mở cột cài đặt bên phải để chọn ảnh cho phóng sự.',
								'laca'
							) }
						</Notice>
					) : (
						<div className="photo-essay__grid">
							{ visibleImages.map( ( img, idx ) => {
								const isWide =
									layout === 'single-wide' ||
									( layout === 'wide-2tall' && idx === 0 );
								const imgSrc =
									resolvedMediaMap[ img.id ] || img.url || '';
								return (
									<figure
										key={ ( img.id || 0 ) + '-' + idx }
										className={ `photo-essay__figure${
											isWide
												? ' photo-essay__figure--wide'
												: ''
										}` }
									>
										<div
											className={ `ed-media ${
												isWide
													? 'photo-essay__media--21x9'
													: 'ed-media--4x5'
											}` }
										>
											{ imgSrc ? (
												<img
													src={ imgSrc }
													alt={ img.caption || '' }
												/>
											) : (
												<div className="ed-media--empty">
													<span>
														{ __(
															'Chưa có ảnh',
															'laca'
														) }
													</span>
												</div>
											) }
										</div>
										{ img.caption && (
											<figcaption className="photo-essay__caption ed-caption">
												<RichText
													tagName="span"
													value={ img.caption }
													onChange={ ( val ) =>
														updateCaption(
															idx,
															val
														)
													}
													allowedFormats={ [] }
												/>
											</figcaption>
										) }
									</figure>
								);
							} ) }
						</div>
					) }
				</div>
			</div>
		</>
	);
}
