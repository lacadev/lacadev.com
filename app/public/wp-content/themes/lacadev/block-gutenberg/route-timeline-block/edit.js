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
	Button,
	Notice,
} from '@wordpress/components';
import DisplayFontControl, {
	getDisplayFontStyle,
} from '../utils/display-font-control';
import previewImage from './preview.png';

function stripHtml( value ) {
	return String( value || '' )
		.replace( /<[^>]*>/g, '' )
		.trim();
}

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const { title = '', titleFont = '', days = [] } = attributes;
	const [ openIndex, setOpenIndex ] = useState( 0 );

	const blockProps = useBlockProps( {
		className: 'block-route-timeline',
	} );
	const titleStyle = getDisplayFontStyle( titleFont );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Lịch trình chặng đường', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const updateDay = ( index, key, value ) => {
		const next = [ ...days ];
		next[ index ] = { ...next[ index ], [ key ]: value };
		setAttributes( { days: next } );
	};

	const addDay = () => {
		const next = [
			...days,
			{
				label: __( 'Ngày', 'laca' ) + ' ' + ( days.length + 1 ),
				title: '',
				distance: '',
				note: '',
			},
		];
		setAttributes( { days: next } );
		setOpenIndex( next.length - 1 );
	};

	const removeDay = ( index ) => {
		const next = days.filter( ( _, i ) => i !== index );
		setAttributes( { days: next } );
		setOpenIndex( Math.max( 0, index - 1 ) );
	};

	const moveDay = ( index, direction ) => {
		const target = direction === 'up' ? index - 1 : index + 1;
		if ( target < 0 || target >= days.length ) {
			return;
		}
		const next = [ ...days ];
		[ next[ index ], next[ target ] ] = [ next[ target ], next[ index ] ];
		setAttributes( { days: next } );
		setOpenIndex( target );
	};

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Các ngày / chặng đường', 'laca' ) }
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
					{ days.map( ( day, index ) => {
						const isOpen = openIndex === index;
						const label = stripHtml( day.label || day.title );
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
										onClick={ () =>
											setOpenIndex( isOpen ? -1 : index )
										}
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
													moveDay( index, 'up' )
												}
											/>
											<Button
												size="small"
												icon="arrow-down-alt2"
												label={ __( 'Xuống', 'laca' ) }
												disabled={
													index === days.length - 1
												}
												onClick={ () =>
													moveDay( index, 'down' )
												}
											/>
											<Button
												size="small"
												isDestructive
												icon="no-alt"
												label={ __(
													'Xóa ngày',
													'laca'
												) }
												onClick={ () =>
													removeDay( index )
												}
											/>
										</div>
										<TextControl
											label={ __( 'Nhãn ngày', 'laca' ) }
											value={ day.label || '' }
											placeholder={ __(
												'Ngày 1',
												'laca'
											) }
											onChange={ ( val ) =>
												updateDay( index, 'label', val )
											}
										/>
										<TextControl
											label={ __( 'Chặng đi', 'laca' ) }
											value={ day.title || '' }
											placeholder={ __(
												'Hà Giang → Quản Bạ → Yên Minh',
												'laca'
											) }
											onChange={ ( val ) =>
												updateDay( index, 'title', val )
											}
										/>
										<TextControl
											label={ __(
												'Quãng đường (tùy chọn)',
												'laca'
											) }
											value={ day.distance || '' }
											placeholder="110 km"
											onChange={ ( val ) =>
												updateDay(
													index,
													'distance',
													val
												)
											}
										/>
										<TextareaControl
											label={ __(
												'Ghi chú (tùy chọn)',
												'laca'
											) }
											value={ day.note || '' }
											rows={ 3 }
											onChange={ ( val ) =>
												updateDay( index, 'note', val )
											}
										/>
									</div>
								) }
							</div>
						);
					} ) }

					<Button
						variant="primary"
						onClick={ addDay }
						style={ { width: '100%', justifyContent: 'center' } }
					>
						{ __( '+ Thêm ngày', 'laca' ) }
					</Button>
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				<RichText
					tagName="h2"
					className="route-tl__heading"
					style={ titleStyle }
					value={ title }
					onChange={ ( val ) => setAttributes( { title: val } ) }
					placeholder={ __( 'Lịch trình chi tiết', 'laca' ) }
					allowedFormats={ [] }
				/>

				{ days.length === 0 ? (
					<Notice status="info" isDismissible={ false }>
						{ __(
							'Chưa có ngày nào. Bấm "+ Thêm ngày" ở cột cài đặt bên phải để thêm chặng đường.',
							'laca'
						) }
					</Notice>
				) : (
					<ol className="route-tl__list">
						{ days.map( ( day, idx ) => (
							<li key={ idx } className="route-tl__row">
								<RichText
									tagName="span"
									className="route-tl__label"
									value={ day.label || '' }
									onChange={ ( val ) =>
										updateDay( idx, 'label', val )
									}
									placeholder={
										__( 'Ngày', 'laca' ) + ' ' + ( idx + 1 )
									}
									allowedFormats={ [] }
								/>
								<div className="route-tl__body">
									<div className="route-tl__top">
										<RichText
											tagName="h3"
											className="route-tl__title"
											value={ day.title || '' }
											onChange={ ( val ) =>
												updateDay( idx, 'title', val )
											}
											placeholder={ __(
												'Tên chặng đường',
												'laca'
											) }
											allowedFormats={ [] }
										/>
										{ day.distance && (
											<RichText
												tagName="span"
												className="route-tl__distance ed-meta"
												value={ day.distance }
												onChange={ ( val ) =>
													updateDay(
														idx,
														'distance',
														val
													)
												}
												allowedFormats={ [] }
											/>
										) }
									</div>
									{ day.note && (
										<RichText
											tagName="p"
											className="route-tl__note"
											value={ day.note }
											onChange={ ( val ) =>
												updateDay( idx, 'note', val )
											}
											allowedFormats={ [] }
										/>
									) }
								</div>
							</li>
						) ) }
					</ol>
				) }
			</section>
		</>
	);
}
