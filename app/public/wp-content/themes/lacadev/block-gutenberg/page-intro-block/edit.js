import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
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
import { useSelect } from '@wordpress/data';
import DisplayFontControl, {
	getDisplayFontStyle,
} from '../utils/display-font-control';
import previewImage from './preview.png';

function stripHtml( value ) {
	return String( value || '' )
		.replace( /<[^>]*>/g, '' )
		.trim();
}

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		variant = 'default',
		showBreadcrumb = true,
		title,
		titleItalic,
		titleFont = '',
		lead,
		anchors = [],
		tabs = [],
	} = attributes;

	const [ openAnchor, setOpenAnchor ] = useState( 0 );
	const [ openTab, setOpenTab ] = useState( 0 );

	const blockProps = useBlockProps( {
		className: `ed-section block-page-intro block-page-intro--${ variant }`,
	} );
	const titleStyle = getDisplayFontStyle( titleFont );

	const postTitle = useSelect(
		( select ) =>
			select( 'core/editor' )?.getEditedPostAttribute?.( 'title' ) || '',
		[]
	);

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

	const resolvedTitle = ( title || '' ).trim() || ( postTitle || '' ).trim();

	const updateList = ( attrKey, list, index, field, value ) => {
		const next = [ ...list ];
		next[ index ] = { ...next[ index ], [ field ]: value };
		setAttributes( { [ attrKey ]: next } );
	};

	const moveListItem = ( attrKey, list, index, direction, setOpen ) => {
		const target = direction === 'up' ? index - 1 : index + 1;
		if ( target < 0 || target >= list.length ) {
			return;
		}
		const next = [ ...list ];
		[ next[ index ], next[ target ] ] = [ next[ target ], next[ index ] ];
		setAttributes( { [ attrKey ]: next } );
		setOpen( target );
	};

	const addAnchor = () => {
		const next = [ ...anchors, { label: '', href: '#' } ];
		setAttributes( { anchors: next } );
		setOpenAnchor( next.length - 1 );
	};

	const removeAnchor = ( index ) => {
		setAttributes( {
			anchors: anchors.filter( ( _, i ) => i !== index ),
		} );
		setOpenAnchor( Math.max( 0, index - 1 ) );
	};

	const addTab = () => {
		const next = [
			...tabs,
			{ label: '', href: '/', active: tabs.length === 0 },
		];
		setAttributes( { tabs: next } );
		setOpenTab( next.length - 1 );
	};

	const removeTab = ( index ) => {
		setAttributes( {
			tabs: tabs.filter( ( _, i ) => i !== index ),
		} );
		setOpenTab( Math.max( 0, index - 1 ) );
	};

	let hasActiveTab = false;
	let activeTabLabel = '';
	const validTabs = [];
	const sourceTabs =
		tabs.length > 0
			? tabs
			: [
					{ label: __( 'Ghi chép nghề', 'laca' ), active: true },
					{ label: __( 'Hành trình', 'laca' ), active: false },
			  ];

	sourceTabs.forEach( ( tab ) => {
		const label = ( tab?.label || '' ).trim();
		if ( ! label ) {
			return;
		}
		const active = Boolean( tab.active ) && ! hasActiveTab;
		if ( active ) {
			hasActiveTab = true;
			activeTabLabel = label;
		}
		validTabs.push( { label, active } );
	} );

	const isSubTermView =
		hasActiveTab &&
		resolvedTitle !== '' &&
		resolvedTitle.toLowerCase() !== activeTabLabel.toLowerCase();

	const validAnchors = anchors.filter(
		( item ) =>
			( item?.label || '' ).trim() !== '' &&
			( item?.href || '' ).trim() !== ''
	);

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
					<DisplayFontControl
						label={ __( 'Font tiêu đề', 'laca' ) }
						value={ titleFont }
						defaultLabel={ __( 'Mặc định', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { titleFont: val } )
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
						{ anchors.map( ( anchor, index ) => {
							const isOpen = openAnchor === index;
							const label = stripHtml( anchor.label );
							const prefix = sprintf(
								/* translators: %d: item number in repeater */
								__( 'Mục %d', 'laca' ),
								index + 1
							);
							return (
								<div key={ index } className="ed-repeater-card">
									<div className="ed-repeater-card__head">
										<Button
											variant="tertiary"
											className="ed-repeater-card__toggle"
											onClick={ () =>
												setOpenAnchor(
													isOpen ? -1 : index
												)
											}
											aria-expanded={ isOpen }
										>
											<span>
												{ label
													? `${ prefix } — ${ label }`
													: prefix }
											</span>
											<span>{ isOpen ? '▾' : '▸' }</span>
										</Button>
									</div>
									{ isOpen && (
										<div className="ed-repeater-card__body">
											<div className="ed-repeater-card__actions">
												<Button
													size="small"
													icon="arrow-up-alt2"
													label={ __(
														'Lên',
														'laca'
													) }
													disabled={ index === 0 }
													onClick={ () =>
														moveListItem(
															'anchors',
															anchors,
															index,
															'up',
															setOpenAnchor
														)
													}
												/>
												<Button
													size="small"
													icon="arrow-down-alt2"
													label={ __(
														'Xuống',
														'laca'
													) }
													disabled={
														index ===
														anchors.length - 1
													}
													onClick={ () =>
														moveListItem(
															'anchors',
															anchors,
															index,
															'down',
															setOpenAnchor
														)
													}
												/>
												<Button
													size="small"
													isDestructive
													icon="no-alt"
													label={ __(
														'Xóa chip',
														'laca'
													) }
													onClick={ () =>
														removeAnchor( index )
													}
												/>
											</div>
											<TextControl
												label={ __(
													'Nhãn chip',
													'laca'
												) }
												value={ anchor.label || '' }
												placeholder={ __(
													'Tối ưu SEO',
													'laca'
												) }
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
												label={ __(
													'Đường dẫn neo',
													'laca'
												) }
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
										</div>
									) }
								</div>
							);
						} ) }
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
						{ tabs.map( ( tab, index ) => {
							const isOpen = openTab === index;
							const label = stripHtml( tab.label );
							const prefix = sprintf(
								/* translators: %d: item number in repeater */
								__( 'Mục %d', 'laca' ),
								index + 1
							);
							return (
								<div key={ index } className="ed-repeater-card">
									<div className="ed-repeater-card__head">
										<Button
											variant="tertiary"
											className="ed-repeater-card__toggle"
											onClick={ () =>
												setOpenTab(
													isOpen ? -1 : index
												)
											}
											aria-expanded={ isOpen }
										>
											<span>
												{ label
													? `${ prefix } — ${ label }`
													: prefix }
											</span>
											<span>{ isOpen ? '▾' : '▸' }</span>
										</Button>
									</div>
									{ isOpen && (
										<div className="ed-repeater-card__body">
											<div className="ed-repeater-card__actions">
												<Button
													size="small"
													icon="arrow-up-alt2"
													label={ __(
														'Lên',
														'laca'
													) }
													disabled={ index === 0 }
													onClick={ () =>
														moveListItem(
															'tabs',
															tabs,
															index,
															'up',
															setOpenTab
														)
													}
												/>
												<Button
													size="small"
													icon="arrow-down-alt2"
													label={ __(
														'Xuống',
														'laca'
													) }
													disabled={
														index ===
														tabs.length - 1
													}
													onClick={ () =>
														moveListItem(
															'tabs',
															tabs,
															index,
															'down',
															setOpenTab
														)
													}
												/>
												<Button
													size="small"
													isDestructive
													icon="no-alt"
													label={ __(
														'Xóa tab',
														'laca'
													) }
													onClick={ () =>
														removeTab( index )
													}
												/>
											</div>
											<TextControl
												label={ __(
													'Tên tab',
													'laca'
												) }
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
												label={ __(
													'Đường dẫn tab',
													'laca'
												) }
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
												label={ __(
													'Đang chọn (Active)',
													'laca'
												) }
												checked={ Boolean(
													tab.active
												) }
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
										</div>
									) }
								</div>
							);
						} ) }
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
					{ showBreadcrumb && resolvedTitle && (
						<div className="page-intro__breadcrumb ed-meta">
							<nav
								className="laca-seo-breadcrumb rank-math-breadcrumb"
								aria-label={ __( 'Đường dẫn trang', 'laca' ) }
							>
								<p>
									<span>{ __( 'Trang chủ', 'laca' ) }</span>
									<span
										className="separator"
										aria-hidden="true"
									>
										/
									</span>
									<span className="last" aria-current="page">
										{ resolvedTitle }
									</span>
								</p>
							</nav>
						</div>
					) }

					{ variant === 'journal-tabs' && validTabs.length > 0 ? (
						<>
							{ isSubTermView && (
								<h1 className="screen-reader-text">
									{ sprintf(
										/* translators: 1: sub-category name, 2: notebook name */
										__( '%1$s — %2$s', 'laca' ),
										resolvedTitle,
										activeTabLabel
									) }
								</h1>
							) }
							{ ! isSubTermView &&
								! hasActiveTab &&
								resolvedTitle && (
									<h1
										className="page-intro__title"
										style={ titleStyle }
									>
										<span className="page-intro__title-main">
											{ resolvedTitle }
										</span>
									</h1>
								) }
							<nav
								className="page-intro__tabs"
								aria-label={ __(
									'Chuyển cuốn sổ ghi chép',
									'laca'
								) }
							>
								{ validTabs.map( ( tab, idx ) =>
									tab.active && ! isSubTermView ? (
										<h1
											key={ idx }
											className="page-intro__tab page-intro__tab--active"
										>
											{ tab.label }
										</h1>
									) : (
										<span
											key={ idx }
											className={
												tab.active
													? 'page-intro__tab page-intro__tab--active'
													: 'page-intro__tab'
											}
										>
											{ tab.label }
										</span>
									)
								) }
							</nav>
						</>
					) : (
						<h1 className="page-intro__title" style={ titleStyle }>
							<RichText
								tagName="span"
								className="page-intro__title-main"
								value={ title }
								onChange={ ( val ) =>
									setAttributes( { title: val } )
								}
								placeholder={
									postTitle || __( 'Dịch vụ', 'laca' )
								}
								allowedFormats={ [] }
							/>
							{ titleItalic && (
								<>
									{ ' ' }
									<RichText
										tagName="em"
										className="page-intro__title-italic"
										value={ titleItalic }
										onChange={ ( val ) =>
											setAttributes( {
												titleItalic: val,
											} )
										}
										allowedFormats={ [] }
									/>
								</>
							) }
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

				{ variant === 'default' && validAnchors.length > 0 && (
					<div className="page-intro__anchors-bar">
						<div className="ed-wrap">
							<nav
								className="page-intro__anchors"
								aria-label={ __( 'Mục lục nhanh', 'laca' ) }
							>
								{ validAnchors.map( ( anchor, idx ) => (
									<span key={ idx } className="ed-chip">
										{ anchor.label }
									</span>
								) ) }
							</nav>
						</div>
					</div>
				) }
			</section>
		</>
	);
}
