import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	RichText,
	useBlockEditContext,
} from '@wordpress/block-editor';
import { PanelBody, TextControl, SelectControl } from '@wordpress/components';
import DisplayFontControl, {
	getDisplayFontStyle,
} from '../utils/display-font-control';
import previewImage from './preview.png';

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		title,
		titleAccent,
		titleFont = '',
		description,
		primaryText,
		primaryUrl,
		secondaryText,
		secondaryUrl,
		layout = 'stack',
	} = attributes;

	const blockProps = useBlockProps( {
		className: `ed-section block-cta-band block-cta-band--${ layout }`,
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
					alt={ __( 'Xem trước Dải CTA', 'laca' ) }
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
					title={ __( 'Bố cục & Liên kết', 'laca' ) }
					initialOpen={ true }
				>
					<SelectControl
						label={ __( 'Kiểu bố cục', 'laca' ) }
						value={ layout }
						options={ [
							{
								label: __( 'Xếp dọc (Trang chủ)', 'laca' ),
								value: 'stack',
							},
							{
								label: __(
									'Ngang 2 cột (Trang Dịch vụ)',
									'laca'
								),
								value: 'inline',
							},
						] }
						onChange={ ( val ) => setAttributes( { layout: val } ) }
					/>
					<TextControl
						label={ __( 'Chữ nút chính', 'laca' ) }
						value={ primaryText }
						placeholder={ __( 'Gửi yêu cầu', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { primaryText: val } )
						}
					/>
					<TextControl
						label={ __( 'Đường dẫn nút chính', 'laca' ) }
						value={ primaryUrl }
						placeholder="/lien-he/"
						onChange={ ( val ) =>
							setAttributes( { primaryUrl: val } )
						}
					/>
					<TextControl
						label={ __( 'Chữ nút phụ (tùy chọn)', 'laca' ) }
						value={ secondaryText }
						placeholder={ __( 'Xem các dự án đã làm', 'laca' ) }
						help={ __( 'Để trống sẽ ẩn nút phụ.', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { secondaryText: val } )
						}
					/>
					<TextControl
						label={ __( 'Đường dẫn nút phụ', 'laca' ) }
						value={ secondaryUrl }
						placeholder="/templates/"
						onChange={ ( val ) =>
							setAttributes( { secondaryUrl: val } )
						}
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
			</InspectorControls>

			<section { ...blockProps }>
				<div className="ed-wrap">
					<div className="cta-band__inner">
						<div className="cta-band__content">
							<h2
								className="cta-band__title"
								style={ titleStyle }
							>
								<RichText
									tagName="span"
									value={ title }
									onChange={ ( val ) =>
										setAttributes( { title: val } )
									}
									placeholder={ __(
										'Có dự án cần làm?',
										'laca'
									) }
									allowedFormats={ [] }
								/>
								{ titleAccent && (
									<>
										{ ' ' }
										<RichText
											tagName="span"
											value={ titleAccent }
											onChange={ ( val ) =>
												setAttributes( {
													titleAccent: val,
												} )
											}
											allowedFormats={ [] }
										/>
									</>
								) }
							</h2>
							<RichText
								tagName="p"
								className="cta-band__desc"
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

						<div className="cta-band__actions">
							<span className="ed-btn ed-btn--primary">
								{ primaryText || __( 'Gửi yêu cầu', 'laca' ) }
							</span>
							{ secondaryText && (
								<span className="ed-btn ed-btn--secondary">
									{ secondaryText }
								</span>
							) }
						</div>
					</div>
				</div>
			</section>
		</>
	);
}
