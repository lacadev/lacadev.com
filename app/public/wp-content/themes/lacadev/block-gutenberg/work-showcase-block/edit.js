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
	ToggleControl,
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
		title,
		mode = 'latest',
		postIds = [],
		count = 3,
		showFilter = true,
		termIds = [],
	} = attributes;

	const blockProps = useBlockProps();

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

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Nguồn dữ liệu (CPT Template)', 'laca' ) }
					initialOpen={ true }
				>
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
										label={ decodeEntities(
											tpl.title?.rendered || '#' + tpl.id
										) }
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
									label={ decodeEntities( term.name ) }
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
