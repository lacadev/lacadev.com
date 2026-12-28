import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import {
	useBlockProps,
	InspectorControls,
	MediaUpload,
	MediaUploadCheck,
	RichText,
} from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	SelectControl,
	Button,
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
		beforeImageId = 0,
		beforeImageUrl = '',
		beforeLabel = '',
		afterImageId = 0,
		afterImageUrl = '',
		afterLabel = '',
		metrics = [],
		surface = 'default',
	} = attributes;

	const [ collapsedMap, setCollapsedMap ] = useState( {} );
	const [ pos, setPos ] = useState( 50 );

	const blockProps = useBlockProps( {
		className: `ed-section${ getSurfaceClass(
			surface
		) } block-before-after`,
	} );

	const toggleMetric = ( index ) => {
		setCollapsedMap( ( prev ) => ( {
			...prev,
			[ index ]: ! prev[ index ],
		} ) );
	};

	const updateMetric = ( index, field, val ) => {
		setAttributes( {
			metrics: metrics.map( ( m, idx ) =>
				idx === index ? { ...m, [ field ]: val } : m
			),
		} );
	};

	const addMetric = () => {
		setAttributes( {
			metrics: [
				...metrics,
				{ name: '', before: '', after: '', unit: '' },
			],
		} );
	};

	const removeMetric = ( index ) => {
		setAttributes( {
			metrics: metrics.filter( ( _, i ) => i !== index ),
		} );
		setCollapsedMap( {} );
	};

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Ảnh Trước / Sau', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Nhãn ảnh trước', 'laca' ) }
						value={ beforeLabel }
						placeholder={ __( 'Trước', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { beforeLabel: val } )
						}
					/>
					<MediaUploadCheck>
						<MediaUpload
							onSelect={ ( media ) =>
								setAttributes( {
									beforeImageId: media.id,
									beforeImageUrl: media.url,
								} )
							}
							allowedTypes={ [ 'image' ] }
							value={ beforeImageId }
							render={ ( { open } ) => (
								<Button
									variant="secondary"
									onClick={ open }
									style={ { marginBottom: '12px' } }
								>
									{ beforeImageUrl
										? __( 'Đổi ảnh trước', 'laca' )
										: __( 'Chọn ảnh trước', 'laca' ) }
								</Button>
							) }
						/>
					</MediaUploadCheck>

					<TextControl
						label={ __( 'Nhãn ảnh sau', 'laca' ) }
						value={ afterLabel }
						placeholder={ __( 'Sau', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { afterLabel: val } )
						}
					/>
					<MediaUploadCheck>
						<MediaUpload
							onSelect={ ( media ) =>
								setAttributes( {
									afterImageId: media.id,
									afterImageUrl: media.url,
								} )
							}
							allowedTypes={ [ 'image' ] }
							value={ afterImageId }
							render={ ( { open } ) => (
								<Button variant="secondary" onClick={ open }>
									{ afterImageUrl
										? __( 'Đổi ảnh sau', 'laca' )
										: __( 'Chọn ảnh sau', 'laca' ) }
								</Button>
							) }
						/>
					</MediaUploadCheck>
				</PanelBody>

				<PanelBody
					title={ __( 'Chỉ số so sánh (tuỳ chọn)', 'laca' ) }
					initialOpen={ false }
				>
					{ metrics.map( ( m, idx ) => {
						const isOpen = ! collapsedMap[ idx ];
						const prefix = sprintf(
							/* translators: %d: item number in repeater */
							__( 'Mục %d', 'laca' ),
							idx + 1
						);
						return (
							<div key={ idx } className="ed-repeater-card">
								<div className="ed-repeater-card__head">
									<Button
										variant="tertiary"
										className="ed-repeater-card__toggle"
										onClick={ () => toggleMetric( idx ) }
										aria-expanded={ isOpen }
									>
										<span>
											{ m.name
												? `${ prefix } — ${ m.name }`
												: prefix }
										</span>
										<span>{ isOpen ? '▾' : '▸' }</span>
									</Button>
								</div>
								{ isOpen && (
									<div className="ed-repeater-card__body">
										<TextControl
											label={ __( 'Tên chỉ số', 'laca' ) }
											value={ m.name || '' }
											placeholder="PageSpeed"
											onChange={ ( v ) =>
												updateMetric( idx, 'name', v )
											}
										/>
										<TextControl
											label={ __( 'Trước', 'laca' ) }
											value={ m.before || '' }
											placeholder="42"
											onChange={ ( v ) =>
												updateMetric( idx, 'before', v )
											}
										/>
										<TextControl
											label={ __( 'Sau', 'laca' ) }
											value={ m.after || '' }
											placeholder="96"
											onChange={ ( v ) =>
												updateMetric( idx, 'after', v )
											}
										/>
										<TextControl
											label={ __( 'Đơn vị', 'laca' ) }
											value={ m.unit || '' }
											placeholder="/100"
											onChange={ ( v ) =>
												updateMetric( idx, 'unit', v )
											}
										/>
										<Button
											size="small"
											isDestructive
											onClick={ () =>
												removeMetric( idx )
											}
										>
											{ __( 'Xoá chỉ số', 'laca' ) }
										</Button>
									</div>
								) }
							</div>
						);
					} ) }
					<Button
						variant="secondary"
						onClick={ addMetric }
						style={ { width: '100%', justifyContent: 'center' } }
					>
						{ __( '+ Thêm chỉ số', 'laca' ) }
					</Button>
				</PanelBody>

				<PanelBody
					title={ __( 'Giao diện', 'laca' ) }
					initialOpen={ false }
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
					<div className="before-after__head">
						<RichText
							tagName="p"
							className="ed-eyebrow"
							value={ eyebrow }
							onChange={ ( v ) =>
								setAttributes( { eyebrow: v } )
							}
							placeholder={ __( 'So sánh trực quan', 'laca' ) }
							allowedFormats={ [] }
						/>
						<RichText
							tagName="h2"
							className="ed-h2"
							value={ title }
							onChange={ ( v ) => setAttributes( { title: v } ) }
							placeholder={ __( 'Trước và sau', 'laca' ) }
							allowedFormats={ [] }
						/>
					</div>

					{ ! beforeImageUrl || ! afterImageUrl ? (
						<div className="ed-editor-notice">
							{ __(
								'Chọn đủ ảnh Trước và ảnh Sau trong thanh cài đặt bên phải để xem thanh kéo so sánh.',
								'laca'
							) }
						</div>
					) : (
						<div
							className="before-after__stage"
							style={ { '--ba-pos': `${ pos }%` } }
						>
							<img
								className="before-after__img before-after__img--after"
								src={ afterImageUrl }
								alt={ afterLabel || __( 'Sau', 'laca' ) }
							/>
							<div className="before-after__clip">
								<img
									className="before-after__img before-after__img--before"
									src={ beforeImageUrl }
									alt={ beforeLabel || __( 'Trước', 'laca' ) }
								/>
							</div>
							<input
								type="range"
								min="0"
								max="100"
								value={ pos }
								className="before-after__range"
								aria-label={ __(
									'Kéo để so sánh ảnh trước và sau',
									'laca'
								) }
								onChange={ ( e ) =>
									setPos( Number( e.target.value ) )
								}
							/>
						</div>
					) }
				</div>
			</section>
		</>
	);
}
