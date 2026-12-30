import { __, sprintf } from '@wordpress/i18n';
import { useState, useRef } from '@wordpress/element';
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
	TextControl,
	SelectControl,
	Button,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import previewImage from './preview.png';

const LAYOUT_OPTIONS = [
	{
		value: 'center',
		label: __( 'Căn giữa', 'laca' ),
		svg: (
			<svg viewBox="0 0 64 40" fill="none" aria-hidden="true">
				<rect x="18" y="5" width="28" height="3" fill="#8c8f94" />
				<rect x="22" y="10" width="20" height="2" fill="#c3c4c7" />
				<rect x="6" y="16" width="52" height="19" fill="#dcdcde" />
			</svg>
		),
	},
	{
		value: 'split',
		label: __( 'Chia đôi', 'laca' ),
		svg: (
			<svg viewBox="0 0 64 40" fill="none" aria-hidden="true">
				<rect x="6" y="20" width="20" height="3.5" fill="#8c8f94" />
				<rect x="6" y="26" width="18" height="2" fill="#c3c4c7" />
				<rect x="6" y="30" width="12" height="2" fill="#c3c4c7" />
				<rect x="32" y="5" width="26" height="30" fill="#dcdcde" />
			</svg>
		),
	},
	{
		value: 'statement',
		label: __( 'Chỉ chữ', 'laca' ),
		svg: (
			<svg viewBox="0 0 64 40" fill="none" aria-hidden="true">
				<rect x="6" y="6" width="38" height="5" fill="#8c8f94" />
				<rect x="6" y="13" width="28" height="5" fill="#8c8f94" />
				<line
					x1="6"
					y1="23"
					x2="58"
					y2="23"
					stroke="#c3c4c7"
					strokeWidth="1"
				/>
				<rect x="6" y="27" width="14" height="2" fill="#c3c4c7" />
				<rect x="26" y="27" width="32" height="2" fill="#c3c4c7" />
				<rect x="26" y="31" width="22" height="2" fill="#c3c4c7" />
			</svg>
		),
	},
	{
		value: 'fullbleed',
		label: __( 'Ảnh tràn viền', 'laca' ),
		svg: (
			<svg viewBox="0 0 64 40" fill="none" aria-hidden="true">
				<rect x="0" y="3" width="64" height="18" fill="#dcdcde" />
				<rect x="6" y="25" width="24" height="3.5" fill="#8c8f94" />
				<rect x="36" y="25" width="22" height="2" fill="#c3c4c7" />
				<rect x="36" y="29" width="16" height="2" fill="#c3c4c7" />
			</svg>
		),
	},
	{
		value: 'portrait',
		label: __( 'Chân dung', 'laca' ),
		svg: (
			<svg viewBox="0 0 64 40" fill="none" aria-hidden="true">
				<circle cx="32" cy="11" r="6" fill="#dcdcde" />
				<rect x="18" y="21" width="28" height="3.5" fill="#8c8f94" />
				<rect x="21" y="27" width="22" height="2" fill="#c3c4c7" />
				<rect x="26" y="32" width="12" height="2" fill="#c3c4c7" />
			</svg>
		),
	},
	{
		value: 'triptych',
		label: __( 'Ba khung ảnh', 'laca' ),
		svg: (
			<svg viewBox="0 0 64 40" fill="none" aria-hidden="true">
				<rect x="6" y="4" width="26" height="3" fill="#8c8f94" />
				<rect x="6" y="9" width="20" height="2" fill="#c3c4c7" />
				<rect x="6" y="15" width="15" height="19" fill="#dcdcde" />
				<rect x="24.5" y="19" width="15" height="15" fill="#dcdcde" />
				<rect x="43" y="15" width="15" height="19" fill="#dcdcde" />
			</svg>
		),
	},
];

const EMPTY_GALLERY_SLOT = {
	id: 0,
	url: '',
	alt: '',
	label: '',
	href: '',
};

