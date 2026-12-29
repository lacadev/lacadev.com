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
	SelectControl,
	RangeControl,
	Button,
} from '@wordpress/components';
import DisplayFontControl, {
	getDisplayFontStyle,
} from '../utils/display-font-control';

export default function Edit( { attributes, setAttributes } ) {
	const {
		title = '',
		titleFont = '',
		people = 2,
		year = '2026',
		items = [],
	} = attributes;

	const [ collapsed, setCollapsed ] = useState( {} );
	const blockProps = useBlockProps( { className: 'block-trip-cost' } );
	const titleStyle = getDisplayFontStyle( titleFont );

	const groupOptions = [
		{ label: __( 'Xăng', 'laca' ), value: 'fuel' },
		{ label: __( 'Ăn', 'laca' ), value: 'food' },
		{ label: __( 'Ở', 'laca' ), value: 'stay' },
		{ label: __( 'Vé', 'laca' ), value: 'ticket' },
		{ label: __( 'Khác', 'laca' ), value: 'other' },
	];

	const updateItem = ( idx, field, val ) => {
		setAttributes( {
			items: items.map( ( it, i ) =>
				i === idx ? { ...it, [ field ]: val } : it
			),
		} );
	};

	const addItem = () => {
		setAttributes( {
			items: [ ...items, { group: 'fuel', name: '', amount: 0 } ],
		} );
	};

	const removeItem = ( idx ) => {
		setAttributes( {
			items: items.filter( ( _, i ) => i !== idx ),
		} );
	};

	const total = items.reduce(
		( acc, it ) => acc + ( Number( it.amount ) || 0 ),
		0
	);

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Thiết lập chung', 'laca' ) }
					initialOpen={ true }
				>
					<RangeControl
						label={ __( 'Số người đi', 'laca' ) }
						value={ people }
						min={ 1 }
						max={ 20 }
						onChange={ ( v ) => setAttributes( { people: v } ) }
					/>
					<TextControl
						label={ __( 'Năm chi phí', 'laca' ) }
						value={ year }
						onChange={ ( v ) => setAttributes( { year: v } ) }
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
					title={ __( 'Khoản chi', 'laca' ) }
					initialOpen={ true }
				>
					{ items.map( ( it, idx ) => {
						const isOpen = ! collapsed[ idx ];
						const prefix = sprintf(
							/* translators: %d: cost item number */
							__( 'Khoản %d', 'laca' ),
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
											{ it.name
												? `${ prefix } — ${ it.name }`
												: prefix }
										</span>
										<span>{ isOpen ? '▾' : '▸' }</span>
									</Button>
								</div>
								{ isOpen && (
									<div className="ed-repeater-card__body">
										<SelectControl
											label={ __( 'Nhóm', 'laca' ) }
											value={ it.group || 'other' }
											options={ groupOptions }
											onChange={ ( v ) =>
												updateItem( idx, 'group', v )
											}
										/>
										<TextControl
											label={ __(
												'Tên khoản chi',
												'laca'
											) }
											value={ it.name || '' }
											onChange={ ( v ) =>
												updateItem( idx, 'name', v )
											}
										/>
										<TextControl
											label={ __(
												'Số tiền (VND)',
												'laca'
											) }
											type="number"
											value={ String( it.amount || 0 ) }
											onChange={ ( v ) =>
												updateItem(
													idx,
													'amount',
													Number( v ) || 0
												)
											}
										/>
										<Button
											size="small"
											isDestructive
											onClick={ () => removeItem( idx ) }
										>
											{ __( 'Xoá khoản', 'laca' ) }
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
						{ __( '+ Thêm khoản chi', 'laca' ) }
					</Button>
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				<RichText
					tagName="h3"
					className="ed-h3 trip-cost__title"
					style={ titleStyle }
					value={ title }
					onChange={ ( v ) => setAttributes( { title: v } ) }
					placeholder={ __( 'Chi phí thực tế chuyến đi', 'laca' ) }
					allowedFormats={ [] }
				/>
				<p className="ed-caption">
					{ sprintf(
						/* translators: 1: total VND, 2: people count, 3: year */
						__( 'Tổng %1$s VND · %2$d người · Năm %3$s', 'laca' ),
						total.toLocaleString( 'vi-VN' ),
						people,
						year
					) }
				</p>
			</section>
		</>
	);
}
