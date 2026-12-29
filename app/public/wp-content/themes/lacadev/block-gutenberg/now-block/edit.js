import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import {
	useBlockProps,
	InspectorControls,
	RichText,
} from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	TextareaControl,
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
		items = [],
		surface = 'default',
	} = attributes;

	const [ collapsed, setCollapsed ] = useState( {} );
	const blockProps = useBlockProps( {
		className: `ed-section${ getSurfaceClass( surface ) } block-now`,
	} );
	const titleStyle = getDisplayFontStyle( titleFont );

	const updateItem = ( idx, field, val ) => {
		setAttributes( {
			items: items.map( ( it, i ) =>
				i === idx ? { ...it, [ field ]: val } : it
			),
		} );
	};

	const addItem = () => {
		setAttributes( {
			items: [ ...items, { label: '', content: '', url: '' } ],
		} );
	};

	const removeItem = ( idx ) => {
		setAttributes( {
			items: items.filter( ( _, i ) => i !== idx ),
		} );
	};

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Các mục hiện tại', 'laca' ) }
					initialOpen={ true }
				>
					<DisplayFontControl
						label={ __( 'Font tiêu đề', 'laca' ) }
						value={ titleFont }
						defaultLabel={ __( 'Mặc định', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { titleFont: val } )
						}
					/>
					{ items.map( ( it, idx ) => {
						const isOpen = ! collapsed[ idx ];
						const prefix = sprintf(
							/* translators: %d: item number in repeater */
							__( 'Mục %d', 'laca' ),
							idx + 1
						);
						return (
							<div key={ idx } className="ed-repeater-card">
								<div className="ed-repeater-card__head">
									<Button
										variant="tertiary"
										className="ed-repeater-card__toggle"
										onClick={ () =>
											setCollapsed( ( p ) => ( {
												...p,
												[ idx ]: ! p[ idx ],
											} ) )
										}
									>
										<span>
											{ it.label
												? `${ prefix } — ${ it.label }`
												: prefix }
										</span>
										<span>{ isOpen ? '▾' : '▸' }</span>
									</Button>
								</div>
								{ isOpen && (
									<div className="ed-repeater-card__body">
										<TextControl
											label={ __( 'Nhãn', 'laca' ) }
											value={ it.label || '' }
											placeholder={ __(
												'Đang làm / Đang ở / Đang đọc…',
												'laca'
											) }
											onChange={ ( v ) =>
												updateItem( idx, 'label', v )
											}
										/>
										<TextareaControl
											label={ __( 'Nội dung', 'laca' ) }
											value={ it.content || '' }
											rows={ 3 }
											onChange={ ( v ) =>
												updateItem( idx, 'content', v )
											}
										/>
										<TextControl
											label={ __(
												'Link (tuỳ chọn)',
												'laca'
											) }
											value={ it.url || '' }
											onChange={ ( v ) =>
												updateItem( idx, 'url', v )
											}
										/>
										<Button
											size="small"
											isDestructive
											onClick={ () => removeItem( idx ) }
										>
											{ __( 'Xoá mục', 'laca' ) }
										</Button>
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
						{ __( '+ Thêm mục', 'laca' ) }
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
						onChange={ ( v ) => setAttributes( { surface: v } ) }
					/>
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				<div className="ed-wrap">
					<div className="now-ed__head">
						<RichText
							tagName="p"
							className="ed-eyebrow"
							value={ eyebrow }
							onChange={ ( v ) =>
								setAttributes( { eyebrow: v } )
							}
							placeholder={ __( 'Hiện tại', 'laca' ) }
							allowedFormats={ [] }
						/>
						<RichText
							tagName="h2"
							className="ed-h2"
							style={ titleStyle }
							value={ title }
							onChange={ ( v ) => setAttributes( { title: v } ) }
							placeholder={ __(
								'Mình đang làm gì lúc này',
								'laca'
							) }
							allowedFormats={ [] }
						/>
					</div>
					{ items.length === 0 ? (
						<div className="ed-editor-notice">
							{ __(
								'Thêm các mục Đang làm / Đang ở / Đang đọc trong thanh cài đặt bên phải.',
								'laca'
							) }
						</div>
					) : (
						<dl className="now-ed__list">
							{ items.map( ( it, idx ) => (
								<div key={ idx } className="now-ed__row">
									<dt className="ed-eyebrow">{ it.label }</dt>
									<dd>{ it.content }</dd>
								</div>
							) ) }
						</dl>
					) }
				</div>
			</section>
		</>
	);
}
