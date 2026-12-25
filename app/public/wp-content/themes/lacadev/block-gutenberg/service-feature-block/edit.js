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

function stripHtml( value ) {
	return String( value || '' )
		.replace( /<[^>]*>/g, '' )
		.trim();
}

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		anchorId,
		surface = 'default',
		eyebrow,
		title,
		description,
		fitFor,
		linkText,
		linkUrl,
		deliverables = [],
	} = attributes;
	const [ openIndex, setOpenIndex ] = useState( 0 );

	const blockProps = useBlockProps( {
		className: `ed-section${
			surface === 'alt' ? ' ed-section--alt' : ''
		} block-service-feature`,
	} );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Chi tiết dịch vụ', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const updateDeliverable = ( index, val ) => {
		const next = [ ...deliverables ];
		next[ index ] = val;
		setAttributes( { deliverables: next } );
	};

	const addDeliverable = () => {
		const next = [ ...deliverables, '' ];
		setAttributes( { deliverables: next } );
		setOpenIndex( next.length - 1 );
	};

	const removeDeliverable = ( index ) => {
		setAttributes( {
			deliverables: deliverables.filter( ( _, i ) => i !== index ),
		} );
		setOpenIndex( Math.max( 0, index - 1 ) );
	};

	const moveDeliverable = ( index, direction ) => {
		const target = direction === 'up' ? index - 1 : index + 1;
		if ( target < 0 || target >= deliverables.length ) {
			return;
		}
		const next = [ ...deliverables ];
		[ next[ index ], next[ target ] ] = [ next[ target ], next[ index ] ];
		setAttributes( { deliverables: next } );
		setOpenIndex( target );
	};

	const hasDeliverables = deliverables.length > 0;

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Cài đặt Dịch vụ', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Anchor ID', 'laca' ) }
						value={ anchorId }
						placeholder="seo"
						help={ __(
							'ID neo cho chip đầu trang, ví dụ: seo, wp, design.',
							'laca'
						) }
						onChange={ ( val ) =>
							setAttributes( { anchorId: val } )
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
						] }
						onChange={ ( val ) =>
							setAttributes( { surface: val } )
						}
					/>
					<TextControl
						label={ __( 'Chữ liên kết (tùy chọn)', 'laca' ) }
						value={ linkText }
						placeholder={ __( 'Trao đổi về dịch vụ này', 'laca' ) }
						help={ __( 'Để trống sẽ ẩn liên kết.', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { linkText: val } )
						}
					/>
					<TextControl
						label={ __( 'Đường dẫn liên kết', 'laca' ) }
						value={ linkUrl }
						placeholder="/lien-he/"
						onChange={ ( val ) =>
							setAttributes( { linkUrl: val } )
						}
					/>
				</PanelBody>

				<PanelBody
					title={ __( 'Danh sách "Bạn nhận được"', 'laca' ) }
					initialOpen={ true }
				>
					{ deliverables.map( ( item, index ) => {
						const isOpen = openIndex === index;
						const label = stripHtml( item );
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
													moveDeliverable(
														index,
														'up'
													)
												}
											/>
											<Button
												size="small"
												icon="arrow-down-alt2"
												label={ __( 'Xuống', 'laca' ) }
												disabled={
													index ===
													deliverables.length - 1
												}
												onClick={ () =>
													moveDeliverable(
														index,
														'down'
													)
												}
											/>
											<Button
												size="small"
												isDestructive
												icon="no-alt"
												label={ __( 'Xóa', 'laca' ) }
												onClick={ () =>
													removeDeliverable( index )
												}
											/>
										</div>
										<TextControl
											label={
												__( 'Hạng mục', 'laca' ) +
												' #' +
												( index + 1 )
											}
											value={ item }
											placeholder={ __(
												'Kiểm toán kỹ thuật & cấu trúc URL…',
												'laca'
											) }
											onChange={ ( val ) =>
												updateDeliverable( index, val )
											}
										/>
									</div>
								) }
							</div>
						);
					} ) }
					<Button
						variant="secondary"
						onClick={ addDeliverable }
						style={ { width: '100%', justifyContent: 'center' } }
					>
						{ __( '+ Thêm hạng mục', 'laca' ) }
					</Button>
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				<div className="ed-wrap">
					<div
						className={ `svc-feat__grid${
							! hasDeliverables ? ' svc-feat__grid--single' : ''
						}` }
					>
						<div className="svc-feat__left">
							<RichText
								tagName="p"
								className="svc-feat__eyebrow ed-meta"
								value={ eyebrow }
								onChange={ ( val ) =>
									setAttributes( { eyebrow: val } )
								}
								placeholder={ __(
									'01 · Nhãn nhỏ (tùy chọn)',
									'laca'
								) }
								allowedFormats={ [] }
							/>
							<RichText
								tagName="h2"
								className="ed-h2"
								value={ title }
								onChange={ ( val ) =>
									setAttributes( { title: val } )
								}
								placeholder={ __( 'Tên dịch vụ', 'laca' ) }
								allowedFormats={ [] }
							/>
							<RichText
								tagName="p"
								className="svc-feat__desc"
								value={ description }
								onChange={ ( val ) =>
									setAttributes( { description: val } )
								}
								placeholder={ __(
									'Mô tả dịch vụ (tùy chọn)…',
									'laca'
								) }
								allowedFormats={ [
									'core/bold',
									'core/italic',
								] }
							/>
							<p className="svc-feat__fit">
								<strong>{ __( 'Phù hợp:', 'laca' ) } </strong>
								<RichText
									tagName="span"
									value={ fitFor }
									onChange={ ( val ) =>
										setAttributes( { fitFor: val } )
									}
									placeholder={ __(
										'Đối tượng phù hợp (tùy chọn)…',
										'laca'
									) }
									allowedFormats={ [] }
								/>
							</p>
							{ linkText && (
								<div className="svc-feat__action">
									<span className="ed-link">
										{ linkText }
									</span>
								</div>
							) }
						</div>

						{ hasDeliverables && (
							<div className="svc-feat__right">
								<h3 className="svc-feat__box-title ed-meta">
									{ __( 'Bạn nhận được', 'laca' ) }
								</h3>
								<ul className="svc-feat__list">
									{ deliverables.map( ( item, idx ) => (
										<li
											key={ idx }
											className="svc-feat__item"
										>
											<span
												className="svc-feat__dot"
												aria-hidden="true"
											/>
											<RichText
												tagName="span"
												value={ item }
												onChange={ ( val ) =>
													updateDeliverable(
														idx,
														val
													)
												}
												placeholder={
													__( 'Hạng mục', 'laca' ) +
													' #' +
													( idx + 1 )
												}
												allowedFormats={ [] }
											/>
										</li>
									) ) }
								</ul>
							</div>
						) }
					</div>
				</div>
			</section>
		</>
	);
}
