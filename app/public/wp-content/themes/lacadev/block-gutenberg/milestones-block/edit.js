import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import {
	useBlockProps,
	InspectorControls,
	RichText,
	MediaUpload,
	MediaUploadCheck,
	useBlockEditContext,
} from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	TextareaControl,
	SelectControl,
	Button,
} from '@wordpress/components';
import previewImage from './preview.png';

function stripAndTruncate( value, maxLen = 32 ) {
	const plain = String( value || '' )
		.replace( /<[^>]*>/g, '' )
		.trim();
	if ( plain.length <= maxLen ) {
		return plain;
	}
	return `${ plain.slice( 0, maxLen ) }…`;
}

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
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		eyebrow = '',
		title = '',
		lead = '',
		items = [],
		surface = 'default',
		variant = 'default',
	} = attributes;

	const [ collapsedMap, setCollapsedMap ] = useState( {} );

	const blockProps = useBlockProps( {
		className: `ed-section${ getSurfaceClass( surface ) } block-milestones${
			variant === 'project' ? ' block-milestones--project' : ''
		}`,
	} );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Dấu mốc', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const toggleItem = ( index ) => {
		setCollapsedMap( ( prev ) => ( {
			...prev,
			[ index ]: ! prev[ index ],
		} ) );
	};

	const updateItem = ( index, field, val ) => {
		const next = items.map( ( item, idx ) =>
			idx === index ? { ...item, [ field ]: val } : item
		);
		setAttributes( { items: next } );
	};

	const addItem = () => {
		setAttributes( {
			items: [
				...items,
				{
					year: '',
					stage: '',
					title: '',
					text: '',
					imageId: 0,
					imageUrl: '',
				},
			],
		} );
	};

	const removeItem = ( index ) => {
		setAttributes( {
			items: items.filter( ( _, i ) => i !== index ),
		} );
		setCollapsedMap( {} );
	};

	const moveItem = ( index, direction ) => {
		const target = direction === 'up' ? index - 1 : index + 1;
		if ( target < 0 || target >= items.length ) {
			return;
		}
		const next = [ ...items ];
		[ next[ index ], next[ target ] ] = [ next[ target ], next[ index ] ];
		setAttributes( { items: next } );
		setCollapsedMap( {} );
	};

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Danh sách dấu mốc', 'laca' ) }
					initialOpen={ true }
				>
					{ items.map( ( item, index ) => {
						const isOpen = ! collapsedMap[ index ];
						const rawTitle = [ item?.year, item?.title ]
							.filter( Boolean )
							.join( ' · ' );
						const label = stripAndTruncate( rawTitle );
						const prefix = sprintf(
							/* translators: %d: item number in repeater */
							__( 'Mục %d', 'laca' ),
							index + 1
						);
						return (
							<div key={ index } className="ed-repeater-card">
								<div className="ed-repeater-card__head">
									<Button
										variant="tertiary"
										className="ed-repeater-card__toggle"
										onClick={ () => toggleItem( index ) }
										aria-expanded={ isOpen }
									>
										<span>
											{ label
												? `${ prefix } — ${ label }`
												: prefix }
										</span>
										<span>{ isOpen ? '▾' : '▸' }</span>
									</Button>
								</div>
								{ isOpen && (
									<div className="ed-repeater-card__body">
										<div className="ed-repeater-card__actions">
											<Button
												size="small"
												icon="arrow-up-alt2"
												label={ __( 'Lên', 'laca' ) }
												disabled={ index === 0 }
												onClick={ () =>
													moveItem( index, 'up' )
												}
											/>
											<Button
												size="small"
												icon="arrow-down-alt2"
												label={ __( 'Xuống', 'laca' ) }
												disabled={
													index === items.length - 1
												}
												onClick={ () =>
													moveItem( index, 'down' )
												}
											/>
											<Button
												size="small"
												isDestructive
												icon="no-alt"
												label={ __( 'Xóa', 'laca' ) }
												onClick={ () =>
													removeItem( index )
												}
											/>
										</div>
										<TextControl
											label={ __(
												'Nhãn giai đoạn (tuỳ chọn)',
												'laca'
											) }
											value={ item?.stage || '' }
											placeholder={ __(
												'Brief / Wireframe / Thiết kế…',
												'laca'
											) }
											onChange={ ( val ) =>
												updateItem(
													index,
													'stage',
													val
												)
											}
										/>
										<TextControl
											label={ __( 'Năm / Ngày', 'laca' ) }
											value={ item?.year || '' }
											placeholder="2026"
											onChange={ ( val ) =>
												updateItem( index, 'year', val )
											}
										/>
										<TextControl
											label={ __( 'Tiêu đề', 'laca' ) }
											value={ item?.title || '' }
											placeholder={ __(
												'Ra mắt La Cà Dev',
												'laca'
											) }
											onChange={ ( val ) =>
												updateItem(
													index,
													'title',
													val
												)
											}
										/>
										<TextareaControl
											label={ __( 'Mô tả', 'laca' ) }
											value={ item?.text || '' }
											rows={ 3 }
											placeholder={ __(
												'Mô tả ngắn gọn dấu mốc…',
												'laca'
											) }
											onChange={ ( val ) =>
												updateItem( index, 'text', val )
											}
										/>
										<MediaUploadCheck>
											<MediaUpload
												onSelect={ ( media ) => {
													const next = items.map(
														( entry, idx ) =>
															idx === index
																? {
																		...entry,
																		imageId:
																			media.id,
																		imageUrl:
																			media.url,
																  }
																: entry
													);
													setAttributes( {
														items: next,
													} );
												} }
												allowedTypes={ [ 'image' ] }
												value={ item?.imageId || 0 }
												render={ ( { open } ) => (
													<Button
														variant="secondary"
														size="small"
														onClick={ open }
													>
														{ item?.imageUrl
															? __(
																	'Đổi ảnh mốc',
																	'laca'
															  )
															: __(
																	'Thêm ảnh (tuỳ chọn)',
																	'laca'
															  ) }
													</Button>
												) }
											/>
										</MediaUploadCheck>
									</div>
								) }
							</div>
						);
					} ) }
					<Button
						variant="secondary"
						onClick={ addItem }
						style={ { width: '100%', justifyContent: 'center' } }
					>
						{ __( '+ Thêm dấu mốc', 'laca' ) }
					</Button>
				</PanelBody>

				<PanelBody
					title={ __( 'Giao diện', 'laca' ) }
					initialOpen={ false }
				>
					<SelectControl
						label={ __( 'Biến thể hiển thị', 'laca' ) }
						value={ variant }
						options={ [
							{
								label: __( 'Mặc định (Dấu mốc)', 'laca' ),
								value: 'default',
							},
							{
								label: __( 'Nhật ký dự án (Project)', 'laca' ),
								value: 'project',
							},
						] }
						onChange={ ( val ) =>
							setAttributes( { variant: val } )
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

			<section { ...blockProps }>
				<div className="ed-wrap">
					{ items.length === 0 ? (
						<div className="ed-editor-notice">
							{ __(
								'Chưa có dấu mốc nào. Hãy thêm mục trong thanh cài đặt bên phải — khối sẽ tự ẩn ngoài trang khi rỗng.',
								'laca'
							) }
						</div>
					) : (
						<div className="milestones-ed__layout">
							<div className="milestones-ed__head">
								<RichText
									tagName="p"
									className="milestones-ed__eyebrow ed-eyebrow"
									value={ eyebrow }
									onChange={ ( val ) =>
										setAttributes( { eyebrow: val } )
									}
									placeholder={ __(
										'Nhãn nhỏ (tùy chọn)',
										'laca'
									) }
									allowedFormats={ [] }
								/>
								<RichText
									tagName="h2"
									className="ed-h2 milestones-ed__title"
									value={ title }
									onChange={ ( val ) =>
										setAttributes( { title: val } )
									}
									placeholder={ __( 'Vài dấu mốc', 'laca' ) }
									allowedFormats={ [] }
								/>
								<RichText
									tagName="p"
									className="milestones-ed__lead ed-lead"
									value={ lead }
									onChange={ ( val ) =>
										setAttributes( { lead: val } )
									}
									placeholder={ __(
										'Mô tả ngắn (tùy chọn)…',
										'laca'
									) }
									allowedFormats={ [] }
								/>
							</div>

							<ol className="milestones-ed__list">
								{ items.map( ( item, idx ) => (
									<li
										key={ idx }
										className="milestones-ed__row"
									>
										<RichText
											tagName="div"
											className="milestones-ed__year"
											value={ item?.year || '' }
											onChange={ ( val ) =>
												updateItem( idx, 'year', val )
											}
											placeholder="2026"
											allowedFormats={ [] }
										/>
										<div className="milestones-ed__body">
											<RichText
												tagName="h3"
												className="milestones-ed__item-title"
												value={ item?.title || '' }
												onChange={ ( val ) =>
													updateItem(
														idx,
														'title',
														val
													)
												}
												placeholder={ __(
													'Tiêu đề dấu mốc',
													'laca'
												) }
												allowedFormats={ [] }
											/>
											<RichText
												tagName="p"
												className="milestones-ed__item-text"
												value={ item?.text || '' }
												onChange={ ( val ) =>
													updateItem(
														idx,
														'text',
														val
													)
												}
												placeholder={ __(
													'Mô tả dấu mốc…',
													'laca'
												) }
												allowedFormats={ [] }
											/>
										</div>
									</li>
								) ) }
							</ol>
						</div>
					) }
				</div>
			</section>
		</>
	);
}
