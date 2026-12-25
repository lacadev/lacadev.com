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
	ToggleControl,
	SelectControl,
	Button,
} from '@wordpress/components';
import previewImage from './preview.png';

function getSurfaceClass( surface ) {
	if ( surface === 'alt' ) {
		return ' ed-section--alt';
	}
	if ( surface === 'ink' ) {
		return ' ed-section--ink';
	}
	return '';
}

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		portraitId = 0,
		portraitUrl = '',
		eyebrow = '',
		title = '',
		lead = '',
		showCopyEmail = true,
		copyEmailLabel = '',
		showZalo = true,
		zaloLabel = '',
		pdfId = 0,
		pdfUrl = '',
		pdfLabel = '',
		availabilityNote = '',
		surface = 'default',
	} = attributes;

	const blockProps = useBlockProps( {
		className: `ed-section${ getSurfaceClass(
			surface
		) } block-profile-hero`,
	} );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Mở đầu hồ sơ', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const displayCopyLabel = copyEmailLabel || __( 'Copy email', 'laca' );
	const displayZaloLabel = zaloLabel || __( 'Nhắn Zalo', 'laca' );
	const displayPdfLabel = pdfLabel || __( 'Tải hồ sơ PDF', 'laca' );

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Ảnh chân dung', 'laca' ) }
					initialOpen={ true }
				>
					<MediaUploadCheck>
						<MediaUpload
							onSelect={ ( media ) =>
								setAttributes( {
									portraitId: media?.id || 0,
									portraitUrl:
										media?.sizes?.thumbnail?.url ||
										media?.url ||
										'',
								} )
							}
							allowedTypes={ [ 'image' ] }
							value={ portraitId }
							render={ ( { open } ) => (
								<div className="ed-repeater-card__actions">
									<Button
										variant="secondary"
										onClick={ open }
									>
										{ portraitUrl
											? __( 'Đổi ảnh chân dung', 'laca' )
											: __(
													'Chọn ảnh chân dung',
													'laca'
											  ) }
									</Button>
									{ ( portraitId > 0 || portraitUrl ) && (
										<Button
											variant="tertiary"
											isDestructive
											onClick={ () =>
												setAttributes( {
													portraitId: 0,
													portraitUrl: '',
												} )
											}
										>
											{ __(
												'Dùng ảnh mặc định',
												'laca'
											) }
										</Button>
									) }
								</div>
							) }
						/>
					</MediaUploadCheck>
				</PanelBody>

				<PanelBody
					title={ __( 'Nút hành động nhanh', 'laca' ) }
					initialOpen={ true }
				>
					<ToggleControl
						label={ __( 'Hiện nút Copy email', 'laca' ) }
						help={ __(
							'Lấy email từ Cài đặt giao diện (Theme Options).',
							'laca'
						) }
						checked={ showCopyEmail }
						onChange={ ( val ) =>
							setAttributes( { showCopyEmail: val } )
						}
					/>
					{ showCopyEmail && (
						<TextControl
							label={ __( 'Nhãn nút Copy email', 'laca' ) }
							value={ copyEmailLabel }
							placeholder={ __( 'Copy email', 'laca' ) }
							onChange={ ( val ) =>
								setAttributes( { copyEmailLabel: val } )
							}
						/>
					) }

					<ToggleControl
						label={ __( 'Hiện nút Zalo', 'laca' ) }
						help={ __(
							'Lấy số từ tùy chọn Zalo hoặc Số điện thoại; tự ẩn nếu trống.',
							'laca'
						) }
						checked={ showZalo }
						onChange={ ( val ) =>
							setAttributes( { showZalo: val } )
						}
					/>
					{ showZalo && (
						<TextControl
							label={ __( 'Nhãn nút Zalo', 'laca' ) }
							value={ zaloLabel }
							placeholder={ __( 'Nhắn Zalo', 'laca' ) }
							onChange={ ( val ) =>
								setAttributes( { zaloLabel: val } )
							}
						/>
					) }

					<MediaUploadCheck>
						<MediaUpload
							onSelect={ ( media ) =>
								setAttributes( {
									pdfId: media?.id || 0,
									pdfUrl: media?.url || '',
								} )
							}
							allowedTypes={ [ 'application/pdf' ] }
							value={ pdfId }
							render={ ( { open } ) => (
								<div className="ed-repeater-card__actions">
									<Button
										variant="secondary"
										onClick={ open }
									>
										{ pdfUrl
											? __( 'Đổi file PDF hồ sơ', 'laca' )
											: __(
													'Chọn file PDF hồ sơ',
													'laca'
											  ) }
									</Button>
									{ ( pdfId > 0 || pdfUrl ) && (
										<Button
											variant="tertiary"
											isDestructive
											onClick={ () =>
												setAttributes( {
													pdfId: 0,
													pdfUrl: '',
												} )
											}
										>
											{ __( 'Gỡ PDF', 'laca' ) }
										</Button>
									) }
								</div>
							) }
						/>
					</MediaUploadCheck>
					{ ( pdfId > 0 || pdfUrl ) && (
						<TextControl
							label={ __( 'Nhãn nút tải PDF', 'laca' ) }
							value={ pdfLabel }
							placeholder={ __( 'Tải hồ sơ PDF', 'laca' ) }
							onChange={ ( val ) =>
								setAttributes( { pdfLabel: val } )
							}
						/>
					) }
				</PanelBody>

				<PanelBody
					title={ __( 'Nền hiển thị', 'laca' ) }
					initialOpen={ false }
				>
					<SelectControl
						label={ __( 'Bề mặt', 'laca' ) }
						value={ surface }
						options={ [
							{
								label: __( 'Mặc định (giấy)', 'laca' ),
								value: 'default',
							},
							{
								label: __( 'Giấy phụ (alt)', 'laca' ),
								value: 'alt',
							},
							{
								label: __( 'Nền mực tối (ink)', 'laca' ),
								value: 'ink',
							},
						] }
						onChange={ ( val ) =>
							setAttributes( { surface: val } )
						}
					/>
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				<div className="ed-wrap">
					<div className="profile-hero__inner">
						<div className="profile-hero__portrait">
							{ portraitUrl ? (
								<img src={ portraitUrl } alt="" />
							) : (
								<span className="profile-hero__portrait-placeholder">
									{ __( 'Ảnh', 'laca' ) }
								</span>
							) }
						</div>

						<RichText
							tagName="p"
							className="profile-hero__eyebrow ed-eyebrow"
							value={ eyebrow }
							onChange={ ( val ) =>
								setAttributes( { eyebrow: val } )
							}
							placeholder={ __(
								'La Cà Dev — WordPress · SEO · Thương hiệu',
								'laca'
							) }
							allowedFormats={ [] }
						/>

						<RichText
							tagName="h1"
							className="profile-hero__title ed-h1"
							value={ title }
							onChange={ ( val ) =>
								setAttributes( { title: val } )
							}
							placeholder={ __(
								'Làm web gọn, dựng thương hiệu rõ ràng.',
								'laca'
							) }
							allowedFormats={ [] }
						/>

						<RichText
							tagName="p"
							className="profile-hero__lead ed-lead"
							value={ lead }
							onChange={ ( val ) =>
								setAttributes( { lead: val } )
							}
							placeholder={ __(
								'Viết một câu ngắn mô tả công việc và giá trị mang lại…',
								'laca'
							) }
							allowedFormats={ [] }
						/>

						{ ( showCopyEmail ||
							showZalo ||
							pdfId > 0 ||
							pdfUrl ) && (
							<div className="profile-hero__actions">
								{ showCopyEmail && (
									<span className="ed-btn ed-btn--secondary">
										{ displayCopyLabel }
									</span>
								) }
								{ showZalo && (
									<span className="ed-btn ed-btn--secondary">
										{ displayZaloLabel }
									</span>
								) }
								{ ( pdfId > 0 || pdfUrl ) && (
									<span className="ed-btn ed-btn--ghost">
										{ displayPdfLabel }
									</span>
								) }
							</div>
						) }

						<RichText
							tagName="p"
							className="profile-hero__note ed-caption"
							value={ availabilityNote }
							onChange={ ( val ) =>
								setAttributes( { availabilityNote: val } )
							}
							placeholder={ __(
								'Dòng trạng thái (tùy chọn), vd: Đang nhận dự án từ tháng 1/2027',
								'laca'
							) }
							allowedFormats={ [] }
						/>
					</div>
				</div>
			</section>
		</>
	);
}
