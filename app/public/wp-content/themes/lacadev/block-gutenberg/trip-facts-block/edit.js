import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	useBlockEditContext,
} from '@wordpress/block-editor';
import { PanelBody, CheckboxControl, Notice } from '@wordpress/components';
import previewImage from './preview.png';

const ALL_FIELDS = [
	{ key: 'location', label: __( 'Địa điểm', 'laca' ) },
	{ key: 'route', label: __( 'Cung đường', 'laca' ) },
	{ key: 'days', label: __( 'Thời gian', 'laca' ) },
	{ key: 'distance', label: __( 'Quãng đường', 'laca' ) },
	{ key: 'vehicle', label: __( 'Phương tiện', 'laca' ) },
	{ key: 'cost', label: __( 'Chi phí ước tính', 'laca' ) },
	{ key: 'season', label: __( 'Mùa đi đẹp nhất', 'laca' ) },
];

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const { hiddenFields = [] } = attributes;

	const blockProps = useBlockProps( {
		className: 'block-trip-facts',
	} );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Thông tin chuyến đi', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const toggleHidden = ( key ) => {
		const next = hiddenFields.includes( key )
			? hiddenFields.filter( ( item ) => item !== key )
			: [ ...hiddenFields, key ];
		setAttributes( { hiddenFields: next } );
	};

	const visibleFields = ALL_FIELDS.filter(
		( f ) => ! hiddenFields.includes( f.key )
	);

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Ẩn / hiện từng ô thông tin', 'laca' ) }
					initialOpen={ true }
				>
					<p className="trip-facts-inspector-hint">
						{ __(
							'Các trường để trống trong hộp "Thông tin chuyến đi" của bài viết sẽ tự động ẩn ngoài frontend.',
							'laca'
						) }
					</p>
					{ ALL_FIELDS.map( ( field ) => (
						<CheckboxControl
							key={ field.key }
							label={ __( 'Ẩn:', 'laca' ) + ' ' + field.label }
							checked={ hiddenFields.includes( field.key ) }
							onChange={ () => toggleHidden( field.key ) }
						/>
					) ) }
				</PanelBody>
			</InspectorControls>

			<section
				{ ...blockProps }
				aria-label={ __( 'Thông tin chuyến đi', 'laca' ) }
			>
				<Notice status="info" isDismissible={ false }>
					{ __(
						'Nhập "Thông tin chuyến đi" ở khung meta bên dưới/bên phải trình soạn thảo. Các ô có dữ liệu sẽ tự động hiển thị tại đây.',
						'laca'
					) }
				</Notice>

				{ visibleFields.length > 0 && (
					<dl className="trip-facts__grid">
						{ visibleFields.map( ( field ) => (
							<div key={ field.key } className="trip-facts__cell">
								<dt className="trip-facts__label ed-meta">
									{ field.label }
								</dt>
								<dd className="trip-facts__value">
									{ __( '(Tự động từ meta)', 'laca' ) }
								</dd>
							</div>
						) ) }
					</dl>
				) }
			</section>
		</>
	);
}
