import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import {
	useBlockProps,
	InspectorControls,
	RichText,
	useBlockEditContext,
} from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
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
	const { title = '', items = [], surface = 'default' } = attributes;

	const [ collapsedMap, setCollapsedMap ] = useState( {} );

	const blockProps = useBlockProps( {
		className: `ed-section${ getSurfaceClass( surface ) } block-stats`,
	} );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Con số', 'laca' ) }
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
			items: [ ...items, { value: '', suffix: '', label: '' } ],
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

	const colCount = Math.min( 4, Math.max( 1, items.length ) );

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Danh sách con số', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Tiêu đề khối (tùy chọn)', 'laca' ) }
						value={ title }
						placeholder={ __(
							'Để trống nếu không cần tiêu đề',
							'laca'
						) }
						onChange={ ( val ) => setAttributes( { title: val } ) }
					/>
					{ items.map( ( item, index ) => {
						const isOpen = ! collapsedMap[ index ];
						const rawTitle =
							[ item?.value, item?.suffix ]
								.filter( Boolean )
								.join( ' ' ) || item?.label;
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
											label={ __( 'Giá trị', 'laca' ) }
											value={ item?.value || '' }
											placeholder="60+"
											onChange={ ( val ) =>
												updateItem(
													index,
													'value',
													val
												)
											}
										/>
										<TextControl
											label={ __(
												'Đơn vị / Hậu tố (tùy chọn)',
												'laca'
											) }
											value={ item?.suffix || '' }
											placeholder={ __( 'năm', 'laca' ) }
											onChange={ ( val ) =>
												updateItem(
													index,
													'suffix',
													val
												)
											}
										/>
										<TextControl
											label={ __( 'Mô tả', 'laca' ) }
											value={ item?.label || '' }
											placeholder={ __(
												'website đã bàn giao',
												'laca'
											) }
											onChange={ ( val ) =>
												updateItem(
													index,
													'label',
													val
												)
											}
										/>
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
						{ __( '+ Thêm con số', 'laca' ) }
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
					{ items.length === 0 ? (
						<div className="ed-editor-notice">
							{ __(
								'Chưa có con số nào. Hãy thêm mục trong thanh cài đặt bên phải — khối sẽ tự ẩn ngoài trang khi rỗng.',
								'laca'
							) }
						</div>
					) : (
						<>
							{ title && (
								<div className="stats-ed__head">
									<RichText
										tagName="h2"
										className="ed-h2 stats-ed__title"
										value={ title }
										onChange={ ( val ) =>
											setAttributes( { title: val } )
										}
										placeholder={ __(
											'Tiêu đề khối (tùy chọn)',
											'laca'
										) }
										allowedFormats={ [] }
									/>
								</div>
							) }

							<div
								className={ `stats-ed__grid stats-ed__grid--cols-${ colCount }` }
							>
								{ items.map( ( item, idx ) => (
									<div key={ idx } className="stats-ed__item">
										<div className="stats-ed__metric">
											<RichText
												tagName="span"
												className="stats-ed__value"
												value={ item?.value || '' }
												onChange={ ( val ) =>
													updateItem(
														idx,
														'value',
														val
													)
												}
												placeholder="60+"
												allowedFormats={ [] }
											/>
											{ item?.suffix && (
												<RichText
													tagName="span"
													className="stats-ed__suffix"
													value={ item.suffix }
													onChange={ ( val ) =>
														updateItem(
															idx,
															'suffix',
															val
														)
													}
													allowedFormats={ [] }
												/>
											) }
										</div>
										<RichText
											tagName="p"
											className="stats-ed__label ed-caption"
											value={ item?.label || '' }
											onChange={ ( val ) =>
												updateItem( idx, 'label', val )
											}
											placeholder={ __(
												'Mô tả con số…',
												'laca'
											) }
											allowedFormats={ [] }
										/>
									</div>
								) ) }
							</div>
						</>
					) }
				</div>
			</section>
		</>
	);
}
