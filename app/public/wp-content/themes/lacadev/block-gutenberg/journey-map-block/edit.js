import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	RichText,
} from '@wordpress/block-editor';
import {
	PanelBody,
	RangeControl,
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
		surface = 'default',
		calloutImages = 3,
		showOldMap = true,
		defaultMap = 'new',
		pinnedMode = 'auto',
		pinnedPerProvince = 1,
		pinnedMax = 12,
		showPinnedToggle = true,
		compact = false,
		moreText = '',
		moreUrl = '',
	} = attributes;

	const blockProps = useBlockProps( {
		className: `ed-section${ getSurfaceClass(
			surface
		) } block-journey-map`,
	} );

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Nội dung', 'laca' ) }
					initialOpen={ true }
				>
					<RangeControl
						label={ __( 'Số ảnh hiện khi rê vào tỉnh', 'laca' ) }
						value={ calloutImages }
						onChange={ ( val ) =>
							setAttributes( {
								calloutImages: Math.max(
									1,
									Math.min( 6, Number( val ) || 3 )
								),
							} )
						}
						min={ 1 }
						max={ 6 }
					/>
					<SelectControl
						label={ __( 'Ảnh ghim quanh bản đồ', 'laca' ) }
						value={ pinnedMode }
						options={ [
							{
								label: __(
									'Tự động (máy tính bật, điện thoại tắt)',
									'laca'
								),
								value: 'auto',
							},
							{
								label: __( 'Luôn bật', 'laca' ),
								value: 'on',
							},
							{
								label: __( 'Luôn tắt', 'laca' ),
								value: 'off',
							},
						] }
						onChange={ ( val ) =>
							setAttributes( {
								pinnedMode: [ 'auto', 'on', 'off' ].includes(
									val
								)
									? val
									: 'auto',
							} )
						}
					/>
					<RangeControl
						label={ __( 'Số ảnh ghim mỗi tỉnh', 'laca' ) }
						value={ pinnedPerProvince }
						onChange={ ( val ) =>
							setAttributes( {
								pinnedPerProvince: Math.max(
									1,
									Math.min( 2, Number( val ) || 1 )
								),
							} )
						}
						min={ 1 }
						max={ 2 }
					/>
					<RangeControl
						label={ __( 'Tối đa ảnh ghim', 'laca' ) }
						value={ pinnedMax }
						onChange={ ( val ) =>
							setAttributes( {
								pinnedMax: Math.max(
									4,
									Math.min( 16, Number( val ) || 12 )
								),
							} )
						}
						min={ 4 }
						max={ 16 }
					/>
					<ToggleControl
						label={ __(
							'Hiện nút Ẩn/Hiện ảnh cho người xem',
							'laca'
						) }
						checked={ !! showPinnedToggle }
						onChange={ ( val ) =>
							setAttributes( { showPinnedToggle: !! val } )
						}
					/>
					<ToggleControl
						label={ __(
							'Chế độ gọn (dùng trên trang chủ)',
							'laca'
						) }
						checked={ !! compact }
						help={ __(
							'Giới hạn chiều cao bản đồ và ẩn danh sách tỉnh bên dưới.',
							'laca'
						) }
						onChange={ ( val ) =>
							setAttributes( { compact: !! val } )
						}
					/>
					<TextControl
						label={ __( 'Chữ liên kết xem đầy đủ', 'laca' ) }
						value={ moreText }
						placeholder={ __( 'Xem cả bản đồ →', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { moreText: val } )
						}
					/>
					<TextControl
						label={ __( 'Đường dẫn xem đầy đủ', 'laca' ) }
						value={ moreUrl }
						placeholder="/ban-do-hanh-trinh/"
						onChange={ ( val ) =>
							setAttributes( { moreUrl: val } )
						}
					/>
					<ToggleControl
						label={ __(
							'Hiện tab bản đồ 63 tỉnh (trước 7/2025)',
							'laca'
						) }
						checked={ !! showOldMap }
						onChange={ ( val ) =>
							setAttributes( { showOldMap: !! val } )
						}
					/>
					{ showOldMap && (
						<SelectControl
							label={ __( 'Bản đồ mở mặc định', 'laca' ) }
							value={ defaultMap }
							options={ [
								{
									label: __(
										'34 tỉnh, thành (từ 7/2025)',
										'laca'
									),
									value: 'new',
								},
								{
									label: __(
										'63 tỉnh, thành (trước 7/2025)',
										'laca'
									),
									value: 'old',
								},
							] }
							onChange={ ( val ) =>
								setAttributes( {
									defaultMap: val === 'old' ? 'old' : 'new',
								} )
							}
						/>
					) }
				</PanelBody>
				<PanelBody
					title={ __( 'Giao diện', 'laca' ) }
					initialOpen={ true }
				>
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
					<div className="journey-map__head">
						<RichText
							tagName="p"
							className="ed-eyebrow"
							value={ eyebrow }
							onChange={ ( v ) =>
								setAttributes( { eyebrow: v } )
							}
							placeholder={ __( 'Bản đồ hành trình', 'laca' ) }
							allowedFormats={ [] }
						/>
						<RichText
							tagName="h2"
							className="ed-h2"
							value={ title }
							onChange={ ( v ) => setAttributes( { title: v } ) }
							placeholder={ __(
								'Những nơi mình đã đi qua',
								'laca'
							) }
							allowedFormats={ [] }
						/>
						<RichText
							tagName="p"
							className="ed-lead"
							value={ lead }
							onChange={ ( v ) => setAttributes( { lead: v } ) }
							placeholder={ __(
								'Dữ liệu tự động gom từ trường Tỉnh/thành của các bài Hành trình.',
								'laca'
							) }
							allowedFormats={ [] }
						/>
					</div>
					<div className="ed-editor-notice">
						{ showOldMap
							? __(
									'Bản đồ Việt Nam 2 tab (34 tỉnh từ 7/2025 và 63 tỉnh trước 7/2025) cùng Hoàng Sa, Trường Sa và danh sách chuyến đi sẽ hiển thị ngoài trang.',
									'laca'
							  )
							: __(
									'Bản đồ Việt Nam 34 tỉnh/thành cùng Hoàng Sa, Trường Sa và danh sách chuyến đi sẽ hiển thị ngoài trang.',
									'laca'
							  ) }
					</div>
				</div>
			</section>
		</>
	);
}
