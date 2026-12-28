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
	ToggleControl,
	SelectControl,
	Button,
} from '@wordpress/components';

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
		options = [],
		rows = [],
		picksTitle = '',
		picks = [],
		surface = 'default',
	} = attributes;

	const [ openOpt, setOpenOpt ] = useState( {} );
	const [ openRow, setOpenRow ] = useState( {} );
	const [ openPick, setOpenPick ] = useState( {} );

	const blockProps = useBlockProps( {
		className: `ed-section${ getSurfaceClass(
			surface
		) } block-compare-table`,
	} );

	const updateOption = ( idx, field, val ) => {
		setAttributes( {
			options: options.map( ( o, i ) =>
				i === idx ? { ...o, [ field ]: val } : o
			),
		} );
	};

	const addOption = () => {
		if ( options.length >= 3 ) {
			return;
		}
		setAttributes( {
			options: [
				...options,
				{ name: '', imageId: 0, imageUrl: '', recommended: false },
			],
		} );
	};

	const removeOption = ( idx ) => {
		setAttributes( {
			options: options.filter( ( _, i ) => i !== idx ),
		} );
	};

	const updateRow = ( idx, field, val ) => {
		setAttributes( {
			rows: rows.map( ( r, i ) =>
				i === idx ? { ...r, [ field ]: val } : r
			),
		} );
	};

	const updateRowCell = ( rowIdx, colIdx, val ) => {
		setAttributes( {
			rows: rows.map( ( r, i ) => {
				if ( i !== rowIdx ) {
					return r;
				}
				const vals = Array.isArray( r.values ) ? [ ...r.values ] : [];
				vals[ colIdx ] = val;
				return { ...r, values: vals };
			} ),
		} );
	};

	const addRow = () => {
		setAttributes( {
			rows: [ ...rows, { label: '', values: options.map( () => '' ) } ],
		} );
	};

	const removeRow = ( idx ) => {
		setAttributes( {
			rows: rows.filter( ( _, i ) => i !== idx ),
		} );
	};

	const updatePick = ( idx, field, val ) => {
		setAttributes( {
			picks: picks.map( ( p, i ) =>
				i === idx ? { ...p, [ field ]: val } : p
			),
		} );
	};

	const addPick = () => {
		setAttributes( {
			picks: [ ...picks, { scenario: '', choice: '' } ],
		} );
	};

	const removePick = ( idx ) => {
		setAttributes( {
			picks: picks.filter( ( _, i ) => i !== idx ),
		} );
	};

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Các lựa chọn (2–3 cột)', 'laca' ) }
					initialOpen={ true }
				>
					{ options.map( ( opt, idx ) => {
						const isOpen = ! openOpt[ idx ];
						const prefix = sprintf(
							/* translators: %d: option number */
							__( 'Lựa chọn %d', 'laca' ),
							idx + 1
						);
						return (
							<div key={ idx } className="ed-repeater-card">
								<div className="ed-repeater-card__head">
									<Button
										variant="tertiary"
										className="ed-repeater-card__toggle"
										onClick={ () =>
											setOpenOpt( ( p ) => ( {
												...p,
												[ idx ]: ! p[ idx ],
											} ) )
										}
									>
										<span>
											{ opt.name
												? `${ prefix } — ${ opt.name }`
												: prefix }
										</span>
										<span>{ isOpen ? '▾' : '▸' }</span>
									</Button>
								</div>
								{ isOpen && (
									<div className="ed-repeater-card__body">
										<TextControl
											label={ __(
												'Tên lựa chọn',
												'laca'
											) }
											value={ opt.name || '' }
											onChange={ ( v ) =>
												updateOption( idx, 'name', v )
											}
										/>
										<ToggleControl
											label={ __(
												'Khuyên dùng',
												'laca'
											) }
											checked={ !! opt.recommended }
											onChange={ ( v ) =>
												updateOption(
													idx,
													'recommended',
													v
												)
											}
										/>
										<MediaUploadCheck>
											<MediaUpload
												onSelect={ ( media ) => {
													const next = options.map(
														( o, i ) =>
															i === idx
																? {
																		...o,
																		imageId:
																			media.id,
																		imageUrl:
																			media.url,
																  }
																: o
													);
													setAttributes( {
														options: next,
													} );
												} }
												allowedTypes={ [ 'image' ] }
												value={ opt.imageId || 0 }
												render={ ( { open } ) => (
													<Button
														variant="secondary"
														size="small"
														onClick={ open }
													>
														{ opt.imageUrl
															? __(
																	'Đổi ảnh',
																	'laca'
															  )
															: __(
																	'Ảnh (tuỳ chọn)',
																	'laca'
															  ) }
													</Button>
												) }
											/>
										</MediaUploadCheck>
										<Button
											size="small"
											isDestructive
											onClick={ () =>
												removeOption( idx )
											}
										>
											{ __( 'Xoá lựa chọn', 'laca' ) }
										</Button>
									</div>
								) }
							</div>
						);
					} ) }
					{ options.length < 3 && (
						<Button
							variant="secondary"
							onClick={ addOption }
							style={ {
								width: '100%',
								justifyContent: 'center',
							} }
						>
							{ __( '+ Thêm lựa chọn', 'laca' ) }
						</Button>
					) }
				</PanelBody>

				<PanelBody
					title={ __( 'Hàng tiêu chí', 'laca' ) }
					initialOpen={ false }
				>
					{ rows.map( ( r, rIdx ) => {
						const isOpen = ! openRow[ rIdx ];
						return (
							<div key={ rIdx } className="ed-repeater-card">
								<div className="ed-repeater-card__head">
									<Button
										variant="tertiary"
										className="ed-repeater-card__toggle"
										onClick={ () =>
											setOpenRow( ( p ) => ( {
												...p,
												[ rIdx ]: ! p[ rIdx ],
											} ) )
										}
									>
										<span>
											{ r.label ||
												sprintf(
													/* translators: %d: criteria row index */
													__( 'Tiêu chí %d', 'laca' ),
													rIdx + 1
												) }
										</span>
										<span>{ isOpen ? '▾' : '▸' }</span>
									</Button>
								</div>
								{ isOpen && (
									<div className="ed-repeater-card__body">
										<TextControl
											label={ __(
												'Tên tiêu chí',
												'laca'
											) }
											value={ r.label || '' }
											onChange={ ( v ) =>
												updateRow( rIdx, 'label', v )
											}
										/>
										{ options.map( ( opt, cIdx ) => (
											<TextControl
												key={ cIdx }
												label={
													opt.name || `#${ cIdx + 1 }`
												}
												help={ __(
													'Nhập số 0–10 để tự cộng điểm, hoặc ✓ / ✗ / chữ.',
													'laca'
												) }
												value={
													( r.values &&
														r.values[ cIdx ] ) ||
													''
												}
												onChange={ ( v ) =>
													updateRowCell(
														rIdx,
														cIdx,
														v
													)
												}
											/>
										) ) }
										<Button
											size="small"
											isDestructive
											onClick={ () => removeRow( rIdx ) }
										>
											{ __( 'Xoá tiêu chí', 'laca' ) }
										</Button>
									</div>
								) }
							</div>
						);
					} ) }
					<Button
						variant="secondary"
						onClick={ addRow }
						style={ { width: '100%', justifyContent: 'center' } }
					>
						{ __( '+ Thêm tiêu chí', 'laca' ) }
					</Button>
				</PanelBody>

				<PanelBody
					title={ __( 'Nên chọn gì khi…', 'laca' ) }
					initialOpen={ false }
				>
					{ picks.map( ( pk, pIdx ) => {
						const isOpen = ! openPick[ pIdx ];
						return (
							<div key={ pIdx } className="ed-repeater-card">
								<div className="ed-repeater-card__head">
									<Button
										variant="tertiary"
										className="ed-repeater-card__toggle"
										onClick={ () =>
											setOpenPick( ( p ) => ( {
												...p,
												[ pIdx ]: ! p[ pIdx ],
											} ) )
										}
									>
										<span>
											{ pk.scenario ||
												sprintf(
													/* translators: %d: recommendation index */
													__(
														'Tình huống %d',
														'laca'
													),
													pIdx + 1
												) }
										</span>
										<span>{ isOpen ? '▾' : '▸' }</span>
									</Button>
								</div>
								{ isOpen && (
									<div className="ed-repeater-card__body">
										<TextControl
											label={ __( 'Tình huống', 'laca' ) }
											value={ pk.scenario || '' }
											onChange={ ( v ) =>
												updatePick(
													pIdx,
													'scenario',
													v
												)
											}
										/>
										<TextControl
											label={ __(
												'Lựa chọn gợi ý',
												'laca'
											) }
											value={ pk.choice || '' }
											onChange={ ( v ) =>
												updatePick( pIdx, 'choice', v )
											}
										/>
										<Button
											size="small"
											isDestructive
											onClick={ () => removePick( pIdx ) }
										>
											{ __( 'Xoá gợi ý', 'laca' ) }
										</Button>
									</div>
								) }
							</div>
						);
					} ) }
					<Button
						variant="secondary"
						onClick={ addPick }
						style={ { width: '100%', justifyContent: 'center' } }
					>
						{ __( '+ Thêm tình huống', 'laca' ) }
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
					<div className="compare-tbl__head">
						<RichText
							tagName="p"
							className="ed-eyebrow"
							value={ eyebrow }
							onChange={ ( v ) =>
								setAttributes( { eyebrow: v } )
							}
							placeholder={ __( 'So sánh & chấm điểm', 'laca' ) }
							allowedFormats={ [] }
						/>
						<RichText
							tagName="h2"
							className="ed-h2"
							value={ title }
							onChange={ ( v ) => setAttributes( { title: v } ) }
							placeholder={ __(
								'Bảng so sánh lựa chọn',
								'laca'
							) }
							allowedFormats={ [] }
						/>
					</div>

					{ options.length === 0 ? (
						<div className="ed-editor-notice">
							{ __(
								'Thêm 2–3 lựa chọn và các hàng tiêu chí trong thanh cài đặt bên phải.',
								'laca'
							) }
						</div>
					) : (
						<div className="compare-tbl__desktop">
							<table className="compare-tbl__table">
								<thead>
									<tr>
										<th>{ __( 'Tiêu chí', 'laca' ) }</th>
										{ options.map( ( opt, i ) => (
											<th key={ i }>
												{ opt.name || `#${ i + 1 }` }
												{ opt.recommended && (
													<span className="compare-tbl__badge">
														{ __(
															'Khuyên dùng',
															'laca'
														) }
													</span>
												) }
											</th>
										) ) }
									</tr>
								</thead>
								<tbody>
									{ rows.map( ( r, rIdx ) => (
										<tr key={ rIdx }>
											<td>{ r.label }</td>
											{ options.map( ( _, cIdx ) => (
												<td key={ cIdx }>
													{ ( r.values &&
														r.values[ cIdx ] ) ||
														'—' }
												</td>
											) ) }
										</tr>
									) ) }
								</tbody>
							</table>
						</div>
					) }

					<RichText
						tagName="h3"
						className="ed-h3 compare-tbl__picks-title"
						value={ picksTitle }
						onChange={ ( v ) => setAttributes( { picksTitle: v } ) }
						placeholder={ __( 'Nên chọn gì khi…', 'laca' ) }
						allowedFormats={ [] }
					/>
				</div>
			</section>
		</>
	);
}
