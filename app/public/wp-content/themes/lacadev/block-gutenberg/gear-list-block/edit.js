import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import {
	useBlockProps,
	InspectorControls,
	RichText,
	MediaUpload,
	MediaUploadCheck,
} from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	TextareaControl,
	ToggleControl,
	SelectControl,
	Button,
} from '@wordpress/components';
import DisplayFontControl, {
	getDisplayFontStyle,
} from '../utils/display-font-control';

function getSurfaceClass( surface ) {
	if ( surface === 'alt' ) {
		return ' ed-section--alt';
	}
	if ( surface === 'ink' ) {
		return ' ed-section--ink';
	}
	return '';
}

export default function Edit( { attributes, setAttributes } ) {
	const {
		eyebrow = '',
		title = '',
		titleFont = '',
		lead = '',
		variant = 'grid',
		groups = [],
		surface = 'default',
	} = attributes;

	const [ openGroups, setOpenGroups ] = useState( {} );
	const blockProps = useBlockProps( {
		className: `ed-section${ getSurfaceClass(
			surface
		) } block-gear-list block-gear-list--${ variant }`,
	} );
	const titleStyle = getDisplayFontStyle( titleFont );

	const addGroup = () => {
		setAttributes( {
			groups: [ ...groups, { title: '', items: [] } ],
		} );
	};

	const updateGroupTitle = ( gIdx, val ) => {
		setAttributes( {
			groups: groups.map( ( g, i ) =>
				i === gIdx ? { ...g, title: val } : g
			),
		} );
	};

	const removeGroup = ( gIdx ) => {
		setAttributes( {
			groups: groups.filter( ( _, i ) => i !== gIdx ),
		} );
	};

	const addItem = ( gIdx ) => {
		setAttributes( {
			groups: groups.map( ( g, i ) =>
				i === gIdx
					? {
							...g,
							items: [
								...( g.items || [] ),
								{
									name: '',
									reason: '',
									url: '',
									affiliate: false,
									imageId: 0,
									imageUrl: '',
								},
							],
					  }
					: g
			),
		} );
	};

	const updateItem = ( gIdx, iIdx, field, val ) => {
		setAttributes( {
			groups: groups.map( ( g, i ) => {
				if ( i !== gIdx ) {
					return g;
				}
				return {
					...g,
					items: ( g.items || [] ).map( ( it, j ) =>
						j === iIdx ? { ...it, [ field ]: val } : it
					),
				};
			} ),
		} );
	};

	const removeItem = ( gIdx, iIdx ) => {
		setAttributes( {
			groups: groups.map( ( g, i ) =>
				i === gIdx
					? {
							...g,
							items: ( g.items || [] ).filter(
								( _, j ) => j !== iIdx
							),
					  }
					: g
			),
		} );
	};

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Bố cục & Giao diện', 'laca' ) }
					initialOpen={ true }
				>
					<SelectControl
						label={ __( 'Biến thể hiển thị', 'laca' ) }
						value={ variant }
						options={ [
							{
								label: __(
									'Lưới có ảnh (Đồ đi phượt)',
									'laca'
								),
								value: 'grid',
							},
							{
								label: __( 'Danh sách gọn (/uses)', 'laca' ),
								value: 'list',
							},
						] }
						onChange={ ( v ) => setAttributes( { variant: v } ) }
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
						onChange={ ( v ) => setAttributes( { surface: v } ) }
					/>
					<DisplayFontControl
						label={ __( 'Font tiêu đề', 'laca' ) }
						value={ titleFont }
						defaultLabel={ __( 'Mặc định', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { titleFont: val } )
						}
					/>
				</PanelBody>

				<PanelBody
					title={ __( 'Các nhóm đồ dùng', 'laca' ) }
					initialOpen={ true }
				>
					{ groups.map( ( g, gIdx ) => {
						const isOpen = ! openGroups[ gIdx ];
						return (
							<div key={ gIdx } className="ed-repeater-card">
								<div className="ed-repeater-card__head">
									<Button
										variant="tertiary"
										className="ed-repeater-card__toggle"
										onClick={ () =>
											setOpenGroups( ( p ) => ( {
												...p,
												[ gIdx ]: ! p[ gIdx ],
											} ) )
										}
									>
										<span>
											{ g.title ||
												sprintf(
													/* translators: %d: group index */
													__( 'Nhóm %d', 'laca' ),
													gIdx + 1
												) }
										</span>
										<span>{ isOpen ? '▾' : '▸' }</span>
									</Button>
								</div>
								{ isOpen && (
									<div className="ed-repeater-card__body">
										<TextControl
											label={ __( 'Tên nhóm', 'laca' ) }
											value={ g.title || '' }
											onChange={ ( v ) =>
												updateGroupTitle( gIdx, v )
											}
										/>
										{ ( g.items || [] ).map(
											( it, iIdx ) => (
												<div
													key={ iIdx }
													style={ {
														paddingTop: '8px',
														marginTop: '8px',
													} }
												>
													<TextControl
														label={ __(
															'Tên món / công cụ',
															'laca'
														) }
														value={ it.name || '' }
														onChange={ ( v ) =>
															updateItem(
																gIdx,
																iIdx,
																'name',
																v
															)
														}
													/>
													<TextareaControl
														label={ __(
															'Lý do chọn',
															'laca'
														) }
														value={
															it.reason || ''
														}
														rows={ 2 }
														onChange={ ( v ) =>
															updateItem(
																gIdx,
																iIdx,
																'reason',
																v
															)
														}
													/>
													<TextControl
														label={ __(
															'Link (tuỳ chọn)',
															'laca'
														) }
														value={ it.url || '' }
														onChange={ ( v ) =>
															updateItem(
																gIdx,
																iIdx,
																'url',
																v
															)
														}
													/>
													<ToggleControl
														label={ __(
															'Link tiếp thị',
															'laca'
														) }
														checked={
															!! it.affiliate
														}
														onChange={ ( v ) =>
															updateItem(
																gIdx,
																iIdx,
																'affiliate',
																v
															)
														}
													/>
													{ variant === 'grid' && (
														<MediaUploadCheck>
															<MediaUpload
																onSelect={ (
																	media
																) => {
																	updateItem(
																		gIdx,
																		iIdx,
																		'imageId',
																		media.id
																	);
																	updateItem(
																		gIdx,
																		iIdx,
																		'imageUrl',
																		media.url
																	);
																} }
																allowedTypes={ [
																	'image',
																] }
																value={
																	it.imageId ||
																	0
																}
																render={ ( {
																	open,
																} ) => (
																	<Button
																		variant="secondary"
																		size="small"
																		onClick={
																			open
																		}
																	>
																		{ it.imageUrl
																			? __(
																					'Đổi ảnh',
																					'laca'
																			  )
																			: __(
																					'Chọn ảnh',
																					'laca'
																			  ) }
																	</Button>
																) }
															/>
														</MediaUploadCheck>
													) }
													<Button
														size="small"
														isDestructive
														onClick={ () =>
															removeItem(
																gIdx,
																iIdx
															)
														}
													>
														{ __(
															'Xoá món',
															'laca'
														) }
													</Button>
												</div>
											)
										) }
										<Button
											variant="secondary"
											size="small"
											onClick={ () => addItem( gIdx ) }
										>
											{ __( '+ Thêm mục', 'laca' ) }
										</Button>
										<Button
											size="small"
											isDestructive
											onClick={ () =>
												removeGroup( gIdx )
											}
										>
											{ __( 'Xoá nhóm', 'laca' ) }
										</Button>
									</div>
								) }
							</div>
						);
					} ) }
					<Button
						variant="secondary"
						onClick={ addGroup }
						style={ { width: '100%', justifyContent: 'center' } }
					>
						{ __( '+ Thêm nhóm', 'laca' ) }
					</Button>
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				<div className="ed-wrap">
					<div className="gear-list__head">
						<RichText
							tagName="p"
							className="ed-eyebrow"
							value={ eyebrow }
							onChange={ ( v ) =>
								setAttributes( { eyebrow: v } )
							}
							placeholder={ __( 'Đồ dùng & công cụ', 'laca' ) }
							allowedFormats={ [] }
						/>
						<RichText
							tagName="h2"
							className="ed-h2"
							style={ titleStyle }
							value={ title }
							onChange={ ( v ) => setAttributes( { title: v } ) }
							placeholder={ __( 'Thứ mình đang dùng', 'laca' ) }
							allowedFormats={ [] }
						/>
						<RichText
							tagName="p"
							className="ed-lead"
							value={ lead }
							onChange={ ( v ) => setAttributes( { lead: v } ) }
							placeholder={ __( 'Mô tả ngắn…', 'laca' ) }
							allowedFormats={ [] }
						/>
					</div>

					{ groups.length === 0 ? (
						<div className="ed-editor-notice">
							{ __(
								'Thêm các nhóm và đồ dùng trong thanh cài đặt bên phải.',
								'laca'
							) }
						</div>
					) : (
						groups.map( ( g, gIdx ) => (
							<div key={ gIdx } className="gear-list__group">
								<h3 className="ed-h3 gear-list__group-title">
									{ g.title }
								</h3>
								<p className="ed-caption">
									{ sprintf(
										/* translators: %d: item count */
										__( '%d mục', 'laca' ),
										( g.items || [] ).length
									) }
								</p>
							</div>
						) )
					) }
				</div>
			</section>
		</>
	);
}
