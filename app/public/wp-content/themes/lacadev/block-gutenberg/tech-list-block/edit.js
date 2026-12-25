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
import { PanelBody, TextControl, Button } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import previewImage from './preview.png';

const stripHtml = ( value ) =>
	( value || '' )
		.replace( /<[^>]*>/g, '' )
		.replace( /\s+/g, ' ' )
		.trim();

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const { technologies = [] } = attributes;
	const [ openIndex, setOpenIndex ] = useState( 0 );
	const blockProps = useBlockProps( { className: 'block-tech-list' } );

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
					alt={ __( 'Xem trước Danh sách công nghệ', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const updateTechFields = ( index, patch ) => {
		const newTech = [ ...technologies ];
		newTech[ index ] = { ...newTech[ index ], ...patch };
		setAttributes( { technologies: newTech } );
	};

	const addTech = () => {
		const next = [
			...technologies,
			{ name: 'Khác', iconUrl: '', iconId: 0 },
		];
		setAttributes( { technologies: next } );
		setOpenIndex( next.length - 1 );
	};

	const removeTech = ( index ) => {
		const next = technologies.filter( ( _, i ) => i !== index );
		setAttributes( { technologies: next } );
		if ( openIndex === index ) {
			setOpenIndex( -1 );
		} else if ( openIndex > index ) {
			setOpenIndex( openIndex - 1 );
		}
	};

	const moveTech = ( index, direction ) => {
		const newTech = [ ...technologies ];
		const newIndex = direction === 'up' ? index - 1 : index + 1;
		if ( newIndex >= 0 && newIndex < newTech.length ) {
			[ newTech[ index ], newTech[ newIndex ] ] = [
				newTech[ newIndex ],
				newTech[ index ],
			];
			setAttributes( { technologies: newTech } );
			setOpenIndex( newIndex );
		}
	};

	const removeMedia = ( index ) => {
		updateTechFields( index, { iconId: 0, iconUrl: '' } );
	};

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Cài đặt danh sách công nghệ', 'laca' ) }
				>
					{ technologies.map( ( tech, index ) => {
						const isOpen = openIndex === index;
						const resolvedIcon =
							tech.iconUrl || mediaMap[ tech.iconId ] || '';
						const labelText = stripHtml( tech.name );
						const prefix = sprintf(
							/* translators: %d: item number (1-based) */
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
										className="ed-repeater-card__toggle"
										onClick={ () =>
											setOpenIndex( isOpen ? -1 : index )
										}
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
												label={ __(
													'Di chuyển lên',
													'laca'
												) }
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
												label={ __(
													'Di chuyển xuống',
													'laca'
												) }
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
												'Tên công nghệ',
												'laca'
											) }
											value={ tech.name }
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
													'Biểu tượng/Logo',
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
													value={ tech.iconId }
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
																			width: '40px',
																			height: '40px',
																			objectFit:
																				'contain',
																			background:
																				'#e0e0e0',
																			padding:
																				'5px',
																			borderRadius:
																				'4px',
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
																	variant="primary"
																	onClick={
																		open
																	}
																>
																	{ __(
																		'Chọn Ảnh/SVG',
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
						{ __( '+ Thêm công nghệ', 'laca' ) }
					</Button>
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				<div className="container">
					{ technologies.length > 0 && (
						<div className="tech-list-grid">
							{ technologies.map( ( tech, index ) => {
								const resolvedIcon =
									tech.iconUrl ||
									mediaMap[ tech.iconId ] ||
									'';
								return (
									<div key={ index } className="tech-item">
										<div className="tech-icon-wrapper">
											{ resolvedIcon && (
												<img
													src={ resolvedIcon }
													alt={ tech.name }
													className="tech-icon"
												/>
											) }
										</div>
										<RichText
											tagName="div"
											className="tech-name"
											value={ tech.name }
											onChange={ ( val ) =>
												updateTechFields( index, {
													name: val,
												} )
											}
											placeholder={ __(
												'Tên công nghệ…',
												'laca'
											) }
											allowedFormats={ [] }
										/>
									</div>
								);
							} ) }
						</div>
					) }
				</div>
			</section>
		</>
	);
}
