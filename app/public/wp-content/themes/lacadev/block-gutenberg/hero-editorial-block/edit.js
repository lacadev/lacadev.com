import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	RichText,
	MediaUpload,
	MediaUploadCheck,
	useBlockEditContext,
} from '@wordpress/block-editor';
import { PanelBody, TextControl, Button } from '@wordpress/components';
import previewImage from './preview.png';

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		eyebrow,
		title,
		titleItalic,
		lead,
		primaryText,
		primaryUrl,
		secondaryText,
		secondaryUrl,
		imageId,
		imageUrl,
		imageCaption,
		captionLinkText,
		captionLinkUrl,
	} = attributes;

	const blockProps = useBlockProps( {
		className: 'ed-section block-hero-editorial',
	} );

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

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Nút hành động (CTA)', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Chữ nút chính', 'laca' ) }
						value={ primaryText }
						placeholder={ __( 'Bắt đầu dự án', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { primaryText: val } )
						}
					/>
					<TextControl
						label={ __( 'Đường dẫn nút chính', 'laca' ) }
						value={ primaryUrl }
						placeholder="/lien-he/"
						help={ __(
							'Để trống sẽ dẫn về trang /lien-he/.',
							'laca'
						) }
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
						placeholder="/dich-vu/"
						help={ __(
							'Để trống sẽ dẫn về trang /dich-vu/.',
							'laca'
						) }
						onChange={ ( val ) =>
							setAttributes( { secondaryUrl: val } )
						}
					/>
				</PanelBody>

				<PanelBody
					title={ __( 'Ảnh Hero (4:5) & Chú thích', 'laca' ) }
					initialOpen={ true }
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
											: __( 'Chọn ảnh Hero', 'laca' ) }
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
						label={ __( 'Chữ liên kết chú thích', 'laca' ) }
						value={ captionLinkText }
						placeholder={ __( 'Đọc nhật ký hành trình', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { captionLinkText: val } )
						}
					/>
					<TextControl
						label={ __( 'Đường dẫn liên kết chú thích', 'laca' ) }
						value={ captionLinkUrl }
						placeholder="https://…"
						help={ __(
							'Chỉ hiển thị liên kết khi nhập URL.',
							'laca'
						) }
						onChange={ ( val ) =>
							setAttributes( { captionLinkUrl: val } )
						}
					/>
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				<div className="ed-wrap">
					<div className="hero-ed__grid">
						<div className="hero-ed__content">
							<div className="hero-ed__eyebrow">
								<span
									className="hero-ed__dot"
									aria-hidden="true"
								/>
								<RichText
									tagName="span"
									value={ eyebrow }
									onChange={ ( val ) =>
										setAttributes( { eyebrow: val } )
									}
									placeholder={ __(
										'La Cà Dev · Studio độc lập tại Việt Nam',
										'laca'
									) }
									allowedFormats={ [] }
								/>
							</div>

							<h1 className="hero-ed__title">
								<RichText
									tagName="span"
									className="hero-ed__title-main"
									value={ title }
									onChange={ ( val ) =>
										setAttributes( { title: val } )
									}
									placeholder={ __(
										'Làm web, dựng thương hiệu —',
										'laca'
									) }
									allowedFormats={ [] }
								/>
								<RichText
									tagName="em"
									className="hero-ed__title-italic"
									value={ titleItalic }
									onChange={ ( val ) =>
										setAttributes( { titleItalic: val } )
									}
									placeholder={ __(
										'rồi xách ba lô lên và đi.',
										'laca'
									) }
									allowedFormats={ [] }
								/>
							</h1>

							<RichText
								tagName="p"
								className="hero-ed__lead"
								value={ lead }
								onChange={ ( val ) =>
									setAttributes( { lead: val } )
								}
								placeholder={ __(
									'Thiết kế & phát triển website WordPress tinh gọn, tối ưu SEO, cùng ghi chép nghề và nhật ký những chuyến đi.',
									'laca'
								) }
								allowedFormats={ [
									'core/bold',
									'core/italic',
								] }
							/>

							<div className="hero-ed__actions">
								<span className="ed-btn ed-btn--primary">
									{ primaryText ||
										__( 'Bắt đầu dự án', 'laca' ) }
								</span>
								{ secondaryText && (
									<span className="ed-btn ed-btn--outline">
										{ secondaryText }
									</span>
								) }
							</div>
						</div>

						<figure className="hero-ed__figure">
							<div className="ed-media hero-ed__media">
								{ imageUrl ? (
									<img
										src={ imageUrl }
										alt={ imageCaption || '' }
									/>
								) : (
									<div
										className="hero-ed__placeholder"
										aria-hidden="true"
									>
										<svg
											viewBox="0 0 400 500"
											fill="none"
											xmlns="http://www.w3.org/2000/svg"
										>
											<circle
												cx="296"
												cy="120"
												r="34"
												className="hero-ed__svg-sun"
											/>
											<path
												d="M0 370L115 245L205 330L292 220L400 340V500H0V370Z"
												className="hero-ed__svg-ridge-far"
											/>
											<path
												d="M0 415L148 300L256 392L345 318L400 375V500H0V415Z"
												className="hero-ed__svg-ridge-near"
											/>
										</svg>
									</div>
								) }
							</div>
							{ ( imageCaption ||
								( captionLinkText && captionLinkUrl ) ) && (
								<figcaption className="hero-ed__caption ed-meta">
									{ imageCaption && (
										<span>{ imageCaption }</span>
									) }
									{ captionLinkText && captionLinkUrl && (
										<span className="ed-link hero-ed__caption-link">
											{ captionLinkText }
										</span>
									) }
								</figcaption>
							) }
						</figure>
					</div>
				</div>
			</section>
		</>
	);
}
