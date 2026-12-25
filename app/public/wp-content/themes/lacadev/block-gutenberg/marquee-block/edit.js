import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import {
	useBlockProps,
	RichText,
	InspectorControls,
	useBlockEditContext,
} from '@wordpress/block-editor';
import { PanelBody, TextControl, Button } from '@wordpress/components';
import previewImage from './preview.png';

const stripHtml = ( value ) =>
	( value || '' )
		.replace( /<[^>]*>/g, '' )
		.replace( /\s+/g, ' ' )
		.trim();

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const { brands = [], className = '' } = attributes;
	const [ openIndex, setOpenIndex ] = useState( 0 );
	const isEditorial = className.includes( 'is-style-editorial' );
	const sepChar = isEditorial ? '✦' : '•';

	const blockProps = useBlockProps( { className: 'block-marquee' } );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Marquee', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const updateBrand = ( index, key, value ) => {
		const newBrands = [ ...brands ];
		newBrands[ index ] = { ...newBrands[ index ], [ key ]: value };
		setAttributes( { brands: newBrands } );
	};

	const addBrand = () => {
		const next = [ ...brands, { name: 'New Brand', url: '' } ];
		setAttributes( { brands: next } );
		setOpenIndex( next.length - 1 );
	};

	const removeBrand = ( index ) => {
		const next = brands.filter( ( _, i ) => i !== index );
		setAttributes( { brands: next } );
		if ( openIndex === index ) {
			setOpenIndex( -1 );
		} else if ( openIndex > index ) {
			setOpenIndex( openIndex - 1 );
		}
	};

	const moveBrand = ( index, direction ) => {
		const newBrands = [ ...brands ];
		const newIndex = direction === 'up' ? index - 1 : index + 1;
		if ( newIndex >= 0 && newIndex < newBrands.length ) {
			[ newBrands[ index ], newBrands[ newIndex ] ] = [
				newBrands[ newIndex ],
				newBrands[ index ],
			];
			setAttributes( { brands: newBrands } );
			setOpenIndex( newIndex );
		}
	};

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Cài đặt Marquee Brands', 'laca' ) }>
					{ brands.map( ( brand, index ) => {
						const isOpen = openIndex === index;
						const labelText = stripHtml( brand.name );
						const prefix = sprintf(
							/* translators: %d: item number (1-based) */
							__( 'Mục %d', 'laca' ),
							index + 1
						);
						const heading = labelText
							? `${ prefix } — ${ labelText }`
							: prefix;

						return (
							<div key={ index } className="ed-repeater-card">
								<div className="ed-repeater-card__head">
									<Button
										className="ed-repeater-card__toggle"
										onClick={ () =>
											setOpenIndex( isOpen ? -1 : index )
										}
										aria-expanded={ isOpen }
									>
										<span>{ heading }</span>
										<span aria-hidden="true">
											{ isOpen ? '▾' : '▸' }
										</span>
									</Button>
								</div>

								{ isOpen && (
									<div className="ed-repeater-card__body">
										<div className="ed-repeater-card__actions">
											<Button
												size="small"
												onClick={ () =>
													moveBrand( index, 'up' )
												}
												disabled={ index === 0 }
												icon="arrow-up-alt2"
												label={ __(
													'Di chuyển lên',
													'laca'
												) }
											/>
											<Button
												size="small"
												onClick={ () =>
													moveBrand( index, 'down' )
												}
												disabled={
													index === brands.length - 1
												}
												icon="arrow-down-alt2"
												label={ __(
													'Di chuyển xuống',
													'laca'
												) }
											/>
											<Button
												isDestructive
												size="small"
												onClick={ () =>
													removeBrand( index )
												}
												icon="no-alt"
												label={ __( 'Xóa', 'laca' ) }
											/>
										</div>
										<TextControl
											label={ __(
												'Tên thương hiệu',
												'laca'
											) }
											value={ brand.name }
											onChange={ ( val ) =>
												updateBrand(
													index,
													'name',
													val
												)
											}
										/>
										<TextControl
											label={ __(
												'URL (Tùy chọn)',
												'laca'
											) }
											value={ brand.url }
											onChange={ ( val ) =>
												updateBrand( index, 'url', val )
											}
										/>
									</div>
								) }
							</div>
						);
					} ) }
					<Button
						variant="primary"
						onClick={ addBrand }
						style={ { width: '100%', justifyContent: 'center' } }
					>
						{ __( 'Thêm thương hiệu', 'laca' ) }
					</Button>
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				{ brands.length === 0 ? (
					<div className="ed-editor-notice">
						{ __(
							'Chưa có mục nào. Thêm thương hiệu ở thanh cài đặt bên phải.',
							'laca'
						) }
					</div>
				) : (
					<div className="marquee-inner">
						{ brands.map( ( brand, index ) => (
							<span key={ index } className="marquee-item">
								<RichText
									tagName="span"
									value={ brand.name }
									onChange={ ( val ) =>
										updateBrand( index, 'name', val )
									}
									placeholder={ __(
										'Tên thương hiệu…',
										'laca'
									) }
									allowedFormats={ [] }
								/>
								<span
									className="marquee-sep"
									aria-hidden="true"
								>
									{ sepChar }
								</span>
							</span>
						) ) }
					</div>
				) }
			</div>
		</>
	);
}
