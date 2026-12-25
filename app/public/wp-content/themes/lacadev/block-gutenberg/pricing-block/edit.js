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
	ToggleControl,
	Button,
	Notice,
} from '@wordpress/components';
import previewImage from './preview.png';

function parseFeatures( raw ) {
	if ( ! raw ) {
		return [];
	}
	return String( raw )
		.split( /\r?\n/ )
		.map( ( line ) => line.trim() )
		.filter( Boolean );
}

function stripHtml( value ) {
	return String( value || '' )
		.replace( /<[^>]*>/g, '' )
		.trim();
}

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const { title, description, plans = [] } = attributes;
	const [ openIndex, setOpenIndex ] = useState( 0 );

	const blockProps = useBlockProps( {
		className: 'ed-section block-pricing',
	} );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Bảng giá', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const updatePlan = ( index, key, value ) => {
		const next = [ ...plans ];
		next[ index ] = { ...next[ index ], [ key ]: value };
		setAttributes( { plans: next } );
	};

	const addPlan = () => {
		const next = [
			...plans,
			{
				name: '',
				summary: '',
				price: '',
				features: '',
				buttonText: '',
				buttonUrl: '',
				featured: false,
			},
		];
		setAttributes( { plans: next } );
		setOpenIndex( next.length - 1 );
	};

	const removePlan = ( index ) => {
		const next = plans.filter( ( _, i ) => i !== index );
		setAttributes( { plans: next } );
		setOpenIndex( Math.max( 0, index - 1 ) );
	};

	const movePlan = ( index, direction ) => {
		const target = direction === 'up' ? index - 1 : index + 1;
		if ( target < 0 || target >= plans.length ) {
			return;
		}
		const next = [ ...plans ];
		[ next[ index ], next[ target ] ] = [ next[ target ], next[ index ] ];
		setAttributes( { plans: next } );
		setOpenIndex( target );
	};

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Các gói dịch vụ', 'laca' ) }
					initialOpen={ true }
				>
					<p className="pricing-inspector-hint">
						{ __(
							'Giá không có giá trị mặc định: để trống sẽ tự hiển thị "Liên hệ".',
							'laca'
						) }
					</p>

					{ plans.map( ( plan, index ) => {
						const isOpen = openIndex === index;
						const label = stripHtml( plan.name );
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
													movePlan( index, 'up' )
												}
											/>
											<Button
												size="small"
												icon="arrow-down-alt2"
												label={ __( 'Xuống', 'laca' ) }
												disabled={
													index === plans.length - 1
												}
												onClick={ () =>
													movePlan( index, 'down' )
												}
											/>
											<Button
												size="small"
												isDestructive
												icon="no-alt"
												label={ __(
													'Xóa gói',
													'laca'
												) }
												onClick={ () =>
													removePlan( index )
												}
											/>
										</div>
										<TextControl
											label={ __( 'Tên gói', 'laca' ) }
											value={ plan.name || '' }
											placeholder={ __(
												'Gói Tiêu chuẩn',
												'laca'
											) }
											onChange={ ( val ) =>
												updatePlan( index, 'name', val )
											}
										/>
										<TextareaControl
											label={ __( 'Mô tả ngắn', 'laca' ) }
											value={ plan.summary || '' }
											rows={ 2 }
											onChange={ ( val ) =>
												updatePlan(
													index,
													'summary',
													val
												)
											}
										/>
										<TextControl
											label={ __( 'Mức giá', 'laca' ) }
											value={ plan.price || '' }
											placeholder={ __(
												'Để trống = Liên hệ',
												'laca'
											) }
											help={ __(
												'Để trống nếu muốn hiển thị "Liên hệ".',
												'laca'
											) }
											onChange={ ( val ) =>
												updatePlan(
													index,
													'price',
													val
												)
											}
										/>
										<TextareaControl
											label={ __(
												'Danh sách hạng mục (mỗi dòng 1 ý)',
												'laca'
											) }
											value={ plan.features || '' }
											rows={ 4 }
											help={ __(
												'Xuống dòng để tách từng hạng mục.',
												'laca'
											) }
											onChange={ ( val ) =>
												updatePlan(
													index,
													'features',
													val
												)
											}
										/>
										<TextControl
											label={ __( 'Chữ nút', 'laca' ) }
											value={ plan.buttonText || '' }
											placeholder={ __(
												'Trao đổi gói này',
												'laca'
											) }
											onChange={ ( val ) =>
												updatePlan(
													index,
													'buttonText',
													val
												)
											}
										/>
										<TextControl
											label={ __(
												'Đường dẫn nút',
												'laca'
											) }
											value={ plan.buttonUrl || '' }
											placeholder="/lien-he/"
											onChange={ ( val ) =>
												updatePlan(
													index,
													'buttonUrl',
													val
												)
											}
										/>
										<ToggleControl
											label={ __(
												'Gói nổi bật ("Nhiều người chọn")',
												'laca'
											) }
											checked={ Boolean( plan.featured ) }
											onChange={ ( val ) =>
												updatePlan(
													index,
													'featured',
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
						variant="primary"
						onClick={ addPlan }
						style={ { width: '100%', justifyContent: 'center' } }
					>
						{ __( '+ Thêm gói dịch vụ', 'laca' ) }
					</Button>
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				<div className="ed-wrap">
					<div className="pricing__head">
						<RichText
							tagName="h2"
							className="ed-h2"
							value={ title }
							onChange={ ( val ) =>
								setAttributes( { title: val } )
							}
							placeholder={ __( 'Bảng giá tham khảo', 'laca' ) }
							allowedFormats={ [] }
						/>
						<RichText
							tagName="p"
							className="pricing__desc"
							value={ description }
							onChange={ ( val ) =>
								setAttributes( { description: val } )
							}
							placeholder={ __(
								'Ghi chú ngắn về chi phí hoặc cách báo giá (tùy chọn)…',
								'laca'
							) }
							allowedFormats={ [] }
						/>
					</div>

					{ plans.length === 0 ? (
						<Notice status="info" isDismissible={ false }>
							{ __(
								'Chưa có gói nào. Bấm "+ Thêm gói dịch vụ" ở cột cài đặt bên phải để thêm các gói.',
								'laca'
							) }
						</Notice>
					) : (
						<div className="pricing__grid">
							{ plans.map( ( plan, idx ) => {
								const feats = parseFeatures( plan.features );
								return (
									<article
										key={ idx }
										className={ `pricing__card${
											plan.featured
												? ' pricing__card--featured'
												: ''
										}` }
									>
										{ plan.featured && (
											<span className="pricing__badge ed-meta">
												{ __(
													'Nhiều người chọn',
													'laca'
												) }
											</span>
										) }
										<RichText
											tagName="h3"
											className="pricing__name"
											value={ plan.name || '' }
											onChange={ ( val ) =>
												updatePlan( idx, 'name', val )
											}
											placeholder={ __(
												'Tên gói',
												'laca'
											) }
											allowedFormats={ [] }
										/>
										<RichText
											tagName="p"
											className="pricing__summary"
											value={ plan.summary || '' }
											onChange={ ( val ) =>
												updatePlan(
													idx,
													'summary',
													val
												)
											}
											placeholder={ __(
												'Mô tả ngắn',
												'laca'
											) }
											allowedFormats={ [] }
										/>
										<RichText
											tagName="div"
											className="pricing__price"
											value={ plan.price || '' }
											onChange={ ( val ) =>
												updatePlan( idx, 'price', val )
											}
											placeholder={ __(
												'Liên hệ',
												'laca'
											) }
											allowedFormats={ [] }
										/>
										{ feats.length > 0 && (
											<ul className="pricing__features">
												{ feats.map( ( feat, fIdx ) => (
													<li
														key={ fIdx }
														className="pricing__feature"
													>
														<span
															className="pricing__dot"
															aria-hidden="true"
														/>
														<span>{ feat }</span>
													</li>
												) ) }
											</ul>
										) }
										<div className="pricing__action">
											<span
												className={ `ed-btn pricing__btn ${
													plan.featured
														? 'ed-btn--primary'
														: 'ed-btn--secondary'
												}` }
											>
												{ plan.buttonText ||
													__(
														'Trao đổi gói này',
														'laca'
													) }
											</span>
										</div>
									</article>
								);
							} ) }
						</div>
					) }
				</div>
			</section>
		</>
	);
}
