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
	} = attributes;

	const [ collapsedMap, setCollapsedMap ] = useState( {} );

	const blockProps = useBlockProps( {
		className: `ed-section${ getSurfaceClass( surface ) } block-values`,
	} );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Nguyên tắc', 'laca' ) }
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
			items: [ ...items, { title: '', text: '' } ],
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
					title={ __( 'Danh sách nguyên tắc', 'laca' ) }
					initialOpen={ true }
				>
					{ items.map( ( item, index ) => {
						const isOpen = ! collapsedMap[ index ];
						const label = stripAndTruncate( item?.title );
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
											label={ __( 'Tiêu đề', 'laca' ) }
											value={ item?.title || '' }
											placeholder={ __(
												'Gọn trước, đẹp sau',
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
											label={ __( 'Nội dung', 'laca' ) }
											value={ item?.text || '' }
											rows={ 3 }
											placeholder={ __(
												'Mô tả ngắn gọn nguyên tắc…',
												'laca'
											) }
											onChange={ ( val ) =>
												updateItem( index, 'text', val )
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
						{ __( '+ Thêm nguyên tắc', 'laca' ) }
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
								'Chưa có nguyên tắc nào. Hãy thêm mục trong thanh cài đặt bên phải — khối sẽ tự ẩn ngoài trang khi rỗng.',
								'laca'
							) }
						</div>
					) : (
						<div className="values-ed__layout">
							<div className="values-ed__head">
								<RichText
									tagName="p"
									className="values-ed__eyebrow ed-eyebrow"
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
									className="ed-h2 values-ed__title"
									value={ title }
									onChange={ ( val ) =>
										setAttributes( { title: val } )
									}
									placeholder={ __(
										'Bốn nguyên tắc',
										'laca'
									) }
									allowedFormats={ [] }
								/>
								<RichText
									tagName="p"
									className="values-ed__lead ed-lead"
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

							<div className="values-ed__grid">
								{ items.map( ( item, idx ) => {
									const num = String( idx + 1 ).padStart(
										2,
										'0'
									);
									return (
										<article
											key={ idx }
											className="values-ed__item"
										>
											<span className="values-ed__num ed-meta">
												{ num }
											</span>
											<RichText
												tagName="h3"
												className="values-ed__item-title"
												value={ item?.title || '' }
												onChange={ ( val ) =>
													updateItem(
														idx,
														'title',
														val
													)
												}
												placeholder={ __(
													'Tiêu đề nguyên tắc',
													'laca'
												) }
												allowedFormats={ [] }
											/>
											<RichText
												tagName="p"
												className="values-ed__item-text"
												value={ item?.text || '' }
												onChange={ ( val ) =>
													updateItem(
														idx,
														'text',
														val
													)
												}
												placeholder={ __(
													'Mô tả nguyên tắc…',
													'laca'
												) }
												allowedFormats={ [] }
											/>
										</article>
									);
								} ) }
							</div>
						</div>
					) }
				</div>
			</section>
		</>
	);
}
