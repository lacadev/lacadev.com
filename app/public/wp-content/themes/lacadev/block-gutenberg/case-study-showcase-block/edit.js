import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	useBlockEditContext,
} from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	SelectControl,
	RangeControl,
	CheckboxControl,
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
		eyebrow = '',
		title = '',
		mode = 'latest',
		postIds = [],
		count = 3,
		ctaLabel = '',
		archiveLinkText = '',
		surface = 'default',
	} = attributes;

	const blockProps = useBlockProps();

	const caseStudies = useSelect( ( select ) => {
		const core = select( coreStore );
		return (
			core.getEntityRecords( 'postType', 'case_study', {
				per_page: 20,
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
					alt={ __(
						'Xem trước Dự án tiêu biểu (case study)',
						'laca'
					) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const togglePostId = ( id ) => {
		const numeric = Number( id );
		if ( postIds.includes( numeric ) ) {
			setAttributes( {
				postIds: postIds.filter( ( item ) => item !== numeric ),
			} );
			return;
		}
		if ( postIds.length >= 3 ) {
			return;
		}
		setAttributes( { postIds: [ ...postIds, numeric ] } );
	};

	const renderAttributes = {
		eyebrow,
		title,
		mode,
		postIds,
		count,
		ctaLabel,
		archiveLinkText,
		surface,
	};

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Nguồn dữ liệu (Case Study)', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Nhãn trên tiêu đề (tùy chọn)', 'laca' ) }
						value={ eyebrow }
						placeholder={ __( 'Case study', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { eyebrow: val } )
						}
					/>

					<TextControl
						label={ __( 'Tiêu đề', 'laca' ) }
						value={ title }
						placeholder={ __( 'Dự án tiêu biểu', 'laca' ) }
						onChange={ ( val ) => setAttributes( { title: val } ) }
					/>

					<SelectControl
						label={ __( 'Chế độ chọn dự án', 'laca' ) }
						value={ mode }
						options={ [
							{
								label: __( 'Mới nhất (tự động)', 'laca' ),
								value: 'latest',
							},
							{
								label: __( 'Chọn thủ công (tối đa 3)', 'laca' ),
								value: 'manual',
							},
						] }
						onChange={ ( val ) => setAttributes( { mode: val } ) }
					/>

					{ mode === 'latest' && (
						<RangeControl
							label={ __( 'Số lượng hiển thị', 'laca' ) }
							value={ count }
							min={ 1 }
							max={ 3 }
							onChange={ ( val ) =>
								setAttributes( { count: val } )
							}
						/>
					) }

					{ mode === 'manual' && (
						<div className="cs-sc-inspector-list">
							<p className="cs-sc-inspector-label">
								{ __( 'Chọn case study (tối đa 3)', 'laca' ) }
							</p>
							{ caseStudies.length === 0 ? (
								<p className="cs-sc-inspector-empty">
									{ __(
										'Chưa có case study nào được xuất bản.',
										'laca'
									) }
								</p>
							) : (
								caseStudies.map( ( cs ) => {
									const isChecked = postIds.includes( cs.id );
									return (
										<CheckboxControl
											key={ cs.id }
											label={ decodeEntities(
												cs.title?.rendered ||
													`#${ cs.id }`
											) }
											checked={ isChecked }
											disabled={
												! isChecked &&
												postIds.length >= 3
											}
											onChange={ () =>
												togglePostId( cs.id )
											}
										/>
									);
								} )
							) }
						</div>
					) }

					<TextControl
						label={ __( 'Nhãn nút xem chi tiết', 'laca' ) }
						value={ ctaLabel }
						placeholder={ __( 'Xem case study', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { ctaLabel: val } )
						}
					/>

					<TextControl
						label={ __( 'Liên kết xem tất cả (tùy chọn)', 'laca' ) }
						value={ archiveLinkText }
						placeholder={ __( 'Xem tất cả case study', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { archiveLinkText: val } )
						}
					/>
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

			<div { ...blockProps }>
				<Disabled>
					<ServerSideRender
						block={ metadata.name }
						attributes={ renderAttributes }
						LoadingResponsePlaceholder={ () => (
							<div className="ed-editor-loading">
								<Spinner />
								<span>{ __( 'Đang tải…', 'laca' ) }</span>
							</div>
						) }
						EmptyResponsePlaceholder={ () => (
							<div className="ed-editor-notice">
								{ __(
									'Chưa có dự án (case study) nào được xuất bản. Khối này sẽ tự ẩn ngoài trang.',
									'laca'
								) }
							</div>
						) }
					/>
				</Disabled>
			</div>
		</>
	);
}
