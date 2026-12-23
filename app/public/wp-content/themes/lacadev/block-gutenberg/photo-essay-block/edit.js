import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	MediaUpload,
	MediaUploadCheck,
	useBlockEditContext,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	Button,
	Notice,
} from '@wordpress/components';
import previewImage from './preview.png';

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const { layout = 'wide-2tall', images = [] } = attributes;

	const blockProps = useBlockProps( {
		className: `block-photo-essay block-photo-essay--${ layout }`,
	} );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Phóng sự ảnh', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const onSelectImages = ( selected ) => {
		const list = Array.isArray( selected ) ? selected : [ selected ];
		const next = list
			.filter( ( m ) => m && m.id )
			.map( ( m ) => {
				const existing = images.find( ( img ) => img.id === m.id );
				return {
					id: m.id,
					url: m.url || existing?.url || '',
					caption:
						existing?.caption !== undefined
							? existing.caption
							: m.caption || '',
				};
			} );
		setAttributes( { images: next } );
	};

	const updateCaption = ( index, val ) => {
		const next = [ ...images ];
		next[ index ] = { ...next[ index ], caption: val };
		setAttributes( { images: next } );
	};

	const moveImage = ( index, direction ) => {
		const target = direction === 'up' ? index - 1 : index + 1;
		if ( target < 0 || target >= images.length ) {
			return;
		}
		const next = [ ...images ];
		[ next[ index ], next[ target ] ] = [ next[ target ], next[ index ] ];
		setAttributes( { images: next } );
	};

	const removeImage = ( index ) => {
		setAttributes( {
			images: images.filter( ( _, i ) => i !== index ),
		} );
	};

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Bố cục & Thư viện ảnh', 'laca' ) }
					initialOpen={ true }
				>
					<SelectControl
						label={ __( 'Kiểu bố cục', 'laca' ) }
						value={ layout }
						options={ [
							{
								label: __(
									'1 ngang 21:9 + 2 dọc 4:5 (wide-2tall)',
									'laca'
								),
								value: 'wide-2tall',
							},
							{
								label: __( 'Lưới 3 cột 4:5 (grid-3)', 'laca' ),
								value: 'grid-3',
							},
							{
								label: __(
									'1 ảnh ngang rộng 21:9 (single-wide)',
									'laca'
								),
								value: 'single-wide',
							},
						] }
						onChange={ ( val ) => setAttributes( { layout: val } ) }
					/>

					<MediaUploadCheck>
						<MediaUpload
							onSelect={ onSelectImages }
							allowedTypes={ [ 'image' ] }
							multiple={ layout !== 'single-wide' }
							gallery={ layout !== 'single-wide' }
							value={ images.map( ( img ) => img.id ) }
							render={ ( { open } ) => (
								<Button
									variant="primary"
									onClick={ open }
									style={ {
										width: '100%',
										justifyContent: 'center',
										marginBottom: '12px',
									} }
								>
									{ images.length > 0
										? __( 'Chọn lại / Thêm ảnh', 'laca' )
										: __( 'Chọn ảnh phóng sự', 'laca' ) }
								</Button>
							) }
						/>
					</MediaUploadCheck>

					{ images.map( ( img, index ) => (
						<div
							key={ img.id + '-' + index }
							className="photo-essay-inspector-item"
						>
							<div className="photo-essay-inspector-head">
								<strong>
									{ __( 'Ảnh', 'laca' ) } #{ index + 1 }
								</strong>
								<div>
									<Button
										size="small"
										icon="arrow-up-alt2"
										label={ __( 'Lên', 'laca' ) }
										disabled={ index === 0 }
										onClick={ () =>
											moveImage( index, 'up' )
										}
									/>
									<Button
										size="small"
										icon="arrow-down-alt2"
										label={ __( 'Xuống', 'laca' ) }
										disabled={ index === images.length - 1 }
										onClick={ () =>
											moveImage( index, 'down' )
										}
									/>
									<Button
										size="small"
										isDestructive
										icon="no-alt"
										label={ __( 'Gỡ ảnh', 'laca' ) }
										onClick={ () => removeImage( index ) }
									/>
								</div>
							</div>
							<TextControl
								label={ __( 'Chú thích (tùy chọn)', 'laca' ) }
								value={ img.caption || '' }
								placeholder={ __(
									'Nhập chú thích dưới ảnh…',
									'laca'
								) }
								onChange={ ( val ) =>
									updateCaption( index, val )
								}
							/>
						</div>
					) ) }
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				<div className="ed-wrap">
					{ images.length === 0 ? (
						<Notice status="info" isDismissible={ false }>
							{ __(
								'Chưa chọn ảnh nào. Mở cột cài đặt bên phải để chọn ảnh cho phóng sự.',
								'laca'
							) }
						</Notice>
					) : (
						<div className="photo-essay__grid">
							{ images.map( ( img, idx ) => {
								const isWide =
									layout === 'single-wide' ||
									( layout === 'wide-2tall' && idx === 0 );
								return (
									<figure
										key={ img.id + '-' + idx }
										className={ `photo-essay__figure${
											isWide
												? ' photo-essay__figure--wide'
												: ''
										}` }
									>
										<div
											className={ `ed-media ${
												isWide
													? 'photo-essay__media--21x9'
													: 'ed-media--4x5'
											}` }
										>
											{ img.url ? (
												<img
													src={ img.url }
													alt={ img.caption || '' }
												/>
											) : (
												<span>
													{ __( 'Ảnh', 'laca' ) } #
													{ idx + 1 }
												</span>
											) }
										</div>
										{ img.caption && (
											<figcaption className="photo-essay__caption ed-meta">
												{ img.caption }
											</figcaption>
										) }
									</figure>
								);
							} ) }
						</div>
					) }
				</div>
			</div>
		</>
	);
}
