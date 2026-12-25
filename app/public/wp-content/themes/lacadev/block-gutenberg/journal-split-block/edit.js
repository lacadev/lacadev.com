import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	useBlockEditContext,
} from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	TextareaControl,
	SelectControl,
	RangeControl,
	Disabled,
	Spinner,
} from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';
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
		rightLayout = 'default',
		rightCount = 3,
		moreText,
	} = attributes;

	const blockProps = useBlockProps();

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
					title={ __( 'Tiêu đề', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Tiêu đề', 'laca' ) }
						value={ title }
						placeholder={ __( 'Ghi chép', 'laca' ) }
						onChange={ ( val ) => setAttributes( { title: val } ) }
					/>
					<TextareaControl
						label={ __( 'Mô tả ngắn', 'laca' ) }
						value={ lead }
						placeholder={ __(
							'Một bên là bài học từ công việc làm web, một bên là nhật ký từ những cung đường.',
							'laca'
						) }
						onChange={ ( val ) => setAttributes( { lead: val } ) }
					/>
				</PanelBody>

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
							'Slug chuyên mục (gồm cả mục con), ví dụ: hanh-trinh.',
							'laca'
						) }
						onChange={ ( val ) =>
							setAttributes( { rightTermSlug: val } )
						}
					/>
					<SelectControl
						label={ __( 'Kiểu hiển thị', 'laca' ) }
						value={ rightLayout }
						options={ [
							{
								label: __(
									'Mặc định — 1 ảnh lớn + 2 ảnh nhỏ',
									'laca'
								),
								value: 'default',
							},
							{
								label: __( 'A — Sổ tay cung đường', 'laca' ),
								value: 'notebook',
							},
							{
								label: __( 'B — Dọc đất nước', 'laca' ),
								value: 'regions',
							},
							{
								label: __( 'C — Poster ảnh', 'laca' ),
								value: 'poster',
							},
						] }
						help={ __(
							'Dùng lại bố cục của trang danh mục Hành trình, thu gọn vừa 1 cột.',
							'laca'
						) }
						onChange={ ( val ) =>
							setAttributes( { rightLayout: val } )
						}
					/>
					{ rightLayout !== 'default' && (
						<RangeControl
							label={ __( 'Số bài', 'laca' ) }
							value={ rightCount }
							min={ 1 }
							max={ 6 }
							onChange={ ( val ) =>
								setAttributes( { rightCount: val } )
							}
						/>
					) }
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
