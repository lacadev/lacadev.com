import { __, sprintf } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	RichText,
	useBlockEditContext,
} from '@wordpress/block-editor';
import { PanelBody, TextControl, SelectControl } from '@wordpress/components';
import previewImage from './preview.png';

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		title = '',
		description = '',
		buttonText = '',
		note = '',
		surface = 'alt',
		leadMagnet = '',
	} = attributes;

	const leadMagnets =
		typeof window !== 'undefined' && Array.isArray( window.lacaLeadMagnets )
			? window.lacaLeadMagnets
			: [];
	const selectedMagnet = leadMagnets.find(
		( item ) => item && item.key === leadMagnet
	);
	const leadMagnetOptions = [
		{ label: __( 'Không', 'laca' ), value: '' },
		...leadMagnets.map( ( item ) => ( {
			label: item.title || item.key,
			value: item.key,
		} ) ),
	];

	const blockProps = useBlockProps( {
		className: `ed-section${
			surface === 'alt' ? ' ed-section--alt' : ''
		} block-newsletter`,
	} );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Đăng ký nhận tin', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Cài đặt Newsletter', 'laca' ) }
					initialOpen={ true }
				>
					<SelectControl
						label={ __( 'Màu nền khối', 'laca' ) }
						value={ surface }
						options={ [
							{
								label: __( 'Nền giấy phụ (--alt)', 'laca' ),
								value: 'alt',
							},
							{
								label: __( 'Nền giấy trắng', 'laca' ),
								value: 'default',
							},
						] }
						onChange={ ( val ) =>
							setAttributes( { surface: val } )
						}
					/>
					<TextControl
						label={ __( 'Chữ nút đăng ký', 'laca' ) }
						value={ buttonText }
						placeholder={ __( 'Đăng ký', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { buttonText: val } )
						}
					/>
					<TextControl
						label={ __(
							'Ghi chú nhỏ dưới form (tùy chọn)',
							'laca'
						) }
						value={ note }
						placeholder={ __(
							'Chỉ gửi khi có bài mới. Hủy bất cứ lúc nào.',
							'laca'
						) }
						help={ __( 'Để trống sẽ ẩn ghi chú.', 'laca' ) }
						onChange={ ( val ) => setAttributes( { note: val } ) }
					/>
					<SelectControl
						label={ __( 'Quà tặng kèm', 'laca' ) }
						value={ leadMagnet }
						options={ leadMagnetOptions }
						help={ __(
							'Quản lý danh sách quà tặng trong Laca Theme → Quà tặng email.',
							'laca'
						) }
						onChange={ ( val ) =>
							setAttributes( { leadMagnet: val } )
						}
					/>
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				<div className="ed-wrap">
					<div className="newsletter-ed__grid">
						<div className="newsletter-ed__content">
							<RichText
								tagName="h2"
								className="ed-h2"
								value={ title }
								onChange={ ( val ) =>
									setAttributes( { title: val } )
								}
								placeholder={ __(
									'Nhận bài viết mới qua email',
									'laca'
								) }
								allowedFormats={ [] }
							/>
							<RichText
								tagName="p"
								className="newsletter-ed__desc"
								value={ description }
								onChange={ ( val ) =>
									setAttributes( { description: val } )
								}
								placeholder={ __(
									'Mô tả ngắn (tùy chọn)…',
									'laca'
								) }
								allowedFormats={ [] }
							/>
						</div>

						<div className="newsletter-ed__form">
							<div className="ed-nl-form">
								<div className="ed-nl-form__row">
									<input
										type="email"
										className="ed-nl-form__input"
										placeholder={ __(
											'Email của bạn…',
											'laca'
										) }
										disabled
										tabIndex={ -1 }
										aria-hidden="true"
									/>
									<span className="ed-btn ed-btn--primary ed-nl-form__submit">
										{ buttonText ||
											__( 'Đăng ký', 'laca' ) }
									</span>
								</div>
								{ selectedMagnet && (
									<p className="ed-nl-form__gift ed-caption">
										{ sprintf(
											/* translators: %s: lead magnet title */
											__( 'Nhận ngay: %s', 'laca' ),
											selectedMagnet.title
										) }
									</p>
								) }
								{ note && (
									<p className="ed-nl-form__note ed-caption">
										{ note }
									</p>
								) }
								<p
									className="ed-nl-form__status ed-caption"
									aria-hidden="true"
								/>
							</div>
						</div>
					</div>
				</div>
			</section>
		</>
	);
}
