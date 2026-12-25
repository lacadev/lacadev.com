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
	SelectControl,
	Button,
} from '@wordpress/components';
import previewImage from './preview.png';

function stripAndTruncate( value, maxLen = 28 ) {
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

function getColCount( count ) {
	if ( count <= 4 ) {
		return Math.max( 1, count );
	}
	if ( count === 5 ) {
		return 5;
	}
	if ( count === 6 ) {
		return 3;
	}
	return 4;
}

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const { eyebrow = '', items = [], surface = 'default' } = attributes;

	const [ collapsedMap, setCollapsedMap ] = useState( {} );

	const blockProps = useBlockProps( {
		className: `ed-section${ getSurfaceClass( surface ) } block-logo-strip`,
	} );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Khách hàng', 'laca' ) }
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

	const updateItem = ( index, patch ) => {
		const next = items.map( ( item, idx ) =>
			idx === index ? { ...item, ...patch } : item
		);
		setAttributes( { items: next } );
	};

	const addItem = () => {
		if ( items.length >= 8 ) {
			return;
		}
		setAttributes( {
			items: [
				...items,
				{ name: '', imageId: 0, imageUrl: '', url: '' },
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

	const visibleItems = items.slice( 0, 8 );
	const cols = getColCount( visibleItems.length );

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Danh sách khách hàng', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Nhãn tiêu đề', 'laca' ) }
						value={ eyebrow }
						placeholder={ __( 'Đã làm cùng', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { eyebrow: val } )
						}
					/>

					{ items.map( ( item, index ) => {
						const isOpen = ! collapsedMap[ index ];
						const label = stripAndTruncate( item?.name );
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
												'Tên thương hiệu / khách hàng',
												'laca'
											) }
											value={ item?.name || '' }
											onChange={ ( val ) =>
												updateItem( index, {
													name: val,
												} )
											}
										/>

										<TextControl
											label={ __(
												'Liên kết (tùy chọn)',
												'laca'
											) }
											value={ item?.url || '' }
											placeholder="https://"
											onChange={ ( val ) =>
												updateItem( index, {
													url: val,
												} )
											}
										/>

										<MediaUploadCheck>
											<MediaUpload
												onSelect={ ( media ) =>
													updateItem( index, {
														imageId: media?.id || 0,
														imageUrl:
															media?.sizes?.medium
																?.url ||
															media?.url ||
															'',
													} )
												}
												allowedTypes={ [ 'image' ] }
												value={ item?.imageId || 0 }
												render={ ( { open } ) => (
													<div className="ed-repeater-card__actions">
														<Button
															size="small"
															variant="secondary"
															onClick={ open }
														>
															{ item?.imageUrl
																? __(
																		'Đổi logo',
																		'laca'
																  )
																: __(
																		'Chọn ảnh logo',
																		'laca'
																  ) }
														</Button>
														{ ( item?.imageId > 0 ||
															item?.imageUrl ) && (
															<Button
																size="small"
																variant="tertiary"
																isDestructive
																onClick={ () =>
																	updateItem(
																		index,
																		{
																			imageId: 0,
																			imageUrl:
																				'',
																		}
																	)
																}
															>
																{ __(
																	'Gỡ ảnh',
																	'laca'
																) }
															</Button>
														) }
													</div>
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
						disabled={ items.length >= 8 }
						onClick={ addItem }
					>
						{ __( '+ Thêm khách hàng', 'laca' ) }
					</Button>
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

			<section { ...blockProps }>
				<div className="ed-wrap">
					<RichText
						tagName="p"
						className="logo-strip__eyebrow ed-eyebrow"
						value={ eyebrow }
						onChange={ ( val ) =>
							setAttributes( { eyebrow: val } )
						}
						placeholder={ __( 'Đã làm cùng', 'laca' ) }
						allowedFormats={ [] }
					/>

					{ visibleItems.length === 0 ? (
						<div className="ed-editor-notice">
							{ __(
								'Chưa có khách hàng nào. Hãy thêm mục trong thanh cài đặt bên phải — khối sẽ tự ẩn ngoài trang khi rỗng.',
								'laca'
							) }
						</div>
					) : (
						<ul
							className={ `logo-strip__grid logo-strip__grid--cols-${ cols }` }
						>
							{ visibleItems.map( ( item, index ) => (
								<li key={ index } className="logo-strip__item">
									<span className="logo-strip__cell">
										{ item?.imageUrl ? (
											<img
												src={ item.imageUrl }
												alt={ item?.name || '' }
												className="logo-strip__img"
											/>
										) : (
											<span className="logo-strip__name ed-meta">
												{ item?.name ||
													__( 'Tên khách', 'laca' ) }
											</span>
										) }
									</span>
								</li>
							) ) }
						</ul>
					) }
				</div>
			</section>
		</>
	);
}
