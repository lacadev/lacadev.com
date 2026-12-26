import { __ } from '@wordpress/i18n';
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
	ToggleControl,
	Button,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import previewImage from './preview.png';

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		imageId,
		imageUrl,
		asIntro = false,
		title,
		lead = '',
		content,
		tags = '',
		linkText,
		linkUrl,
		link2Text = '',
		link2Url = '',
		imagePosition = 'left',
		imageShape = 'circle',
	} = attributes;

	const classList = [ 'ed-section', 'block-about-split' ];
	if ( imagePosition === 'right' ) {
		classList.push( 'block-about-split--right' );
	}
	if ( asIntro ) {
		classList.push( 'block-about-split--intro' );
	}
	if ( imageShape === 'portrait' ) {
		classList.push( 'block-about-split--portrait' );
	}

	const blockProps = useBlockProps( {
		className: classList.join( ' ' ),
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
					alt={ __( 'Xem trước Giới thiệu', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const portraitCls =
		imageShape === 'portrait'
			? 'ed-media ed-media--4x5 about-sp__portrait about-sp__portrait--4x5'
			: 'ed-media about-sp__portrait';

	const hasLink2 = Boolean( link2Text && link2Url );

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Bố cục & Ảnh chân dung', 'laca' ) }
					initialOpen={ true }
				>
					<ToggleControl
						label={ __( 'Dùng làm mở đầu trang', 'laca' ) }
						help={ __(
							'Hiển thị breadcrumb, dùng thẻ H1 và nút hành động dạng chính/viền.',
							'laca'
						) }
						checked={ Boolean( asIntro ) }
						onChange={ ( val ) =>
							setAttributes( { asIntro: val } )
						}
					/>

					<SelectControl
						label={ __( 'Dáng ảnh', 'laca' ) }
						value={ imageShape }
						options={ [
							{
								label: __( 'Tròn 1:1', 'laca' ),
								value: 'circle',
							},
							{
								label: __( 'Chân dung 4:5', 'laca' ),
								value: 'portrait',
							},
						] }
						onChange={ ( val ) =>
							setAttributes( { imageShape: val } )
						}
					/>

					<SelectControl
						label={ __( 'Vị trí ảnh', 'laca' ) }
						value={ imagePosition }
						options={ [
							{ label: __( 'Trái', 'laca' ), value: 'left' },
							{ label: __( 'Phải', 'laca' ), value: 'right' },
						] }
						onChange={ ( val ) =>
							setAttributes( { imagePosition: val } )
						}
					/>

					<TextControl
						label={ __( 'Dòng công cụ / thẻ', 'laca' ) }
						value={ tags }
						placeholder="WordPress · PHP · SCSS"
						help={ __(
							'In dạng dòng meta không viền dưới đoạn nội dung.',
							'laca'
						) }
						onChange={ ( val ) => setAttributes( { tags: val } ) }
					/>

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
								<div className="about-sp-inspector-media">
									<Button
										variant="secondary"
										onClick={ open }
									>
										{ imageId
											? __( 'Đổi ảnh chân dung', 'laca' )
											: __(
													'Chọn ảnh chân dung',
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
				</PanelBody>

				<PanelBody
					title={ __( 'Liên kết xem thêm', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Chữ liên kết 1', 'laca' ) }
						value={ linkText }
						placeholder={ __( 'Đọc thêm về mình', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { linkText: val } )
						}
					/>
					<TextControl
						label={ __( 'Đường dẫn liên kết 1', 'laca' ) }
						value={ linkUrl }
						placeholder="/gioi-thieu/"
						help={ __(
							'Để trống sẽ dẫn về trang /gioi-thieu/.',
							'laca'
						) }
						onChange={ ( val ) =>
							setAttributes( { linkUrl: val } )
						}
					/>
					<TextControl
						label={ __( 'Chữ liên kết 2', 'laca' ) }
						value={ link2Text }
						placeholder={ __( 'Liên hệ', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { link2Text: val } )
						}
					/>
					<TextControl
						label={ __( 'Đường dẫn liên kết 2', 'laca' ) }
						value={ link2Url }
						placeholder="/lien-he/"
						onChange={ ( val ) =>
							setAttributes( { link2Url: val } )
						}
					/>
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				<div className="ed-wrap">
					{ asIntro && (
						<div className="about-sp__breadcrumb ed-meta">
							{ __( 'Trang chủ / Giới thiệu', 'laca' ) }
						</div>
					) }

					<div className="about-sp__grid">
						<div className="about-sp__media-col">
							{ resolvedImageUrl ? (
								<div className={ portraitCls }>
									<img
										src={ resolvedImageUrl }
										alt={
											title ||
											__( 'Ảnh chân dung', 'laca' )
										}
									/>
								</div>
							) : (
								<div
									className={ `${ portraitCls } ed-media--empty` }
								>
									<span>{ __( 'Chưa có ảnh', 'laca' ) }</span>
								</div>
							) }
						</div>

						<div className="about-sp__content-col">
							<RichText
								tagName={ asIntro ? 'h1' : 'h2' }
								className={
									asIntro ? 'ed-h1 about-sp__title' : 'ed-h2'
								}
								value={ title }
								onChange={ ( val ) =>
									setAttributes( { title: val } )
								}
								placeholder={ __(
									'Đứng sau La Cà Dev',
									'laca'
								) }
								allowedFormats={ [] }
							/>

							{ ( asIntro || lead ) && (
								<RichText
									tagName="p"
									className="about-sp__lead"
									value={ lead }
									onChange={ ( val ) =>
										setAttributes( { lead: val } )
									}
									placeholder={ __(
										'Nhập câu dẫn ngắn dưới tiêu đề…',
										'laca'
									) }
									allowedFormats={ [] }
								/>
							) }

							<RichText
								tagName="div"
								multiline="p"
								className="about-sp__text"
								value={ content }
								onChange={ ( val ) =>
									setAttributes( { content: val } )
								}
								placeholder={ __(
									'Nhập 2 đoạn giới thiệu ngắn về bạn và cách làm việc…',
									'laca'
								) }
								allowedFormats={ [
									'core/bold',
									'core/italic',
									'core/link',
								] }
							/>

							{ tags && (
								<p className="about-sp__tags ed-meta">
									{ tags }
								</p>
							) }

							{ ( linkText || hasLink2 ) && (
								<div
									className={ `about-sp__action${
										asIntro || hasLink2
											? ' about-sp__actions'
											: ''
									}` }
								>
									{ linkText && (
										<span
											className={
												asIntro
													? 'ed-btn ed-btn--primary'
													: 'ed-link'
											}
										>
											{ linkText }
										</span>
									) }
									{ hasLink2 && (
										<span
											className={
												asIntro
													? 'ed-btn ed-btn--outline'
													: 'ed-link'
											}
										>
											{ link2Text }
										</span>
									) }
								</div>
							) }
						</div>
					</div>
				</div>
			</section>
		</>
	);
}
