import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	RichText,
	useBlockEditContext,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	ToggleControl,
	TextControl,
	Button,
} from '@wordpress/components';
import previewImage from './preview.png';

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		variant = 'default',
		showBreadcrumb = true,
		title,
		titleItalic,
		lead,
		anchors = [],
		tabs = [],
	} = attributes;

	const blockProps = useBlockProps( {
		className: `ed-section block-page-intro block-page-intro--${ variant }`,
	} );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Mở đầu trang', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const updateList = ( attrKey, list, index, field, value ) => {
		const next = [ ...list ];
		next[ index ] = { ...next[ index ], [ field ]: value };
		setAttributes( { [ attrKey ]: next } );
	};

	const addAnchor = () => {
		setAttributes( {
			anchors: [ ...anchors, { label: '', href: '#' } ],
		} );
	};

	const removeAnchor = ( index ) => {
		setAttributes( {
			anchors: anchors.filter( ( _, i ) => i !== index ),
		} );
	};

	const addTab = () => {
		setAttributes( {
			tabs: [
				...tabs,
				{ label: '', href: '/', active: tabs.length === 0 },
			],
		} );
	};

	const removeTab = ( index ) => {
		setAttributes( {
			tabs: tabs.filter( ( _, i ) => i !== index ),
		} );
	};

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Cài đặt Page Intro', 'laca' ) }
					initialOpen={ true }
				>
					<SelectControl
						label={ __( 'Biến thể hiển thị', 'laca' ) }
						value={ variant }
						options={ [
							{
								label: __( 'Mặc định (H1 + Chip neo)', 'laca' ),
								value: 'default',
							},
							{
								label: __(
									'Journal Tabs (2 tab cuốn sổ)',
									'laca'
								),
								value: 'journal-tabs',
							},
						] }
						onChange={ ( val ) =>
							setAttributes( { variant: val } )
						}
					/>
					<ToggleControl
						label={ __( 'Hiển thị Breadcrumb', 'laca' ) }
						checked={ showBreadcrumb }
						onChange={ ( val ) =>
							setAttributes( { showBreadcrumb: val } )
						}
					/>
				</PanelBody>

				{ variant === 'default' && (
					<PanelBody
						title={ __( 'Chip neo mục (Anchors)', 'laca' ) }
						initialOpen={ true }
					>
						<p className="page-intro-inspector-hint">
							{ __(
								'Hiển thị hàng chip neo giúp nhảy nhanh tới các mục trên trang.',
								'laca'
							) }
						</p>
						{ anchors.map( ( anchor, index ) => (
							<div
								key={ index }
								className="page-intro-inspector-card"
							>
								<TextControl
									label={ __( 'Nhãn chip', 'laca' ) }
									value={ anchor.label || '' }
									placeholder={ __( 'Tối ưu SEO', 'laca' ) }
									onChange={ ( val ) =>
										updateList(
											'anchors',
											anchors,
											index,
											'label',
											val
										)
									}
								/>
								<TextControl
									label={ __( 'Đường dẫn neo', 'laca' ) }
									value={ anchor.href || '' }
									placeholder="#seo"
									help={ __(
										'Khớp với anchorId của khối Dịch vụ chi tiết, ví dụ: #seo, #wp, #design.',
										'laca'
									) }
									onChange={ ( val ) =>
										updateList(
											'anchors',
											anchors,
											index,
											'href',
											val
										)
									}
								/>
								<Button
									size="small"
									variant="link"
									isDestructive
									onClick={ () => removeAnchor( index ) }
								>
									{ __( 'Xóa chip', 'laca' ) }
								</Button>
							</div>
						) ) }
						<Button
							variant="secondary"
							onClick={ addAnchor }
							style={ {
								width: '100%',
								justifyContent: 'center',
							} }
						>
							{ __( '+ Thêm chip neo', 'laca' ) }
						</Button>
					</PanelBody>
				) }

				{ variant === 'journal-tabs' && (
					<PanelBody
						title={ __( 'Tab sổ ghi chép', 'laca' ) }
						initialOpen={ true }
					>
						{ tabs.map( ( tab, index ) => (
							<div
								key={ index }
								className="page-intro-inspector-card"
							>
								<TextControl
									label={ __( 'Tên tab', 'laca' ) }
									value={ tab.label || '' }
									placeholder={ __(
										'Ghi chép nghề',
										'laca'
									) }
									onChange={ ( val ) =>
										updateList(
											'tabs',
											tabs,
											index,
											'label',
											val
										)
									}
								/>
								<TextControl
									label={ __( 'Đường dẫn tab', 'laca' ) }
									value={ tab.href || '' }
									placeholder="/category/ghi-chep-nghe/"
									onChange={ ( val ) =>
										updateList(
											'tabs',
											tabs,
											index,
											'href',
											val
										)
									}
								/>
								<ToggleControl
									label={ __( 'Đang chọn (Active)', 'laca' ) }
									checked={ Boolean( tab.active ) }
									onChange={ ( val ) =>
										updateList(
											'tabs',
											tabs,
											index,
											'active',
											val
										)
									}
								/>
								<Button
									size="small"
									variant="link"
									isDestructive
									onClick={ () => removeTab( index ) }
								>
									{ __( 'Xóa tab', 'laca' ) }
								</Button>
							</div>
						) ) }
						<Button
							variant="secondary"
							onClick={ addTab }
							style={ {
								width: '100%',
								justifyContent: 'center',
							} }
						>
							{ __( '+ Thêm tab', 'laca' ) }
						</Button>
					</PanelBody>
				) }
			</InspectorControls>

			<section { ...blockProps }>
				<div className="ed-wrap">
					{ showBreadcrumb && (
						<div className="page-intro__breadcrumb ed-meta">
							<span>{ __( 'Trang chủ', 'laca' ) }</span>
							<span aria-hidden="true"> / </span>
							<span>{ title || __( 'Dịch vụ', 'laca' ) }</span>
						</div>
					) }

					{ variant === 'journal-tabs' ? (
						<div className="page-intro__tabs">
							{ ( tabs.length > 0
								? tabs
								: [
										{
											label: __(
												'Ghi chép nghề',
												'laca'
											),
											active: true,
										},
										{
											label: __( 'Hành trình', 'laca' ),
											active: false,
										},
								  ]
							).map( ( tab, idx ) => (
								<span
									key={ idx }
									className={
										tab.active
											? 'page-intro__tab page-intro__tab--active'
											: 'page-intro__tab'
									}
								>
									{ tab.label ||
										__( 'Tab', 'laca' ) +
											' #' +
											( idx + 1 ) }
								</span>
							) ) }
						</div>
					) : (
						<h1 className="page-intro__title">
							<RichText
								tagName="span"
								className="page-intro__title-main"
								value={ title }
								onChange={ ( val ) =>
									setAttributes( { title: val } )
								}
								placeholder={ __( 'Dịch vụ', 'laca' ) }
								allowedFormats={ [] }
							/>
							<RichText
								tagName="em"
								className="page-intro__title-italic"
								value={ titleItalic }
								onChange={ ( val ) =>
									setAttributes( { titleItalic: val } )
								}
								placeholder={ __(
									'Phần nhấn nghiêng (tùy chọn)…',
									'laca'
								) }
								allowedFormats={ [] }
							/>
						</h1>
					) }

					<RichText
						tagName="p"
						className="page-intro__lead"
						value={ lead }
						onChange={ ( val ) => setAttributes( { lead: val } ) }
						placeholder={ __(
							'Đoạn dẫn ngắn giới thiệu trang (tùy chọn)…',
							'laca'
						) }
						allowedFormats={ [ 'core/bold', 'core/italic' ] }
					/>
				</div>

				{ variant === 'default' && anchors.length > 0 && (
					<div className="page-intro__anchors-bar">
						<div className="ed-wrap">
							<div className="page-intro__anchors">
								{ anchors.map( ( anchor, idx ) => (
									<span key={ idx } className="ed-chip">
										{ anchor.label ||
											anchor.href ||
											'#' + ( idx + 1 ) }
									</span>
								) ) }
							</div>
						</div>
					</div>
				) }
			</section>
		</>
	);
}