function normalizeGallery( raw ) {
	const arr = Array.isArray( raw ) ? raw.slice( 0, 3 ) : [];
	while ( arr.length < 3 ) {
		arr.push( { ...EMPTY_GALLERY_SLOT } );
	}
	return arr.map( ( item ) => ( {
		id: Number( item?.id ) || 0,
		url: item?.url || '',
		alt: item?.alt || '',
		label: item?.label || '',
		href: item?.href || '',
	} ) );
}

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		layout = 'center',
		metaLine = '',
		textAlign = '',
		portraitShape = 'circle',
		gallery = [],
		title,
		titleItalic,
		lead,
		primaryText,
		primaryUrl,
		secondaryText,
		secondaryUrl,
		linkText,
		linkUrl,
		imageId,
		imageUrl,
		imageCaption,
		captionLinkText,
		captionLinkUrl,
	} = attributes;

	const [ openSlot, setOpenSlot ] = useState( 0 );
	const radioRefs = useRef( [] );

	const validLayout = LAYOUT_OPTIONS.some( ( o ) => o.value === layout )
		? layout
		: 'center';

	const sectionClasses = [ 'ed-section', 'block-hero-editorial' ];
	if ( validLayout !== 'center' ) {
		sectionClasses.push( `block-hero-editorial--${ validLayout }` );
	}
	if (
		textAlign &&
		[ 'center', 'portrait', 'statement' ].includes( validLayout )
	) {
		sectionClasses.push( `block-hero-editorial--align-${ textAlign }` );
	}

	const blockProps = useBlockProps( {
		className: sectionClasses.join( ' ' ),
	} );

	const mediaUrl = useSelect(
		( select ) => {
			if ( ! imageId ) {
				return '';
			}
			const media = select( coreStore ).getMedia( imageId );
			return (
				media?.media_details?.sizes?.large?.source_url ||
				media?.source_url ||
				''
			);
		},
		[ imageId ]
	);

	const resolvedImageUrl = mediaUrl || imageUrl;

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Hero Editorial', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const gallerySlots = normalizeGallery( gallery );

	const updateGallerySlot = ( idx, patch ) => {
		const next = gallerySlots.map( ( slot, i ) =>
			i === idx ? { ...slot, ...patch } : slot
		);
		setAttributes( { gallery: next } );
	};

	const handleRadioKeyDown = ( e, currentIndex ) => {
		let nextIndex = -1;
		if ( e.key === 'ArrowRight' || e.key === 'ArrowDown' ) {
			nextIndex = ( currentIndex + 1 ) % LAYOUT_OPTIONS.length;
		} else if ( e.key === 'ArrowLeft' || e.key === 'ArrowUp' ) {
			nextIndex =
				( currentIndex - 1 + LAYOUT_OPTIONS.length ) %
				LAYOUT_OPTIONS.length;
		} else if ( e.key === 'Home' ) {
			nextIndex = 0;
		} else if ( e.key === 'End' ) {
			nextIndex = LAYOUT_OPTIONS.length - 1;
		}

		if ( nextIndex !== -1 ) {
			e.preventDefault();
			setAttributes( { layout: LAYOUT_OPTIONS[ nextIndex ].value } );
			radioRefs.current[ nextIndex ]?.focus();
		}
	};

	const showSingleImageControls =
		validLayout !== 'statement' && validLayout !== 'triptych';
	const showAlignControl = [ 'center', 'portrait', 'statement' ].includes(
		validLayout
	);
	const showCaptionControls =
		validLayout === 'center' ||
		validLayout === 'split' ||
		validLayout === 'fullbleed';

	const renderTitle = ( extraClass = 'ed-h1' ) => (
		<h1 className={ `hero-ed__title ${ extraClass }` }>
			<RichText
				tagName="span"
				value={ title }
				onChange={ ( val ) => setAttributes( { title: val } ) }
				placeholder={ __(
					'Làm web, dựng thương hiệu, rồi lên đường',
					'laca'
				) }
				allowedFormats={ [] }
			/>
			{ titleItalic && (
				<>
					{ ' ' }
					<RichText
						tagName="span"
						value={ titleItalic }
						onChange={ ( val ) =>
							setAttributes( { titleItalic: val } )
						}
						allowedFormats={ [] }
					/>
				</>
			) }
		</h1>
	);

	const renderLead = () => (
		<RichText
			tagName="p"
			className="hero-ed__lead"
			value={ lead }
			onChange={ ( val ) => setAttributes( { lead: val } ) }
			placeholder={ __(
				'Thiết kế & phát triển website WordPress tinh gọn, tối ưu SEO, cùng ghi chép nghề và nhật ký những chuyến đi.',
				'laca'
			) }
			allowedFormats={ [ 'core/bold', 'core/italic' ] }
		/>
	);

	const renderActions = () =>
		( primaryText || secondaryText || ( linkText && linkUrl ) ) && (
			<div className="hero-ed__actions">
				{ primaryText && (
					<span className="ed-btn ed-btn--primary">
						{ primaryText }
					</span>
				) }
				{ secondaryText && (
					<span className="ed-btn ed-btn--secondary">
						{ secondaryText }
					</span>
				) }
				{ linkText && linkUrl && (
					<span className="ed-link hero-ed__text-link">
						{ linkText }
					</span>
				) }
			</div>
		);

	const renderCaption = ( wrap = false ) =>
		( imageCaption || ( captionLinkText && captionLinkUrl ) ) && (
			<figcaption
				className={ `hero-ed__caption ed-caption${
					wrap ? ' ed-wrap' : ''
				}` }
			>
				{ imageCaption && <span>{ imageCaption }</span> }
				{ captionLinkText && captionLinkUrl && (
					<span className="ed-link hero-ed__caption-link">
						{ captionLinkText }
					</span>
				) }
			</figcaption>
		);

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Bố cục', 'laca' ) }
					initialOpen={ true }
				>
					<div
						className="hero-ed-layout-grid"
						role="radiogroup"
						aria-label={ __( 'Chọn bố cục Hero', 'laca' ) }
					>
						{ LAYOUT_OPTIONS.map( ( opt, idx ) => {
							const isSelected = validLayout === opt.value;
							return (
								<button
									key={ opt.value }
									ref={ ( el ) => {
										radioRefs.current[ idx ] = el;
									} }
									type="button"
									role="radio"
									aria-checked={ isSelected }
									tabIndex={ isSelected ? 0 : -1 }
									className={ `hero-ed-layout-option${
										isSelected ? ' is-selected' : ''
									}` }
									onClick={ () =>
										setAttributes( { layout: opt.value } )
									}
									onKeyDown={ ( e ) =>
										handleRadioKeyDown( e, idx )
									}
								>
									{ opt.svg }
									<span className="hero-ed-layout-option__label">
										{ opt.label }
									</span>
								</button>
							);
						} ) }
					</div>

					<TextControl
						label={ __( 'Dòng phụ / vị trí (tùy chọn)', 'laca' ) }
						value={ metaLine }
						placeholder={ __(
							'Vd: Đà Nẵng · viết từ 2018',
							'laca'
						) }
						help={ __( 'Để trống sẽ không hiển thị.', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { metaLine: val } )
						}
					/>

					{ showAlignControl && (
						<SelectControl
							label={ __( 'Căn lề chữ', 'laca' ) }
							value={ textAlign }
							options={ [
								{
									label: __( 'Mặc định theo bố cục', 'laca' ),
									value: '',
								},
								{
									label: __( 'Căn trái', 'laca' ),
									value: 'left',
								},
								{
									label: __( 'Căn giữa', 'laca' ),
									value: 'center',
								},
							] }
							onChange={ ( val ) =>
								setAttributes( { textAlign: val } )
							}
						/>
					) }

					{ validLayout === 'portrait' && (
						<SelectControl
							label={ __( 'Hình dạng khung chân dung', 'laca' ) }
							value={ portraitShape }
							options={ [
								{
									label: __( 'Hình tròn', 'laca' ),
									value: 'circle',
								},
								{
									label: __( 'Hình vuông bo góc', 'laca' ),
									value: 'square',
								},
							] }
							onChange={ ( val ) =>
								setAttributes( { portraitShape: val } )
							}
						/>
					) }
				</PanelBody>

				<PanelBody
					title={ __( 'Nút hành động (CTA)', 'laca' ) }
					initialOpen={ false }
				>
					<TextControl
						label={ __( 'Chữ nút chính', 'laca' ) }
						value={ primaryText }
						placeholder={ __( 'Bắt đầu dự án', 'laca' ) }
						help={ __( 'Để trống sẽ ẩn nút chính.', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { primaryText: val } )
						}
					/>
					<TextControl
						label={ __( 'Đường dẫn nút chính', 'laca' ) }
						value={ primaryUrl }
						placeholder="/lien-he/"
						onChange={ ( val ) =>
							setAttributes( { primaryUrl: val } )
						}
					/>
					<TextControl
						label={ __( 'Chữ nút phụ', 'laca' ) }
						value={ secondaryText }
						placeholder={ __( 'Xem dịch vụ', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { secondaryText: val } )
						}
					/>
					<TextControl
						label={ __( 'Đường dẫn nút phụ', 'laca' ) }
						value={ secondaryUrl }
						placeholder="/services/"
						onChange={ ( val ) =>
							setAttributes( { secondaryUrl: val } )
						}
					/>
					<TextControl
						label={ __( 'Liên kết chữ (tùy chọn)', 'laca' ) }
						value={ linkText }
						placeholder={ __( 'Mình là ai →', 'laca' ) }
						help={ __(
							'Hiển thị dạng liên kết tối giản; có thể bỏ trống nút chính khi dùng liên kết chữ.',
							'laca'
						) }
						onChange={ ( val ) =>
							setAttributes( { linkText: val } )
						}
					/>
					<TextControl
						label={ __( 'Đường dẫn liên kết chữ', 'laca' ) }
						value={ linkUrl }
						placeholder="/gioi-thieu/"
						onChange={ ( val ) =>
							setAttributes( { linkUrl: val } )
						}
					/>
				</PanelBody>

				{ showSingleImageControls && (
					<PanelBody
						title={
							validLayout === 'portrait'
								? __( 'Ảnh chân dung', 'laca' )
								: __( 'Ảnh Hero & Chú thích', 'laca' )
						}
						initialOpen={ false }
					>
						<MediaUploadCheck>
							<MediaUpload
								onSelect={ ( media ) =>
									setAttributes( {
										imageId: media.id,
										imageUrl: media.url,
									} )
								}
								allowedTypes={ [ 'image' ] }
								value={ imageId }
								render={ ( { open } ) => (
									<div className="hero-ed-inspector-media">
										<Button
											variant="secondary"
											onClick={ open }
										>
											{ imageId
												? __( 'Đổi ảnh Hero', 'laca' )
												: __(
														'Chọn ảnh Hero',
														'laca'
												  ) }
										</Button>
										{ imageId > 0 && (
											<Button
												variant="link"
												isDestructive
												onClick={ () =>
													setAttributes( {
														imageId: 0,
														imageUrl: '',
													} )
												}
											>
												{ __( 'Gỡ ảnh', 'laca' ) }
											</Button>
										) }
									</div>
								) }
							/>
						</MediaUploadCheck>

						{ showCaptionControls && (
							<>
								<TextControl
									label={ __( 'Chú thích dưới ảnh', 'laca' ) }
									value={ imageCaption }
									placeholder={ __(
										'Hà Giang — Đèo Mã Pí Lèng',
										'laca'
									) }
									onChange={ ( val ) =>
										setAttributes( { imageCaption: val } )
									}
								/>
								<TextControl
									label={ __(
										'Chữ liên kết chú thích',
										'laca'
									) }
									value={ captionLinkText }
									placeholder={ __(
										'Đọc nhật ký hành trình',
										'laca'
									) }
									onChange={ ( val ) =>
										setAttributes( {
											captionLinkText: val,
										} )
									}
								/>
								<TextControl
									label={ __(
										'Đường dẫn liên kết chú thích',
										'laca'
									) }
									value={ captionLinkUrl }
									placeholder="https://…"
									help={ __(
										'Chỉ hiển thị liên kết khi nhập URL.',
										'laca'
									) }
									onChange={ ( val ) =>
										setAttributes( {
											captionLinkUrl: val,
										} )
									}
								/>
							</>
						) }
					</PanelBody>
				) }

				{ validLayout === 'triptych' && (
					<PanelBody
						title={ __( 'Ba khung ảnh (Triptych)', 'laca' ) }
						initialOpen={ true }
					>
						{ gallerySlots.map( ( slot, idx ) => {
							const isOpen = openSlot === idx;
							const slotHeading =
								slot.label ||
								sprintf(
									/* translators: %d: photo frame number (1 to 3) */
									__( 'Khung ảnh %d', 'laca' ),
									idx + 1
								);
							return (
								<div
									key={ idx }
									className="hero-ed-gallery-card"
								>
									<div className="hero-ed-gallery-card__head">
										<Button
											variant="tertiary"
											size="small"
											onClick={ () =>
												setOpenSlot( isOpen ? -1 : idx )
											}
											aria-expanded={ isOpen }
										>
											{ isOpen ? '▾ ' : '▸ ' }
											{ slotHeading }
										</Button>
									</div>

									{ isOpen && (
										<div className="hero-ed-gallery-card__body">
											{ slot.url && (
												<img
													src={ slot.url }
													alt={
														slot.alt ||
														slot.label ||
														''
													}
													className="hero-ed-gallery-card__thumb"
												/>
											) }
											<MediaUploadCheck>
												<MediaUpload
													onSelect={ ( media ) =>
														updateGallerySlot(
															idx,
															{
																id: media.id,
																url: media.url,
																alt:
																	media.alt ||
																	slot.alt,
															}
														)
													}
													allowedTypes={ [ 'image' ] }
													value={ slot.id }
													render={ ( { open } ) => (
														<div className="hero-ed-inspector-media">
															<Button
																variant="secondary"
																size="small"
																onClick={ open }
															>
																{ slot.id
																	? __(
																			'Đổi ảnh',
																			'laca'
																	  )
																	: __(
																			'Chọn ảnh',
																			'laca'
																	  ) }
															</Button>
															{ slot.id > 0 && (
																<Button
																	variant="link"
																	size="small"
																	isDestructive
																	onClick={ () =>
																		updateGallerySlot(
																			idx,
																			{
																				id: 0,
																				url: '',
																			}
																		)
																	}
																>
																	{ __(
																		'Gỡ ảnh',
																		'laca'
																	) }
																</Button>
															) }
														</div>
													) }
												/>
											</MediaUploadCheck>
											<TextControl
												label={ __(
													'Nhãn nhỏ (tùy chọn)',
													'laca'
												) }
												value={ slot.label }
												placeholder={ __(
													'Vd: Viết mã / Ghi chép / Hành trình',
													'laca'
												) }
												onChange={ ( val ) =>
													updateGallerySlot( idx, {
														label: val,
													} )
												}
											/>
											<TextControl
												label={ __(
													'Đường dẫn (tùy chọn)',
													'laca'
												) }
												value={ slot.href }
												placeholder="/category/hanh-trinh/"
												onChange={ ( val ) =>
													updateGallerySlot( idx, {
														href: val,
													} )
												}
											/>
											<TextControl
												label={ __(
													'Mô tả ảnh (alt)',
													'laca'
												) }
												value={ slot.alt }
												onChange={ ( val ) =>
													updateGallerySlot( idx, {
														alt: val,
													} )
												}
											/>
										</div>
									) }
								</div>
							);
						} ) }
					</PanelBody>
				) }
			</InspectorControls>

			<section { ...blockProps }>
				{ validLayout === 'center' && (
					<div className="ed-wrap">
						<div className="hero-ed__stack">
							<div className="hero-ed__content">
								{ metaLine && (
									<p className="hero-ed__meta ed-eyebrow">
										{ metaLine }
									</p>
								) }
								{ renderTitle() }
								{ renderLead() }
								{ renderActions() }
							</div>

							<figure className="hero-ed__figure">
								<div className="ed-media ed-media--16x7 hero-ed__media">
									{ resolvedImageUrl ? (
										<img
											src={ resolvedImageUrl }
											alt={ imageCaption || '' }
										/>
									) : (
										<div className="ed-media--empty hero-ed__placeholder">
											<span>
												{ __( 'Chưa có ảnh', 'laca' ) }
											</span>
										</div>
									) }
								</div>
								{ renderCaption( false ) }
							</figure>
						</div>
					</div>
				) }

				{ validLayout === 'split' && (
					<div className="ed-wrap">
						<div className="hero-ed__split">
							<div className="hero-ed__content">
								{ metaLine && (
									<p className="hero-ed__meta ed-eyebrow">
										{ metaLine }
									</p>
								) }
								{ renderTitle() }
								{ renderLead() }
								{ renderActions() }
							</div>

							<figure className="hero-ed__figure hero-ed__figure--split">
								<div
									className={ `ed-media ed-media--4x5 hero-ed__media${
										! resolvedImageUrl
											? ' ed-media--empty'
											: ''
									}` }
								>
									{ resolvedImageUrl && (
										<img
											src={ resolvedImageUrl }
											alt={ imageCaption || '' }
										/>
									) }
								</div>
								{ renderCaption( false ) }
							</figure>
						</div>
					</div>
				) }

				{ validLayout === 'statement' && (
					<div className="ed-wrap">
						<div className="hero-ed__statement">
							{ renderTitle( 'hero-ed__title--display' ) }
							<hr className="hero-ed__rule" aria-hidden="true" />
							<div className="hero-ed__statement-foot">
								<div className="hero-ed__statement-meta">
									{ metaLine && (
										<p className="hero-ed__meta ed-eyebrow">
											{ metaLine }
										</p>
									) }
								</div>
								<div className="hero-ed__statement-body">
									{ renderLead() }
									{ renderActions() }
								</div>
							</div>
						</div>
					</div>
				) }

				{ validLayout === 'fullbleed' && (
					<>
						<div className="ed-wrap hero-ed__fullbleed-copy">
							<div className="hero-ed__fullbleed-grid">
								<div className="hero-ed__fullbleed-left">
									{ metaLine && (
										<p className="hero-ed__meta ed-eyebrow">
											{ metaLine }
										</p>
									) }
									{ renderTitle() }
								</div>
								<div className="hero-ed__fullbleed-right">
									{ renderLead() }
									{ renderActions() }
								</div>
							</div>
						</div>

						<figure className="hero-ed__figure hero-ed__figure--fullbleed">
							<div
								className={ `ed-media hero-ed__media hero-ed__media--fullbleed${
									! resolvedImageUrl ? ' ed-media--empty' : ''
								}` }
							>
								{ resolvedImageUrl && (
									<img
										src={ resolvedImageUrl }
										alt={ imageCaption || '' }
									/>
								) }
							</div>
							{ renderCaption( true ) }
						</figure>
					</>
				) }

				{ validLayout === 'portrait' && (
					<div className="ed-wrap">
						<div className="hero-ed__portrait">
							<div className="hero-ed__content">
								{ metaLine && (
									<p className="hero-ed__meta ed-eyebrow">
										{ metaLine }
									</p>
								) }
								{ renderTitle() }
								{ renderLead() }
								{ renderActions() }
							</div>

							<figure className="hero-ed__portrait-figure">
								<div
									className={ `hero-ed__portrait-frame hero-ed__portrait-frame--${ portraitShape }${
										! resolvedImageUrl
											? ' ed-media--empty'
											: ''
									}` }
								>
									{ resolvedImageUrl && (
										<img
											src={ resolvedImageUrl }
											alt={ imageCaption || '' }
										/>
									) }
								</div>
							</figure>
						</div>
					</div>
				) }

				{ validLayout === 'triptych' && (
					<div className="ed-wrap">
						<div className="hero-ed__triptych-wrap">
							<div className="hero-ed__content">
								{ metaLine && (
									<p className="hero-ed__meta ed-eyebrow">
										{ metaLine }
									</p>
								) }
								{ renderTitle() }
								{ renderLead() }
								{ renderActions() }
							</div>

							<div className="hero-ed__triptych">
								{ gallerySlots.map( ( slot, idx ) => {
									const isMiddle = idx === 1;
									const ratioCls = isMiddle
										? 'ed-media--1x1'
										: 'ed-media--4x5';
									return (
										<figure
											key={ idx }
											className={ `hero-ed__triptych-item${
												isMiddle
													? ' hero-ed__triptych-item--offset'
													: ''
											}` }
										>
											<div
												className={ `ed-media ${ ratioCls } hero-ed__triptych-media${
													! slot.url
														? ' ed-media--empty'
														: ''
												}` }
											>
												{ slot.url && (
													<img
														src={ slot.url }
														alt={
															slot.alt ||
															slot.label ||
															''
														}
													/>
												) }
											</div>
											{ slot.label && (
												<figcaption className="hero-ed__triptych-label ed-meta">
													<span>{ slot.label }</span>
													{ slot.href && (
														<span
															className="hero-ed__triptych-arrow"
															aria-hidden="true"
														>
															→
														</span>
													) }
												</figcaption>
											) }
										</figure>
									);
								} ) }
							</div>
						</div>
					</div>
				) }
			</section>
		</>
	);
}
