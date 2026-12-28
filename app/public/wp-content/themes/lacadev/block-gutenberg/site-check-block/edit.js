import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	RichText,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';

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
		lead = '',
		placeholder = '',
		buttonText = '',
		surface = 'default',
		showGuide = true,
	} = attributes;

	const blockProps = useBlockProps( {
		className: `ed-section${ getSurfaceClass( surface ) } block-site-check`,
	} );

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Cấu hình công cụ', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Chữ gợi ý ô nhập URL', 'laca' ) }
						value={ placeholder }
						placeholder="https://tenmien.com"
						onChange={ ( val ) =>
							setAttributes( { placeholder: val } )
						}
					/>
					<TextControl
						label={ __( 'Nhãn nút kiểm tra', 'laca' ) }
						value={ buttonText }
						placeholder={ __( 'Kiểm tra', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { buttonText: val } )
						}
					/>
					<ToggleControl
						label={ __(
							'Hiện mục "Công cụ kiểm tra những gì"',
							'laca'
						) }
						checked={ !! showGuide }
						onChange={ ( val ) =>
							setAttributes( { showGuide: val } )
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
					<div className="site-check__head">
						<RichText
							tagName="p"
							className="site-check__eyebrow ed-eyebrow"
							value={ eyebrow }
							onChange={ ( val ) =>
								setAttributes( { eyebrow: val } )
							}
							placeholder={ __( 'Công cụ miễn phí', 'laca' ) }
							allowedFormats={ [] }
						/>
						<RichText
							tagName="h2"
							className="ed-h2 site-check__title"
							value={ title }
							onChange={ ( val ) =>
								setAttributes( { title: val } )
							}
							placeholder={ __(
								'Kiểm tra nhanh sức khoẻ website',
								'laca'
							) }
							allowedFormats={ [] }
						/>
						<RichText
							tagName="p"
							className="site-check__lead ed-lead"
							value={ lead }
							onChange={ ( val ) =>
								setAttributes( { lead: val } )
							}
							placeholder={ __(
								'Nhập địa chỉ trang web để xem 13 tiêu chí SEO kỹ thuật, bảo mật và tốc độ.',
								'laca'
							) }
							allowedFormats={ [] }
						/>
					</div>

					<div className="site-check__form" aria-hidden="true">
						<input
							type="url"
							className="site-check__input"
							disabled
							placeholder={ placeholder || 'https://tenmien.com' }
						/>
						<button
							type="button"
							className="ed-btn ed-btn--primary"
							disabled
						>
							{ buttonText || __( 'Kiểm tra', 'laca' ) }
						</button>
					</div>
				</div>
			</section>
		</>
	);
}
