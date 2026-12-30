import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	useBlockEditContext,
} from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	RangeControl,
	SelectControl,
	Disabled,
	Spinner,
} from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		eyebrow = '',
		title = '',
		termSlug = 'til',
		count = 6,
		moreText = '',
		surface = 'default',
	} = attributes;

	const blockProps = useBlockProps();

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div className="ed-section ed-section--alt block-til-strip">
				<div className="ed-wrap">
					<div className="ed-section-head">
						<div>
							<p className="ed-eyebrow">
								{ __( 'TIL', 'laca' ) }
							</p>
							<h2 className="ed-h2">
								{ __( 'Mẹo nhanh', 'laca' ) }
							</h2>
						</div>
					</div>
					<ol className="til-strip__grid">
						<li className="til-strip__item">
							<span className="til-strip__link">
								<span className="til-strip__num ed-eyebrow">
									01
								</span>
								<span className="til-strip__title">
									{ __(
										'Tắt script wp-emoji mặc định bằng 3 dòng code',
										'laca'
									) }
								</span>
								<span className="til-strip__meta ed-meta">
									{ __( '1 phút đọc', 'laca' ) }
								</span>
							</span>
						</li>
						<li className="til-strip__item">
							<span className="til-strip__link">
								<span className="til-strip__num ed-eyebrow">
									02
								</span>
								<span className="til-strip__title">
									{ __(
										'Bật no_found_rows cho WP_Query không phân trang',
										'laca'
									) }
								</span>
								<span className="til-strip__meta ed-meta">
									{ __( '1 phút đọc', 'laca' ) }
								</span>
							</span>
						</li>
						<li className="til-strip__item">
							<span className="til-strip__link">
								<span className="til-strip__num ed-eyebrow">
									03
								</span>
								<span className="til-strip__title">
									{ __(
										'Chỉ preload 2 file font chính dạng woff2',
										'laca'
									) }
								</span>
								<span className="til-strip__meta ed-meta">
									{ __( '2 phút đọc', 'laca' ) }
								</span>
							</span>
						</li>
					</ol>
				</div>
			</div>
		);
	}

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Cài đặt Mẹo nhanh', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Nhãn nhỏ (Eyebrow)', 'laca' ) }
						value={ eyebrow }
						placeholder="TIL"
						onChange={ ( val ) =>
							setAttributes( { eyebrow: val } )
						}
					/>
					<TextControl
						label={ __( 'Tiêu đề khối', 'laca' ) }
						value={ title }
						placeholder={ __( 'Mẹo nhanh', 'laca' ) }
						onChange={ ( val ) => setAttributes( { title: val } ) }
					/>
					<TextControl
						label={ __( 'Slug chuyên mục TIL', 'laca' ) }
						value={ termSlug }
						placeholder="til"
						help={ __(
							'Mặc định dùng slug chuyên mục TIL (til).',
							'laca'
						) }
						onChange={ ( val ) =>
							setAttributes( { termSlug: val } )
						}
					/>
					<RangeControl
						label={ __( 'Số bài hiển thị', 'laca' ) }
						value={ count }
						min={ 3 }
						max={ 8 }
						onChange={ ( val ) =>
							setAttributes( {
								count: Math.max(
									3,
									Math.min( 8, Number( val ) || 6 )
								),
							} )
						}
					/>
					<TextControl
						label={ __( 'Chữ liên kết xem thêm', 'laca' ) }
						value={ moreText }
						placeholder={ __( 'Xem tất cả mẹo →', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { moreText: val } )
						}
					/>
					<SelectControl
						label={ __( 'Màu nền khối', 'laca' ) }
						value={ surface }
						options={ [
							{
								label: __( 'Nền giấy trắng', 'laca' ),
								value: 'default',
							},
							{
								label: __( 'Nền giấy phụ (--alt)', 'laca' ),
								value: 'alt',
							},
							{
								label: __( 'Nền mực tối (--ink)', 'laca' ),
								value: 'ink',
							},
						] }
						onChange={ ( val ) =>
							setAttributes( { surface: val } )
						}
					/>
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				<Disabled>
					<ServerSideRender
						block={ metadata.name }
						attributes={ attributes }
						LoadingResponsePlaceholder={ () => (
							<div className="ed-ssr-loading">
								<Spinner />
								<span>{ __( 'Đang tải…', 'laca' ) }</span>
							</div>
						) }
					/>
				</Disabled>
			</div>
		</>
	);
}
