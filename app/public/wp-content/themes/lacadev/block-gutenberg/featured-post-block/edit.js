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
	ToggleControl,
	Disabled,
	Spinner,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { decodeEntities } from '@wordpress/html-entities';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';
import previewImage from './preview.png';

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		mode = 'latest-in-term',
		postId = 0,
		termSlug = '',
		requireThumbnail = false,
		excludeTerms = '',
		label = '',
		surface = 'default',
	} = attributes;

	const blockProps = useBlockProps();

	const posts = useSelect(
		( select ) => {
			if ( mode !== 'manual' ) {
				return [];
			}
			return (
				select( coreStore ).getEntityRecords( 'postType', 'post', {
					per_page: 25,
					status: 'publish',
				} ) || []
			);
		},
		[ mode ]
	);

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Bài viết nổi bật', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const postOptions = [
		{ label: __( '— Chọn bài viết —', 'laca' ), value: '0' },
		...posts.map( ( p ) => ( {
			label: decodeEntities( p.title?.rendered || '#' + p.id ),
			value: String( p.id ),
		} ) ),
	];

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Nguồn bài viết nổi bật', 'laca' ) }
					initialOpen={ true }
				>
					<SelectControl
						label={ __( 'Chế độ chọn bài', 'laca' ) }
						value={ mode }
						options={ [
							{
								label: __( 'Bài mới nhất toàn site', 'laca' ),
								value: 'latest',
							},
							{
								label: __(
									'Bài mới nhất trong chuyên mục',
									'laca'
								),
								value: 'latest-in-term',
							},
							{
								label: __( 'Chọn bài thủ công', 'laca' ),
								value: 'manual',
							},
						] }
						onChange={ ( val ) => setAttributes( { mode: val } ) }
					/>

					{ mode === 'latest' && (
						<>
							<ToggleControl
								label={ __(
									'Chỉ lấy bài có ảnh đại diện',
									'laca'
								) }
								help={ __(
									'Tránh hiển thị khung rỗng khi bài mới nhất không có ảnh đại diện (ví dụ bài TIL).',
									'laca'
								) }
								checked={ Boolean( requireThumbnail ) }
								onChange={ ( val ) =>
									setAttributes( {
										requireThumbnail: Boolean( val ),
									} )
								}
							/>

							<TextControl
								label={ __(
									'Loại trừ chuyên mục (slug)',
									'laca'
								) }
								value={ excludeTerms }
								placeholder="til"
								help={ __(
									'Các slug chuyên mục cần bỏ qua, cách nhau bằng dấu phẩy (vd: til).',
									'laca'
								) }
								onChange={ ( val ) =>
									setAttributes( { excludeTerms: val } )
								}
							/>
						</>
					) }

					{ mode === 'latest-in-term' && (
						<TextControl
							label={ __( 'Slug chuyên mục', 'laca' ) }
							value={ termSlug }
							placeholder="ghi-chep-nghe"
							help={ __(
								'Slug chuyên mục, ví dụ ghi-chep-nghe hoặc hanh-trinh. Để trống sẽ lấy bài mới nhất toàn site.',
								'laca'
							) }
							onChange={ ( val ) =>
								setAttributes( { termSlug: val } )
							}
						/>
					) }

					{ mode === 'manual' && (
						<SelectControl
							label={ __( 'Chọn bài viết', 'laca' ) }
							value={ String( postId ) }
							options={ postOptions }
							onChange={ ( val ) =>
								setAttributes( { postId: Number( val ) || 0 } )
							}
						/>
					) }

					<TextControl
						label={ __( 'Nhãn nổi bật (tùy chọn)', 'laca' ) }
						value={ label }
						placeholder={ __( 'Bài nổi bật', 'laca' ) }
						help={ __( 'Để trống sẽ ẩn nhãn.', 'laca' ) }
						onChange={ ( val ) => setAttributes( { label: val } ) }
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
