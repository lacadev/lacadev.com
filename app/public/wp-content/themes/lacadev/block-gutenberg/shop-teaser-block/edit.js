import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	RichText,
	useBlockEditContext,
} from '@wordpress/block-editor';
import { PanelBody, TextControl } from '@wordpress/components';
import previewImage from './preview.png';

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const { badge, title, description, buttonText, note, shopUrl } = attributes;

	const blockProps = useBlockProps( {
		className: 'ed-section ed-section--alt block-shop-teaser',
	} );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Cửa hàng sắp mở', 'laca' ) }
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
					title={ __( 'Cài đặt Shop Teaser', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Nhãn chip', 'laca' ) }
						value={ badge }
						placeholder={ __( 'Sắp mở', 'laca' ) }
						onChange={ ( val ) => setAttributes( { badge: val } ) }
					/>
					<TextControl
						label={ __( 'Chữ nút đăng ký', 'laca' ) }
						value={ buttonText }
						placeholder={ __( 'Nhận thông báo', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { buttonText: val } )
						}
					/>
					<TextControl
						label={ __( 'Ghi chú nhỏ dưới form', 'laca' ) }
						value={ note }
						placeholder={ __(
							'Chỉ gửi khi mở cửa hàng. Không spam.',
							'laca'
						) }
						onChange={ ( val ) => setAttributes( { note: val } ) }
					/>
					<TextControl
						label={ __(
							'Đường dẫn cửa hàng (khi bật WooCommerce)',
							'laca'
						) }
						value={ shopUrl }
						placeholder="/cua-hang/"
						help={ __(
							'Khi WooCommerce đã kích hoạt và trường này có URL, form email sẽ tự chuyển thành nút "Vào cửa hàng".',
							'laca'
						) }
						onChange={ ( val ) =>
							setAttributes( { shopUrl: val } )
						}
					/>
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				<div className="ed-wrap">
					<div className="shop-teaser__grid">
						<div className="shop-teaser__content">
							{ badge && (
								<p className="shop-teaser__badge ed-meta">
									{ badge }
								</p>
							) }
							<RichText
								tagName="h2"
								className="ed-h2"
								value={ title }
								onChange={ ( val ) =>
									setAttributes( { title: val } )
								}
								placeholder={ __(
									'Góc cửa hàng nhỏ của La Cà Dev',
									'laca'
								) }
								allowedFormats={ [] }
							/>
							<RichText
								tagName="p"
								className="shop-teaser__desc"
								value={ description }
								onChange={ ( val ) =>
									setAttributes( { description: val } )
								}
								placeholder={ __(
									'Theme WordPress tối giản, bộ block editorial và vài món đồ đi đường mình tự chọn. Để lại email để nhận tin ngày mở bán.',
									'laca'
								) }
								allowedFormats={ [] }
							/>
						</div>

						<div className="shop-teaser__action">
							{ shopUrl && shopUrl.trim() ? (
								<span className="ed-link">
									{ __( 'Vào cửa hàng', 'laca' ) }
								</span>
							) : (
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
											readOnly
										/>
										<span className="ed-btn ed-btn--primary ed-nl-form__submit">
											{ buttonText ||
												__( 'Nhận thông báo', 'laca' ) }
										</span>
									</div>
									{ note && (
										<p className="ed-nl-form__note ed-caption">
											{ note }
										</p>
									) }
								</div>
							) }
						</div>
					</div>
				</div>
			</section>
		</>
	);
}
