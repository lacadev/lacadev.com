import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	useBlockEditContext,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	RangeControl,
	ToggleControl,
	Disabled,
	Spinner,
} from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';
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

	const blockProps = useBlockProps();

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

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Cài đặt danh sách bài viết', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Tiêu đề mục (tùy chọn)', 'laca' ) }
						value={ title }
						placeholder={ __( 'Tiêu đề mục (tùy chọn)…', 'laca' ) }
						onChange={ ( val ) => setAttributes( { title: val } ) }
					/>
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
