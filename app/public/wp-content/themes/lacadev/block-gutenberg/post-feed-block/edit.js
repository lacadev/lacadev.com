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
	TextControl,
	RangeControl,
	ToggleControl,
} from '@wordpress/components';
import previewImage from './preview.png';

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		variant = 'list',
		title = '',
		termSlug = '',
		count = 6,
		showPagination = false,
		moreText = '',
		moreUrl = '',
	} = attributes;

	const blockProps = useBlockProps( {
		className: `ed-section block-post-feed block-post-feed--${ variant }`,
	} );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Danh sách bài viết', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const sampleCount = Math.min( count, variant === 'photo-grid' ? 3 : 4 );

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Cài đặt danh sách bài viết', 'laca' ) }
					initialOpen={ true }
				>
					<SelectControl
						label={ __( 'Kiểu hiển thị', 'laca' ) }
						value={ variant }
						options={ [
							{
								label: __(
									'Danh sách dòng (Ghi chép nghề)',
									'laca'
								),
								value: 'list',
							},
							{
								label: __(
									'Lưới ảnh 3:4 (Hành trình)',
									'laca'
								),
								value: 'photo-grid',
							},
						] }
						onChange={ ( val ) =>
							setAttributes( { variant: val } )
						}
					/>
					<TextControl
						label={ __( 'Slug chuyên mục', 'laca' ) }
						value={ termSlug }
						placeholder="ghi-chep-nghe"
						help={ __(
							'Slug chuyên mục, ví dụ ghi-chep-nghe hoặc hanh-trinh (bao gồm mục con). Để trống để lấy tất cả.',
							'laca'
						) }
						onChange={ ( val ) =>
							setAttributes( { termSlug: val } )
						}
					/>
					<RangeControl
						label={ __( 'Số bài viết', 'laca' ) }
						value={ count }
						min={ 1 }
						max={ 24 }
						onChange={ ( val ) => setAttributes( { count: val } ) }
					/>
					<ToggleControl
						label={ __( 'Hiển thị phân trang', 'laca' ) }
						checked={ showPagination }
						help={ __(
							'Chỉ nên bật khi dùng trong trang lưu trữ (archive).',
							'laca'
						) }
						onChange={ ( val ) =>
							setAttributes( { showPagination: val } )
						}
					/>
					<TextControl
						label={ __(
							'Chữ liên kết xem thêm (tùy chọn)',
							'laca'
						) }
						value={ moreText }
						placeholder={ __( 'Xem tất cả bài viết', 'laca' ) }
						help={ __( 'Để trống sẽ ẩn liên kết.', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { moreText: val } )
						}
					/>
					<TextControl
						label={ __( 'Đường dẫn xem thêm', 'laca' ) }
						value={ moreUrl }
						placeholder="/category/ghi-chep-nghe/"
						onChange={ ( val ) =>
							setAttributes( { moreUrl: val } )
						}
					/>
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				<div className="ed-wrap">
					<div className="post-feed__head">
						<RichText
							tagName="h2"
							className="ed-h2"
							value={ title }
							onChange={ ( val ) =>
								setAttributes( { title: val } )
							}
							placeholder={ __(
								'Tiêu đề mục (tùy chọn)…',
								'laca'
							) }
							allowedFormats={ [] }
						/>
						{ moreText && (
							<span className="ed-link">{ moreText }</span>
						) }
					</div>

					{ variant === 'photo-grid' ? (
						<div className="post-feed__grid">
							{ Array.from( { length: sampleCount }, ( _, i ) => (
								<div
									key={ i }
									className="ed-card ed-card--photo"
								>
									<div className="ed-media ed-media--empty ed-media--3x4">
										<span>
											{ __( 'Ảnh 3:4', 'laca' ) } #
											{ i + 1 }
										</span>
									</div>
									<div className="ed-card__body">
										<div className="ed-card__meta ed-meta">
											{ termSlug ||
												__( 'Hành trình', 'laca' ) }
										</div>
										<h3 className="ed-card__title">
											{ __( 'Bài viết tự động', 'laca' ) }{ ' ' }
											#{ i + 1 }
										</h3>
									</div>
								</div>
							) ) }
						</div>
					) : (
						<div className="post-feed__list">
							{ Array.from( { length: sampleCount }, ( _, i ) => (
								<div key={ i } className="ed-card ed-card--row">
									<div className="ed-card__link">
										<span className="ed-card__date ed-meta">
											2026
										</span>
										<div className="ed-card__body">
											<h3 className="ed-card__title">
												{ __(
													'Bài viết tự động',
													'laca'
												) }{ ' ' }
												#{ i + 1 }
											</h3>
											<p className="ed-card__excerpt">
												{ __(
													'Nội dung tóm tắt sẽ hiển thị tự động ngoài frontend.',
													'laca'
												) }
											</p>
										</div>
										<span className="ed-card__aside ed-meta">
											{ termSlug ||
												__( 'Ghi chép', 'laca' ) }
										</span>
									</div>
								</div>
							) ) }
						</div>
					) }
				</div>
			</section>
		</>
	);
}
