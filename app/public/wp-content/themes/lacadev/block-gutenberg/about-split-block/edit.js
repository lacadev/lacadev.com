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
		title,
		content,
		linkText,
		linkUrl,
		imagePosition = 'left',
	} = attributes;

	const blockProps = useBlockProps( {
		className: `ed-section block-about-split${
			imagePosition === 'right' ? ' block-about-split--right' : ''
		}`,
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

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Bố cục & Ảnh chân dung', 'laca' ) }
					initialOpen={ true }
				>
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
						label={ __( 'Chữ liên kết', 'laca' ) }
						value={ linkText }
						placeholder={ __( 'Đọc thêm về mình', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { linkText: val } )
						}
					/>
					<TextControl
						label={ __( 'Đường dẫn liên kết', 'laca' ) }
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
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				<div className="ed-wrap">
					<div className="about-sp__grid">
						<div className="about-sp__media-col">
							{ resolvedImageUrl ? (
								<div className="ed-media about-sp__portrait">
									<img
										src={ resolvedImageUrl }
										alt={
											title ||
											__( 'Ảnh chân dung', 'laca' )
										}
									/>
								</div>
							) : (
								<div className="ed-media ed-media--empty about-sp__portrait">
									<span>{ __( 'Chưa có ảnh', 'laca' ) }</span>
								</div>
							) }
						</div>

						<div className="about-sp__content-col">
							<RichText
								tagName="h2"
								className="ed-h2"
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

							{ linkText && (
								<div className="about-sp__action">
									<span className="ed-link">
										{ linkText }
									</span>
								</div>
							) }
						</div>
					</div>
				</div>
			</section>
		</>
	);
}
