import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	RichText,
	useBlockEditContext,
} from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	RangeControl,
	Notice,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import previewImage from './preview.png';

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		title,
		lead,
		leftTitle,
		leftTermSlug = 'ghi-chep-nghe',
		leftCount = 4,
		rightTitle,
		rightTermSlug = 'hanh-trinh',
		moreText,
	} = attributes;

	const blockProps = useBlockProps( {
		className: 'ed-section block-journal-split',
	} );

	const { leftTerm, rightTerm } = useSelect(
		( select ) => {
			const core = select( coreStore );
			const allCats =
				core.getEntityRecords( 'taxonomy', 'category', {
					per_page: 100,
					hide_empty: false,
				} ) || [];
			return {
				leftTerm:
					allCats.find( ( c ) => c.slug === leftTermSlug ) || null,
				rightTerm:
					allCats.find( ( c ) => c.slug === rightTermSlug ) || null,
			};
		},
		[ leftTermSlug, rightTermSlug ]
	);

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Hai cuốn sổ', 'laca' ) }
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
					title={ __( 'Cột trái — Ghi chép nghề', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Tiêu đề cột trái', 'laca' ) }
						value={ leftTitle }
						placeholder={ __( 'Ghi chép nghề', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { leftTitle: val } )
						}
					/>
					<TextControl
						label={ __( 'Slug chuyên mục cột trái', 'laca' ) }
						value={ leftTermSlug }
						placeholder="ghi-chep-nghe"
						help={ __(
							'Slug chuyên mục (gồm cả mục con), ví dụ: ghi-chep-nghe.',
							'laca'
						) }
						onChange={ ( val ) =>
							setAttributes( { leftTermSlug: val } )
						}
					/>
					<RangeControl
						label={ __( 'Số bài cột trái', 'laca' ) }
						value={ leftCount }
						min={ 1 }
						max={ 8 }
						onChange={ ( val ) =>
							setAttributes( { leftCount: val } )
						}
					/>
				</PanelBody>

				<PanelBody
					title={ __( 'Cột phải — Hành trình', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Tiêu đề cột phải', 'laca' ) }
						value={ rightTitle }
						placeholder={ __( 'Hành trình', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { rightTitle: val } )
						}
					/>
					<TextControl
						label={ __( 'Slug chuyên mục cột phải', 'laca' ) }
						value={ rightTermSlug }
						placeholder="hanh-trinh"
						help={ __(
							'Slug chuyên mục (gồm cả mục con), ví dụ: hanh-trinh. Luôn lấy 3 bài mới nhất (1 ảnh 16:9 + 2 ảnh 4:3).',
							'laca'
						) }
						onChange={ ( val ) =>
							setAttributes( { rightTermSlug: val } )
						}
					/>
					<TextControl
						label={ __( 'Chữ liên kết "Xem thêm"', 'laca' ) }
						value={ moreText }
						placeholder={ __( 'Xem tất cả', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { moreText: val } )
						}
					/>
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				<div className="ed-wrap">
					<div className="journal-split__head">
						<RichText
							tagName="h2"
							className="ed-h2"
							value={ title }
							onChange={ ( val ) =>
								setAttributes( { title: val } )
							}
							placeholder={ __( 'Hai cuốn sổ ghi chép', 'laca' ) }
							allowedFormats={ [] }
						/>
						<RichText
							tagName="p"
							className="journal-split__lead"
							value={ lead }
							onChange={ ( val ) =>
								setAttributes( { lead: val } )
							}
							placeholder={ __(
								'Một bên là bài học từ công việc làm web, một bên là nhật ký từ những cung đường.',
								'laca'
							) }
							allowedFormats={ [] }
						/>
					</div>

					<div className="journal-split__grid">
						<div className="journal-split__col">
							<div className="journal-split__col-head">
								<h3 className="journal-split__col-title">
									{ leftTitle ||
										__( 'Ghi chép nghề', 'laca' ) }
								</h3>
								<span className="ed-link">
									{ moreText || __( 'Xem tất cả', 'laca' ) }
								</span>
							</div>

							{ ! leftTerm || leftTerm.count === 0 ? (
								<Notice
									status="warning"
									isDismissible={ false }
								>
									{ __(
										'Chưa có bài viết trong chuyên mục slug:',
										'laca'
									) }{ ' ' }
									<code>{ leftTermSlug }</code>
									{ '. ' }
									{ __(
										'Cột trống sẽ tự ẩn ngoài frontend.',
										'laca'
									) }
								</Notice>
							) : (
								<div className="journal-split__compact-list">
									{ Array.from(
										{ length: Math.min( leftCount, 4 ) },
										( _, i ) => (
											<div
												key={ i }
												className="ed-card ed-card--compact"
											>
												<div className="ed-card__link">
													<div className="ed-card__meta ed-meta">
														{ leftTerm.name } · 4{ ' ' }
														{ __(
															'phút đọc',
															'laca'
														) }
													</div>
													<div className="ed-card__title">
														{ __(
															'Bài viết tự động từ',
															'laca'
														) }{ ' ' }
														{ leftTerm.name } #
														{ i + 1 }
													</div>
												</div>
											</div>
										)
									) }
								</div>
							) }
						</div>

						<div className="journal-split__col">
							<div className="journal-split__col-head">
								<h3 className="journal-split__col-title">
									{ rightTitle || __( 'Hành trình', 'laca' ) }
								</h3>
								<span className="ed-link">
									{ moreText || __( 'Xem tất cả', 'laca' ) }
								</span>
							</div>

							{ ! rightTerm || rightTerm.count === 0 ? (
								<Notice
									status="warning"
									isDismissible={ false }
								>
									{ __(
										'Chưa có bài viết trong chuyên mục slug:',
										'laca'
									) }{ ' ' }
									<code>{ rightTermSlug }</code>
									{ '. ' }
									{ __(
										'Cột trống sẽ tự ẩn ngoài frontend.',
										'laca'
									) }
								</Notice>
							) : (
								<div className="journal-split__photos">
									<div className="ed-media ed-media--empty ed-media--16x9">
										<span>
											{ __(
												'Bài hành trình nổi bật (16:9)',
												'laca'
											) }
										</span>
									</div>
									<div className="journal-split__subgrid">
										<div className="ed-media ed-media--empty ed-media--4x3">
											<span>
												{ __(
													'Bài hành trình #2 (4:3)',
													'laca'
												) }
											</span>
										</div>
										<div className="ed-media ed-media--empty ed-media--4x3">
											<span>
												{ __(
													'Bài hành trình #3 (4:3)',
													'laca'
												) }
											</span>
										</div>
									</div>
								</div>
							) }
						</div>
					</div>
				</div>
			</section>
		</>
	);
}
