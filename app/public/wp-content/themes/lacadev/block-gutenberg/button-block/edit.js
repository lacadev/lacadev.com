import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	RichText,
	InspectorControls,
	URLInput,
	useBlockEditContext,
} from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	SelectControl,
	RangeControl,
	ToggleControl,
} from '@wordpress/components';
import previewImage from './preview.png';

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		text,
		url,
		style,
		alignment,
		marginTop,
		marginBottom,
		target,
		fullWidth,
	} = attributes;

	const blockProps = useBlockProps( {
		className: `block-button align-${ alignment }`,
		style: {
			marginTop: `${ marginTop }px`,
			marginBottom: `${ marginBottom }px`,
		},
	} );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước nút bấm', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const btnClassName = [
		'btn',
		`btn-${ style }`,
		fullWidth ? 'is-full-width' : '',
	]
		.filter( Boolean )
		.join( ' ' );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Cấu hình Button', 'laca' ) }>
					<TextControl
						label={ __( 'Nội dung nút', 'laca' ) }
						value={ text }
						onChange={ ( value ) =>
							setAttributes( { text: value } )
						}
					/>

					<div style={ { marginBottom: '15px' } }>
						<div
							style={ { display: 'block', marginBottom: '5px' } }
						>
							{ __( 'Liên kết (URL):', 'laca' ) }
						</div>
						<URLInput
							value={ url }
							onChange={ ( value ) =>
								setAttributes( { url: value } )
							}
						/>
					</div>

					<SelectControl
						label={ __( 'Kiểu dáng', 'laca' ) }
						value={ style }
						options={ [
							{
								label: __( 'Tiêu chuẩn (Primary)', 'laca' ),
								value: 'primary',
							},
							{
								label: __( 'Đường nét (Outline)', 'laca' ),
								value: 'outline',
							},
							{
								label: __( 'Tối giản (Minimal)', 'laca' ),
								value: 'minimal',
							},
							{
								label: __( 'Gương thần (Glass)', 'laca' ),
								value: 'glass',
							},
							{
								label: __( 'Gạch chân (Text only)', 'laca' ),
								value: 'text-only',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { style: value } )
						}
					/>

					<SelectControl
						label={ __( 'Căn lề', 'laca' ) }
						value={ alignment }
						options={ [
							{ label: __( 'Trái', 'laca' ), value: 'left' },
							{ label: __( 'Giữa', 'laca' ), value: 'center' },
							{ label: __( 'Phải', 'laca' ), value: 'right' },
						] }
						onChange={ ( value ) =>
							setAttributes( { alignment: value } )
						}
					/>

					<SelectControl
						label={ __( 'Mở trong', 'laca' ) }
						value={ target }
						options={ [
							{
								label: __( 'Trang hiện tại (_self)', 'laca' ),
								value: '_self',
							},
							{
								label: __( 'Trang mới (_blank)', 'laca' ),
								value: '_blank',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { target: value } )
						}
					/>

					<ToggleControl
						label={ __( 'Độ rộng tối đa (Full width)', 'laca' ) }
						checked={ fullWidth }
						onChange={ ( value ) =>
							setAttributes( { fullWidth: value } )
						}
					/>

					<RangeControl
						label={ __( 'Khoảng cách trên (px)', 'laca' ) }
						value={ marginTop }
						onChange={ ( value ) =>
							setAttributes( { marginTop: value } )
						}
						min={ 0 }
						max={ 200 }
					/>

					<RangeControl
						label={ __( 'Khoảng cách dưới (px)', 'laca' ) }
						value={ marginBottom }
						onChange={ ( value ) =>
							setAttributes( { marginBottom: value } )
						}
						min={ 0 }
						max={ 200 }
					/>
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				<span className={ btnClassName }>
					{ style === 'minimal' && (
						<span className="btn-icon" aria-hidden="true">
							<svg
								viewBox="0 0 24 24"
								fill="none"
								stroke="currentColor"
								strokeWidth="2.5"
								strokeLinecap="round"
								strokeLinejoin="round"
							>
								<line x1="4" y1="20" x2="20" y2="4" />
								<polyline points="10 4 20 4 20 14" />
							</svg>
						</span>
					) }
					<RichText
						tagName="span"
						className="btn-text"
						value={ text }
						onChange={ ( value ) =>
							setAttributes( { text: value } )
						}
						placeholder={ __( 'Thêm tên nút…', 'laca' ) }
						allowedFormats={ [] }
					/>
				</span>
			</div>
		</>
	);
}
