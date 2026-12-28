import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	RichText,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	RangeControl,
	TextControl,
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
		note = '',
		surface = 'default',
		extraPagePrice = 1,
		multilingualMultiplier = 1.25,
		rushMultiplier = 1.3,
		brandingMin = 8,
		brandingMax = 15,
	} = attributes;

	const blockProps = useBlockProps( {
		className: `ed-section${ getSurfaceClass(
			surface
		) } block-quote-calculator`,
	} );

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Hệ số & đơn giá (triệu VND)', 'laca' ) }
					initialOpen={ true }
				>
					<RangeControl
						label={ __( 'Đơn giá mỗi trang thêm (triệu)', 'laca' ) }
						value={ extraPagePrice }
						min={ 0.5 }
						max={ 5 }
						step={ 0.5 }
						onChange={ ( val ) =>
							setAttributes( { extraPagePrice: val } )
						}
					/>
					<RangeControl
						label={ __( 'Hệ số đa ngôn ngữ', 'laca' ) }
						value={ multilingualMultiplier }
						min={ 1.1 }
						max={ 1.8 }
						step={ 0.05 }
						onChange={ ( val ) =>
							setAttributes( { multilingualMultiplier: val } )
						}
					/>
					<RangeControl
						label={ __( 'Hệ số tiến độ gấp', 'laca' ) }
						value={ rushMultiplier }
						min={ 1.1 }
						max={ 1.8 }
						step={ 0.05 }
						onChange={ ( val ) =>
							setAttributes( { rushMultiplier: val } )
						}
					/>
					<RangeControl
						label={ __(
							'Gói nhận diện tối thiểu (triệu)',
							'laca'
						) }
						value={ brandingMin }
						min={ 4 }
						max={ 30 }
						step={ 1 }
						onChange={ ( val ) =>
							setAttributes( { brandingMin: val } )
						}
					/>
					<RangeControl
						label={ __( 'Gói nhận diện tối đa (triệu)', 'laca' ) }
						value={ brandingMax }
						min={ 8 }
						max={ 40 }
						step={ 1 }
						onChange={ ( val ) =>
							setAttributes( { brandingMax: val } )
						}
					/>
					<TextControl
						label={ __( 'Ghi chú cuối bảng tính', 'laca' ) }
						value={ note }
						placeholder={ __(
							'Giá tham khảo, báo giá chính thức sau khi trao đổi.',
							'laca'
						) }
						onChange={ ( val ) => setAttributes( { note: val } ) }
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
					<div className="quote-calc__head">
						<RichText
							tagName="p"
							className="quote-calc__eyebrow ed-eyebrow"
							value={ eyebrow }
							onChange={ ( val ) =>
								setAttributes( { eyebrow: val } )
							}
							placeholder={ __( 'Ước tính nhanh', 'laca' ) }
							allowedFormats={ [] }
						/>
						<RichText
							tagName="h2"
							className="ed-h2 quote-calc__title"
							value={ title }
							onChange={ ( val ) =>
								setAttributes( { title: val } )
							}
							placeholder={ __(
								'Tính khoảng chi phí dự án',
								'laca'
							) }
							allowedFormats={ [] }
						/>
						<RichText
							tagName="p"
							className="quote-calc__lead ed-lead"
							value={ lead }
							onChange={ ( val ) =>
								setAttributes( { lead: val } )
							}
							placeholder={ __(
								'Chọn nhu cầu để xem khoảng chi phí ước tính ngay lập tức.',
								'laca'
							) }
							allowedFormats={ [] }
						/>
					</div>

					<div className="ed-editor-notice">
						{ __(
							'Bảng tính giá tương tác sẽ hiển thị ngoài trang với cấu hình đơn giá và hệ số ở thanh cài đặt bên phải.',
							'laca'
						) }
					</div>
				</div>
			</section>
		</>
	);
}
