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
	CheckboxControl,
	Button,
	Disabled,
	Spinner,
} from '@wordpress/components';
import { useState } from '@wordpress/element';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { decodeEntities } from '@wordpress/html-entities';
import ServerSideRender from '@wordpress/server-side-render';
import DisplayFontControl from '../utils/display-font-control';
import metadata from './block.json';
import previewImage from './preview.png';

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		eyebrow = '',
		title = '',
		mode = 'auto',
		layout = 'grid',
		count = 3,
		postIds = [],
		manualItems = [],
		surface = 'default',
		quoteFont = '',
	} = attributes;

	const [ openIdx, setOpenIdx ] = useState( 0 );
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
					alt={ __( 'Xem trước Nhận xét khách hàng', 'laca' ) }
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
		if ( postIds.length >= 6 ) {
			return;
		}
		setAttributes( { postIds: [ ...postIds, numeric ] } );
	};

	const updateManualItem = ( idx, key, val ) => {
		const next = manualItems.map( ( item, i ) =>
			i === idx ? { ...item, [ key ]: val } : item
		);
		setAttributes( { manualItems: next } );
	};

	const addManualItem = () => {
		const next = [
			...manualItems,
			{
				quote: '',
				name: '',
				role: '',
				projectLabel: '',
				projectUrl: '',
			},
		];
		setAttributes( { manualItems: next } );
		setOpenIdx( next.length - 1 );
	};

	const removeManualItem = ( idx ) => {
		const next = manualItems.filter( ( _, i ) => i !== idx );
		setAttributes( { manualItems: next } );
		if ( openIdx >= next.length ) {
			setOpenIdx( Math.max( 0, next.length - 1 ) );
		}
	};

	const moveManualItem = ( idx, dir ) => {
		const target = idx + dir;
		if ( target < 0 || target >= manualItems.length ) {
			return;
		}
		const next = [ ...manualItems ];
		[ next[ idx ], next[ target ] ] = [ next[ target ], next[ idx ] ];
		setAttributes( { manualItems: next } );
		setOpenIdx( target );
	};

	const renderAttributes = {
		eyebrow,
		title,
		mode,
		layout,
		count,
		postIds,
		manualItems,
		surface,
		quoteFont,
	};

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Nguồn nhận xét', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Nhãn trên tiêu đề (tùy chọn)', 'laca' ) }
						value={ eyebrow }
						placeholder={ __( 'Phản hồi', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { eyebrow: val } )
						}
					/>

					<TextControl
						label={ __( 'Tiêu đề', 'laca' ) }
						value={ title }
						placeholder={ __( 'Khách hàng nói gì', 'laca' ) }
						onChange={ ( val ) => setAttributes( { title: val } ) }
					/>

					<SelectControl
						label={ __( 'Nguồn dữ liệu', 'laca' ) }
						value={ mode }
						options={ [
							{
								label: __(
									'Tự động lấy từ Dự án tiêu biểu',
									'laca'
								),
								value: 'auto',
							},
							{
								label: __(
									'Chọn tay từ Dự án tiêu biểu',
									'laca'
								),
								value: 'manual_cs',
							},
							{
								label: __(
									'Nhập tay (không gắn dự án)',
									'laca'
								),
								value: 'custom',
							},
						] }
						onChange={ ( val ) => setAttributes( { mode: val } ) }
					/>

					<SelectControl
						label={ __( 'Bố cục hiển thị', 'laca' ) }
						value={ layout }
						options={ [
							{
								label: __( 'Lưới 2–3 cột', 'laca' ),
								value: 'grid',
							},
							{
								label: __( '1 trích dẫn nổi bật lớn', 'laca' ),
								value: 'featured',
							},
						] }
						onChange={ ( val ) => setAttributes( { layout: val } ) }
					/>

					{ mode === 'auto' && (
						<RangeControl
							label={ __( 'Số lượng nhận xét tối đa', 'laca' ) }
							value={ count }
							min={ 1 }
							max={ 6 }
							onChange={ ( val ) =>
								setAttributes( { count: val } )
							}
						/>
					) }

					{ mode === 'manual_cs' && (
						<div className="ed-ts-inspector-list">
							<p className="ed-ts-inspector-label">
								{ __( 'Chọn dự án (tối đa 6)', 'laca' ) }
							</p>
							{ caseStudies.length === 0 ? (
								<p className="ed-ts-inspector-empty">
									{ __(
										'Chưa có dự án tiêu biểu nào được xuất bản.',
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
												postIds.length >= 6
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
				</PanelBody>

				{ mode === 'custom' && (
					<PanelBody
						title={ __( 'Danh sách nhận xét nhập tay', 'laca' ) }
						initialOpen={ true }
					>
						{ manualItems.map( ( item, idx ) => {
							const isOpen = openIdx === idx;
							return (
								<div
									key={ idx }
									className="ed-ts-inspector-card"
								>
									<button
										type="button"
										className="ed-ts-inspector-card__head"
										onClick={ () =>
											setOpenIdx( isOpen ? -1 : idx )
										}
									>
										<span>
											{ item.name ||
												`${ __(
													'Nhận xét',
													'laca'
												) } ${ idx + 1 }` }
										</span>
										<span>{ isOpen ? '−' : '+' }</span>
									</button>

									{ isOpen && (
										<div className="ed-ts-inspector-card__body">
											<TextareaControl
												label={ __(
													'Nội dung trích dẫn',
													'laca'
												) }
												value={ item.quote || '' }
												onChange={ ( val ) =>
													updateManualItem(
														idx,
														'quote',
														val
													)
												}
											/>
											<TextControl
												label={ __(
													'Tên người nhận xét',
													'laca'
												) }
												value={ item.name || '' }
												onChange={ ( val ) =>
													updateManualItem(
														idx,
														'name',
														val
													)
												}
											/>
											<TextControl
												label={ __(
													'Vai trò / đơn vị',
													'laca'
												) }
												value={ item.role || '' }
												onChange={ ( val ) =>
													updateManualItem(
														idx,
														'role',
														val
													)
												}
											/>
											<TextControl
												label={ __(
													'Tên dự án (tuỳ chọn)',
													'laca'
												) }
												value={
													item.projectLabel || ''
												}
												onChange={ ( val ) =>
													updateManualItem(
														idx,
														'projectLabel',
														val
													)
												}
											/>
											<TextControl
												label={ __(
													'Link dự án (tuỳ chọn)',
													'laca'
												) }
												value={ item.projectUrl || '' }
												onChange={ ( val ) =>
													updateManualItem(
														idx,
														'projectUrl',
														val
													)
												}
											/>
											<div className="ed-ts-inspector-card__actions">
												<Button
													variant="secondary"
													size="small"
													disabled={ idx === 0 }
													onClick={ () =>
														moveManualItem(
															idx,
															-1
														)
													}
												>
													↑
												</Button>
												<Button
													variant="secondary"
													size="small"
													disabled={
														idx ===
														manualItems.length - 1
													}
													onClick={ () =>
														moveManualItem( idx, 1 )
													}
												>
													↓
												</Button>
												<Button
													isDestructive
													variant="tertiary"
													size="small"
													onClick={ () =>
														removeManualItem( idx )
													}
												>
													{ __( 'Xoá', 'laca' ) }
												</Button>
											</div>
										</div>
									) }
								</div>
							);
						} ) }

						<Button variant="secondary" onClick={ addManualItem }>
							{ __( '+ Thêm nhận xét', 'laca' ) }
						</Button>
					</PanelBody>
				) }

				<PanelBody
					title={ __( 'Giao diện', 'laca' ) }
					initialOpen={ false }
				>
					<SelectControl
						label={ __( 'Nền khối', 'laca' ) }
						value={ surface }
						options={ [
							{
								label: __( 'Mặc định (giấy trắng)', 'laca' ),
								value: 'default',
							},
							{
								label: __( 'Nền phụ (xám nhẹ)', 'laca' ),
								value: 'alt',
							},
							{
								label: __( 'Nền tối (ink band)', 'laca' ),
								value: 'ink',
							},
						] }
						onChange={ ( val ) =>
							setAttributes( { surface: val } )
						}
					/>
					<DisplayFontControl
						label={ __( 'Font câu trích dẫn', 'laca' ) }
						value={ quoteFont }
						groups={ [ 'hand', 'caps', 'round' ] }
						defaultLabel={ __( 'Font của theme', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { quoteFont: val } )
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
					/>
				</Disabled>
			</div>
		</>
	);
}
