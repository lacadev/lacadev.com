import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import {
	useBlockProps,
	InspectorControls,
	useBlockEditContext,
} from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	SelectControl,
	ComboboxControl,
	Button,
	Disabled,
	Spinner,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { decodeEntities } from '@wordpress/html-entities';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		eyebrow = '',
		title = '',
		items = [],
		columns = 4,
		surface = 'default',
	} = attributes;

	const [ openIdx, setOpenIdx ] = useState( 0 );
	const blockProps = useBlockProps();

	const pages = useSelect( ( select ) => {
		return (
			select( coreStore ).getEntityRecords( 'postType', 'page', {
				per_page: 100,
				status: 'publish',
				orderby: 'title',
				order: 'asc',
			} ) || []
		);
	}, [] );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div className="ed-section ed-section--alt block-explore-grid">
				<div className="ed-wrap">
					<div className="ed-section-head">
						<div>
							<p className="ed-eyebrow">
								{ __( 'Khám phá', 'laca' ) }
							</p>
							<h2 className="ed-h2">
								{ __( 'Góc nhỏ trên site', 'laca' ) }
							</h2>
						</div>
					</div>
					<ul className="explore-grid__list explore-grid__list--cols-4">
						<li className="explore-grid__item">
							<span className="explore-grid__link">
								<span className="explore-grid__head">
									<span className="explore-grid__label">
										/now
									</span>
									<span className="explore-grid__arrow">
										→
									</span>
								</span>
								<span className="explore-grid__desc">
									{ __(
										'Những việc mình đang làm lúc này.',
										'laca'
									) }
								</span>
							</span>
						</li>
						<li className="explore-grid__item">
							<span className="explore-grid__link">
								<span className="explore-grid__head">
									<span className="explore-grid__label">
										/uses
									</span>
									<span className="explore-grid__arrow">
										→
									</span>
								</span>
								<span className="explore-grid__desc">
									{ __(
										'Đồ nghề và phần mềm hằng ngày.',
										'laca'
									) }
								</span>
							</span>
						</li>
						<li className="explore-grid__item">
							<span className="explore-grid__link">
								<span className="explore-grid__head">
									<span className="explore-grid__label">
										{ __( 'Kiểm tra website', 'laca' ) }
									</span>
									<span className="explore-grid__arrow">
										→
									</span>
								</span>
								<span className="explore-grid__desc">
									{ __(
										'Chấm nhanh 13 tiêu chí kỹ thuật.',
										'laca'
									) }
								</span>
							</span>
						</li>
						<li className="explore-grid__item">
							<span className="explore-grid__link">
								<span className="explore-grid__head">
									<span className="explore-grid__label">
										{ __( 'Sổ lưu bút', 'laca' ) }
									</span>
									<span className="explore-grid__arrow">
										→
									</span>
								</span>
								<span className="explore-grid__desc">
									{ __(
										'Để lại vài dòng ghi chú lên tường.',
										'laca'
									) }
								</span>
							</span>
						</li>
					</ul>
				</div>
			</div>
		);
	}

	const pageOptions = pages.map( ( p ) => ( {
		label: `${ decodeEntities( p.title?.rendered || '#' + p.id ) } (#${
			p.id
		})`,
		value: String( p.id ),
	} ) );

	const safeItems = Array.isArray( items ) ? items : [];

	const updateItem = ( index, patch ) => {
		const next = safeItems.map( ( item, idx ) =>
			idx === index ? { ...item, ...patch } : item
		);
		setAttributes( { items: next } );
	};

	const addItem = () => {
		const next = [
			...safeItems,
			{ pageId: 0, label: '', desc: '', badge: '' },
		];
		setAttributes( { items: next } );
		setOpenIdx( next.length - 1 );
	};

	const removeItem = ( index ) => {
		const next = safeItems.filter( ( _, idx ) => idx !== index );
		setAttributes( { items: next } );
		setOpenIdx( Math.max( 0, index - 1 ) );
	};

	const moveItem = ( index, delta ) => {
		const target = index + delta;
		if ( target < 0 || target >= safeItems.length ) {
			return;
		}
		const next = [ ...safeItems ];
		const tmp = next[ index ];
		next[ index ] = next[ target ];
		next[ target ] = tmp;
		setAttributes( { items: next } );
		setOpenIdx( target );
	};

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Cài đặt Góc nhỏ', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Nhãn nhỏ (Eyebrow)', 'laca' ) }
						value={ eyebrow }
						placeholder={ __( 'Khám phá', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { eyebrow: val } )
						}
					/>
					<TextControl
						label={ __( 'Tiêu đề khối', 'laca' ) }
						value={ title }
						placeholder={ __( 'Góc nhỏ trên site', 'laca' ) }
						onChange={ ( val ) => setAttributes( { title: val } ) }
					/>
					<SelectControl
						label={ __( 'Số cột trên máy tính', 'laca' ) }
						value={ String( columns === 3 ? 3 : 4 ) }
						options={ [
							{ label: __( '4 cột', 'laca' ), value: '4' },
							{ label: __( '3 cột', 'laca' ), value: '3' },
						] }
						onChange={ ( val ) =>
							setAttributes( {
								columns: Number( val ) === 3 ? 3 : 4,
							} )
						}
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

				<PanelBody
					title={ sprintf(
						/* translators: %d: number of items */
						__( 'Danh sách trang (%d)', 'laca' ),
						safeItems.length
					) }
					initialOpen={ true }
				>
					{ safeItems.map( ( item, idx ) => {
						const isOpen = openIdx === idx;
						const heading =
							item?.label ||
							sprintf(
								/* translators: %d: item number */
								__( 'Mục %d', 'laca' ),
								idx + 1
							);
						return (
							<div
								key={ idx }
								style={ {
									border: '1px solid #ddd',
									padding: '8px 10px',
									marginBottom: '8px',
								} }
							>
								<div
									style={ {
										display: 'flex',
										justifyContent: 'space-between',
										alignItems: 'center',
										gap: '6px',
									} }
								>
									<Button
										variant="tertiary"
										size="small"
										onClick={ () =>
											setOpenIdx( isOpen ? -1 : idx )
										}
										aria-expanded={ isOpen }
									>
										{ isOpen ? '▾ ' : '▸ ' }
										{ heading }
									</Button>
									<div
										style={ {
											display: 'flex',
											gap: '2px',
										} }
									>
										<Button
											size="small"
											variant="tertiary"
											disabled={ idx === 0 }
											onClick={ () =>
												moveItem( idx, -1 )
											}
											aria-label={ __(
												'Di chuyển lên',
												'laca'
											) }
										>
											↑
										</Button>
										<Button
											size="small"
											variant="tertiary"
											disabled={
												idx === safeItems.length - 1
											}
											onClick={ () => moveItem( idx, 1 ) }
											aria-label={ __(
												'Di chuyển xuống',
												'laca'
											) }
										>
											↓
										</Button>
										<Button
											size="small"
											variant="tertiary"
											isDestructive
											onClick={ () => removeItem( idx ) }
											aria-label={ __(
												'Xoá mục',
												'laca'
											) }
										>
											×
										</Button>
									</div>
								</div>

								{ isOpen && (
									<div style={ { marginTop: '10px' } }>
										<ComboboxControl
											label={ __( 'Chọn trang', 'laca' ) }
											value={
												item?.pageId
													? String( item.pageId )
													: ''
											}
											options={ pageOptions }
											onChange={ ( val ) =>
												updateItem( idx, {
													pageId: Number( val ) || 0,
												} )
											}
										/>
										<TextControl
											label={ __(
												'Nhãn hiển thị (trống = tên trang)',
												'laca'
											) }
											value={ item?.label || '' }
											onChange={ ( val ) =>
												updateItem( idx, {
													label: val,
												} )
											}
										/>
										<TextControl
											label={ __(
												'Mô tả 1 dòng (trống = mô tả trang)',
												'laca'
											) }
											value={ item?.desc || '' }
											onChange={ ( val ) =>
												updateItem( idx, { desc: val } )
											}
										/>
										<TextControl
											label={ __(
												'Nhãn phụ nhỏ (tùy chọn)',
												'laca'
											) }
											value={ item?.badge || '' }
											placeholder={ __(
												'sắp mở',
												'laca'
											) }
											onChange={ ( val ) =>
												updateItem( idx, {
													badge: val,
												} )
											}
										/>
									</div>
								) }
							</div>
						);
					} ) }

					<Button variant="secondary" onClick={ addItem }>
						{ __( '+ Thêm trang', 'laca' ) }
					</Button>
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				<Disabled>
					<ServerSideRender
						block={ metadata.name }
						attributes={ attributes }
						LoadingResponsePlaceholder={ () => (
							<div className="ed-ssr-loading">
								<Spinner />
								<span>{ __( 'Đang tải…', 'laca' ) }</span>
							</div>
						) }
					/>
				</Disabled>
			</div>
		</>
	);
}
