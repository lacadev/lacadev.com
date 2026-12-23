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
	RangeControl,
	ToggleControl,
	CheckboxControl,
	Notice,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import previewImage from './preview.png';

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		title,
		mode = 'latest',
		postIds = [],
		count = 3,
		showFilter = true,
		termIds = [],
	} = attributes;

	const blockProps = useBlockProps( {
		className: 'ed-section block-work-showcase',
	} );

	const { templates, terms } = useSelect( ( select ) => {
		const core = select( coreStore );
		return {
			templates:
				core.getEntityRecords( 'postType', 'template', {
					per_page: 30,
					status: 'publish',
				} ) || [],
			terms:
				core.getEntityRecords( 'taxonomy', 'template_cat', {
					per_page: 50,
					hide_empty: false,
				} ) || [],
		};
	}, [] );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Dự án tiêu biểu', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const toggleId = ( list, id, attrKey ) => {
		const numeric = Number( id );
		const next = list.includes( numeric )
			? list.filter( ( item ) => item !== numeric )
			: [ ...list, numeric ];
		setAttributes( { [ attrKey ]: next } );
	};

	const visibleTemplates =
		mode === 'manual' && postIds.length > 0
			? postIds
					.map( ( id ) => templates.find( ( t ) => t.id === id ) )
					.filter( Boolean )
			: templates.slice( 0, count );

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Nguồn dữ liệu (CPT Template)', 'laca' ) }
					initialOpen={ true }
				>
					<SelectControl
						label={ __( 'Chế độ chọn dự án', 'laca' ) }
						value={ mode }
						options={ [
							{
								label: __( 'Mới nhất (tự động)', 'laca' ),
								value: 'latest',
							},
							{
								label: __( 'Chọn thủ công', 'laca' ),
								value: 'manual',
							},
						] }
						help={ __(
							'Frontend chỉ hiển thị bài Giao diện mẫu có "Đã làm thực tế = Có".',
							'laca'
						) }
						onChange={ ( val ) => setAttributes( { mode: val } ) }
					/>

					{ mode === 'latest' && (
						<RangeControl
							label={ __( 'Số lượng hiển thị', 'laca' ) }
							value={ count }
							min={ 1 }
							max={ 9 }
							onChange={ ( val ) =>
								setAttributes( { count: val } )
							}
						/>
					) }

					{ mode === 'manual' && (
						<div className="work-sc-inspector-list">
							<p className="work-sc-inspector-label">
								{ __( 'Chọn dự án mẫu', 'laca' ) }
							</p>
							{ templates.length === 0 ? (
								<p className="work-sc-inspector-empty">
									{ __(
										'Chưa có bài Giao diện mẫu nào được xuất bản.',
										'laca'
									) }
								</p>
							) : (
								templates.map( ( tpl ) => (
									<CheckboxControl
										key={ tpl.id }
										label={
											tpl.title?.rendered || '#' + tpl.id
										}
										checked={ postIds.includes( tpl.id ) }
										onChange={ () =>
											toggleId(
												postIds,
												tpl.id,
												'postIds'
											)
										}
									/>
								) )
							) }
						</div>
					) }

					<ToggleControl
						label={ __( 'Hiển thị chip lọc danh mục', 'laca' ) }
						checked={ showFilter }
						help={ __(
							'Tự động ẩn nếu có ít hơn 2 danh mục template_cat.',
							'laca'
						) }
						onChange={ ( val ) =>
							setAttributes( { showFilter: val } )
						}
					/>

					{ terms.length > 0 && (
						<div className="work-sc-inspector-list">
							<p className="work-sc-inspector-label">
								{ __(
									'Lọc theo danh mục (để trống = tất cả)',
									'laca'
								) }
							</p>
							{ terms.map( ( term ) => (
								<CheckboxControl
									key={ term.id }
									label={ term.name }
									checked={ termIds.includes( term.id ) }
									onChange={ () =>
										toggleId( termIds, term.id, 'termIds' )
									}
								/>
							) ) }
						</div>
					) }
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				<div className="ed-wrap">
					<div className="work-sc__head">
						<RichText
							tagName="h2"
							className="ed-h2"
							value={ title }
							onChange={ ( val ) =>
								setAttributes( { title: val } )
							}
							placeholder={ __( 'Dự án tiêu biểu', 'laca' ) }
							allowedFormats={ [] }
						/>

						{ showFilter && terms.length >= 2 && (
							<div className="work-sc__filters">
								{ terms.slice( 0, 5 ).map( ( term ) => (
									<span key={ term.id } className="ed-chip">
										{ term.name }
									</span>
								) ) }
							</div>
						) }
					</div>

					{ visibleTemplates.length === 0 ? (
						<Notice status="warning" isDismissible={ false }>
							{ __(
								'Chưa có mẫu nào đánh dấu "đã làm thực tế". Khối này sẽ tự ẩn ngoài trang.',
								'laca'
							) }
						</Notice>
					) : (
						<div className="work-sc__grid">
							{ visibleTemplates.map( ( tpl, idx ) => (
								<article
									key={ tpl.id }
									className={
										idx === 0
											? 'work-sc__card work-sc__card--feature'
											: 'work-sc__card'
									}
								>
									<div
										className={
											idx === 0
												? 'ed-media ed-media--empty ed-media--4x5'
												: 'ed-media ed-media--empty ed-media--16x10'
										}
									>
										<span>
											{ __( 'Ảnh dự án mẫu', 'laca' ) }
										</span>
									</div>
									<div className="work-sc__body">
										<div className="ed-meta">
											{ __( 'Giao diện mẫu', 'laca' ) }
										</div>
										<h3 className="work-sc__title">
											{ tpl.title?.rendered ||
												'#' + tpl.id }
										</h3>
									</div>
								</article>
							) ) }
						</div>
					) }
				</div>
			</section>
		</>
	);
}
