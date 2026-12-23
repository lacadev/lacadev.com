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
	Notice,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import previewImage from './preview.png';

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		mode = 'latest-in-term',
		postId = 0,
		termSlug = '',
		label = '',
	} = attributes;

	const blockProps = useBlockProps( {
		className: 'ed-section block-featured-post',
	} );

	const posts = useSelect( ( select ) => {
		return (
			select( coreStore ).getEntityRecords( 'postType', 'post', {
				per_page: 25,
				status: 'publish',
			} ) || []
		);
	}, [] );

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

	const selectedPost =
		mode === 'manual' && postId > 0
			? posts.find( ( p ) => p.id === postId ) || null
			: posts[ 0 ] || null;

	const postOptions = [
		{ label: __( '— Chọn bài viết —', 'laca' ), value: '0' },
		...posts.map( ( p ) => ( {
			label: p.title?.rendered || '#' + p.id,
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
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				<div className="ed-wrap">
					{ ! selectedPost ? (
						<Notice status="info" isDismissible={ false }>
							{ __(
								'Chưa có bài viết phù hợp để hiển thị nổi bật.',
								'laca'
							) }
						</Notice>
					) : (
						<article className="featured-post__card">
							<div className="featured-post__link">
								<div className="ed-media ed-media--empty ed-media--16x10 featured-post__media">
									<span>{ __( 'Ảnh 16:10', 'laca' ) }</span>
								</div>
								<div className="featured-post__body">
									{ label && (
										<span className="featured-post__label">
											{ label }
										</span>
									) }
									<div className="ed-meta">
										{ termSlug || __( 'Ghi chép', 'laca' ) }
									</div>
									<h2 className="featured-post__title">
										{ selectedPost.title?.rendered ||
											__(
												'Tiêu đề bài nổi bật',
												'laca'
											) }
									</h2>
									<p className="featured-post__excerpt">
										{ __(
											'Sapo ngắn của bài viết sẽ tự động lấy từ phần tóm tắt ngoài frontend.',
											'laca'
										) }
									</p>
								</div>
							</div>
						</article>
					) }
				</div>
			</section>
		</>
	);
}
