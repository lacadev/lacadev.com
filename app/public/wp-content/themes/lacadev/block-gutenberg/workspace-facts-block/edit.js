import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	RichText,
} from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	TextareaControl,
	SelectControl,
	RangeControl,
} from '@wordpress/components';

export default function Edit( { attributes, setAttributes } ) {
	const {
		placeName = '',
		address = '',
		mapUrl = '',
		wifiMbps = '',
		powerOutlets = 'many',
		noiseLevel = '',
		drinkPrice = '',
		openHours = '',
		rating = 4,
		notes = '',
	} = attributes;

	const blockProps = useBlockProps( { className: 'block-workspace-facts' } );

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Thông số làm việc', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Tên chỗ', 'laca' ) }
						value={ placeName }
						onChange={ ( v ) => setAttributes( { placeName: v } ) }
					/>
					<TextControl
						label={ __( 'Địa chỉ', 'laca' ) }
						value={ address }
						onChange={ ( v ) => setAttributes( { address: v } ) }
					/>
					<TextControl
						label={ __( 'Link bản đồ (Google Maps)', 'laca' ) }
						value={ mapUrl }
						onChange={ ( v ) => setAttributes( { mapUrl: v } ) }
					/>
					<TextControl
						label={ __( 'Tốc độ Wifi (Mbps)', 'laca' ) }
						value={ wifiMbps }
						placeholder="85 Mbps"
						onChange={ ( v ) => setAttributes( { wifiMbps: v } ) }
					/>
					<SelectControl
						label={ __( 'Ổ cắm điện', 'laca' ) }
						value={ powerOutlets }
						options={ [
							{ label: __( 'Nhiều', 'laca' ), value: 'many' },
							{ label: __( 'Ít', 'laca' ), value: 'few' },
							{ label: __( 'Không có', 'laca' ), value: 'none' },
						] }
						onChange={ ( v ) =>
							setAttributes( { powerOutlets: v } )
						}
					/>
					<TextControl
						label={ __( 'Độ ồn', 'laca' ) }
						value={ noiseLevel }
						placeholder={ __( 'Yên tĩnh / Nhạc nhẹ', 'laca' ) }
						onChange={ ( v ) => setAttributes( { noiseLevel: v } ) }
					/>
					<TextControl
						label={ __( 'Giá đồ uống', 'laca' ) }
						value={ drinkPrice }
						placeholder="45.000 – 65.000 đ"
						onChange={ ( v ) => setAttributes( { drinkPrice: v } ) }
					/>
					<TextControl
						label={ __( 'Giờ mở cửa', 'laca' ) }
						value={ openHours }
						placeholder="07:30 – 22:00"
						onChange={ ( v ) => setAttributes( { openHours: v } ) }
					/>
					<RangeControl
						label={ __( 'Điểm làm việc (1–5)', 'laca' ) }
						value={ rating }
						min={ 1 }
						max={ 5 }
						onChange={ ( v ) => setAttributes( { rating: v } ) }
					/>
					<TextareaControl
						label={ __( 'Ghi chú', 'laca' ) }
						value={ notes }
						rows={ 3 }
						onChange={ ( v ) => setAttributes( { notes: v } ) }
					/>
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				<RichText
					tagName="h3"
					className="ed-h3 workspace-facts__title"
					value={ placeName }
					onChange={ ( v ) => setAttributes( { placeName: v } ) }
					placeholder={ __(
						'Tên quán / không gian làm việc',
						'laca'
					) }
					allowedFormats={ [] }
				/>
				<p className="ed-caption">
					{ `${ address || '—' } · Wifi: ${
						wifiMbps || '—'
					} · ${ rating }/5` }
				</p>
			</section>
		</>
	);
}
