import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import {
	useBlockProps,
	RichText,
	InspectorControls,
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
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import previewImage from './preview.png';

function stripAndTruncate( value, maxLen = 32 ) {
	const plain = String( value || '' )
		.replace( /<[^>]*>/g, '' )
		.replace( /\s+/g, ' ' )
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
		surface = 'default',
		technologies = [],
	} = attributes;

	const [ collapsedMap, setCollapsedMap ] = useState( {} );

	const blockProps = useBlockProps( {
		className: `ed-section${ getSurfaceClass( surface ) } block-tech-list`,
	} );

	const mediaMap = useSelect(
		( select ) => {
			const core = select( coreStore );
			const map = {};
			technologies.forEach( ( tech ) => {
				if ( tech?.iconId && ! tech?.iconUrl ) {
					const media = core.getMedia( tech.iconId );
					if ( media ) {
						map[ tech.iconId ] =
							media.media_details?.sizes?.thumbnail?.source_url ||
							media.source_url;
					}
				}
			} );
			return map;
		},
		[ technologies ]
	);

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Danh sách công cụ', 'laca' ) }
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

	const updateTechFields = ( index, patch ) => {
		const next = technologies.map( ( tech, idx ) =>
			idx === index ? { ...tech, ...patch } : tech
		);
		setAttributes( { technologies: next } );
	};

	const addTech = () => {
		setAttributes( {
			technologies: [
				...technologies,
				{ name: '', iconUrl: '', iconId: 0 },
			],
		} );
	};

	const removeTech = ( index ) => {
		setAttributes( {
			technologies: technologies.filter( ( _, i ) => i !== index ),
		} );
		setCollapsedMap( {} );
	};

	const moveTech = ( index, direction ) => {
		const target = direction === 'up' ? index - 1 : index + 1;
		if ( target < 0 || target >= technologies.length ) {
			return;
		}
		const next = [ ...technologies ];
		[ next[ index ], next[ target ] ] = [ next[ target ], next[ index ] ];
		setAttributes( { technologies: next } );
		setCollapsedMap( {} );
	};

	const removeMedia = ( index ) => {
		updateTechFields( index, { iconId: 0, iconUrl: '' } );
	};

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Danh sách công cụ', 'laca' ) }
					initialOpen={ true }
				>
					{ technologies.map( ( tech, index ) => {
						const isOpen = ! collapsedMap[ index ];
						const resolvedIcon =
							tech?.iconUrl || mediaMap[ tech?.iconId ] || '';
						const labelText = stripAndTruncate( tech?.name );
						const prefix = sprintf(
							/* translators: %d: item number in repeater */
							__( 'Mục %d', 'laca' ),
							index + 1
						);
						const heading = labelText
							? `${ prefix } — ${ labelText }`
							: prefix;

						return (
							<div key={ index } className="ed-repeater-card">
								<div className="ed-repeater-card__head">
									<Button
										variant="tertiary"
										className="ed-repeater-card__toggle"
										onClick={ () => toggleItem( index ) }
										aria-expanded={ isOpen }
									>
										<span>{ heading }</span>
										<span aria-hidden="true">
											{ isOpen ? '▾' : '▸' }
										</span>
									</Button>
								</div>

								{ isOpen && (
									<div className="ed-repeater-card__body">
										<div className="ed-repeater-card__actions">
											<Button
												size="small"
												onClick={ () =>
													moveTech( index, 'up' )
												}
												disabled={ index === 0 }
												icon="arrow-up-alt2"
												label={ __( 'Lên', 'laca' ) }
											/>
											<Button
												size="small"
												onClick={ () =>
													moveTech( index, 'down' )
												}
												disabled={
													index ===
													technologies.length - 1
												}
												icon="arrow-down-alt2"
												label={ __( 'Xuống', 'laca' ) }
											/>
											<Button
												isDestructive
												size="small"
												onClick={ () =>
													removeTech( index )
												}
												icon="no-alt"
												label={ __( 'Xóa', 'laca' ) }
											/>
										</div>

										<TextControl
											label={ __(
												'Tên công cụ',
												'laca'
											) }
											value={ tech?.name || '' }
											placeholder="WordPress"
											onChange={ ( val ) =>
												updateTechFields( index, {
													name: val,
												} )
											}
										/>

										<div style={ { marginBottom: '10px' } }>
											<div
												style={ {
													fontSize: '12px',
													marginBottom: '5px',
												} }
											>
												{ __(
													'Biểu tượng/Logo (tùy chọn)',
													'laca'
												) }
											</div>
											<MediaUploadCheck>
												<MediaUpload
													onSelect={ ( media ) => {
														updateTechFields(
															index,
															{
																iconId: media.id,
																iconUrl:
																	media.url,
															}
														);
													} }
													allowedTypes={ [ 'image' ] }
													value={ tech?.iconId || 0 }
													render={ ( { open } ) => (
														<div
															style={ {
																display: 'flex',
																gap: '10px',
																alignItems:
																	'center',
															} }
														>
															{ resolvedIcon ? (
																<>
																	<img
																		src={
																			resolvedIcon
																		}
																		alt=""
																		style={ {
																			width: '32px',
																			height: '32px',
																			objectFit:
																				'contain',
																		} }
																	/>
																	<Button
																		variant="secondary"
																		onClick={
																			open
																		}
																	>
																		{ __(
																			'Đổi',
																			'laca'
																		) }
																	</Button>
																	<Button
																		isDestructive
																		variant="link"
																		onClick={ () =>
																			removeMedia(
																				index
																			)
																		}
																	>
																		{ __(
																			'Xóa',
																			'laca'
																		) }
																	</Button>
																</>
															) : (
																<Button
																	variant="secondary"
																	onClick={
																		open
																	}
																>
																	{ __(
																		'Chọn biểu tượng',
																		'laca'
																	) }
																</Button>
															) }
														</div>
													) }
												/>
											</MediaUploadCheck>
										</div>
									</div>
								) }
							</div>
						);
					} ) }
					<Button
						variant="secondary"
						onClick={ addTech }
						style={ { width: '100%', justifyContent: 'center' } }
					>
						{ __( '+ Thêm công cụ', 'laca' ) }
					</Button>
				</PanelBody>

				<PanelBody
					title={ __( 'Giao diện', 'laca' ) }
					initialOpen={ false }
				>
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
					{ technologies.length === 0 ? (
						<div className="ed-editor-notice">
							{ __(
								'Chưa có công cụ nào. Hãy thêm mục trong thanh cài đặt bên phải — khối sẽ tự ẩn ngoài trang khi rỗng.',
								'laca'
							) }
						</div>
					) : (
						<div className="tech-ed__layout">
							<div className="tech-ed__head">
								<RichText
									tagName="p"
									className="tech-ed__eyebrow ed-eyebrow"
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
									className="ed-h2 tech-ed__title"
									value={ title }
									onChange={ ( val ) =>
										setAttributes( { title: val } )
									}
									placeholder={ __(
										'Mình làm việc với',
										'laca'
									) }
									allowedFormats={ [] }
								/>
								<RichText
									tagName="p"
									className="tech-ed__lead ed-lead"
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

							<ul className="tech-ed__grid">
								{ technologies.map( ( tech, index ) => {
									const resolvedIcon =
										tech?.iconUrl ||
										mediaMap[ tech?.iconId ] ||
										'';
									return (
										<li
											key={ index }
											className="tech-ed__item"
										>
											{ resolvedIcon && (
												<span className="tech-ed__icon">
													<img
														src={ resolvedIcon }
														alt={ tech?.name || '' }
														className="tech-ed__icon-img"
													/>
												</span>
											) }
											<RichText
												tagName="span"
												className="tech-ed__name"
												value={ tech?.name || '' }
												onChange={ ( val ) =>
													updateTechFields( index, {
														name: val,
													} )
												}
												placeholder={ __(
													'Tên công cụ…',
													'laca'
												) }
												allowedFormats={ [] }
											/>
										</li>
									);
								} ) }
							</ul>
						</div>
					) }
				</div>
			</section>
		</>
	);
}
