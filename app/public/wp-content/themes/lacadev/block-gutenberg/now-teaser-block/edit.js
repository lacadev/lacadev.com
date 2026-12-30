import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	useBlockEditContext,
} from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	RangeControl,
	SelectControl,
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
		pageId = 0,
		count = 4,
		moreText = '',
		surface = 'default',
	} = attributes;

	const blockProps = useBlockProps();

	const pages = useSelect( ( select ) => {
		return (
			select( coreStore ).getEntityRecords( 'postType', 'page', {
				per_page: 50,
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
			<div className="ed-section ed-section--alt block-now-teaser">
				<div className="ed-wrap">
					<div className="ed-section-head">
						<div>
							<p className="ed-eyebrow">/now</p>
							<h2 className="ed-h2">
								{ __( 'Dạo này', 'laca' ) }
							</h2>
						</div>
					</div>
					<dl className="now-teaser__list">
						<div className="now-teaser__row">
							<dt className="ed-eyebrow now-teaser__label">
								{ __( 'Đang làm', 'laca' ) }
							</dt>
							<dd className="now-teaser__content">
								<p>
									{ __(
										'Hoàn thiện bộ công cụ miễn phí và chuẩn bị nội dung mới cho site.',
										'laca'
									) }
								</p>
							</dd>
						</div>
						<div className="now-teaser__row">
							<dt className="ed-eyebrow now-teaser__label">
								{ __( 'Đang đọc', 'laca' ) }
							</dt>
							<dd className="now-teaser__content">
								<p>
									{ __(
										'A Philosophy of Software Design.',
										'laca'
									) }
								</p>
							</dd>
						</div>
					</dl>
				</div>
			</div>
		);
	}

	const pageOptions = [
		{ label: __( 'Tự động tìm trang có khối /now', 'laca' ), value: '0' },
		...pages.map( ( p ) => ( {
			label: decodeEntities( p.title?.rendered || '#' + p.id ),
			value: String( p.id ),
		} ) ),
	];

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Cài đặt Dạo này (/now)', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Nhãn nhỏ (Eyebrow)', 'laca' ) }
						value={ eyebrow }
						placeholder="/now"
						onChange={ ( val ) =>
							setAttributes( { eyebrow: val } )
						}
					/>
					<TextControl
						label={ __( 'Tiêu đề khối', 'laca' ) }
						value={ title }
						placeholder={ __( 'Dạo này', 'laca' ) }
						onChange={ ( val ) => setAttributes( { title: val } ) }
					/>
					<SelectControl
						label={ __( 'Trang nguồn /now', 'laca' ) }
						value={ String( pageId ) }
						options={ pageOptions }
						help={ __(
							'Tự động chuyển sang bản dịch theo ngôn ngữ hiện tại khi dùng Polylang.',
							'laca'
						) }
						onChange={ ( val ) =>
							setAttributes( { pageId: Number( val ) || 0 } )
						}
					/>
					<RangeControl
						label={ __( 'Số mục hiển thị', 'laca' ) }
						value={ count }
						min={ 2 }
						max={ 6 }
						onChange={ ( val ) =>
							setAttributes( {
								count: Math.max(
									2,
									Math.min( 6, Number( val ) || 4 )
								),
							} )
						}
					/>
					<TextControl
						label={ __( 'Chữ liên kết xem thêm', 'laca' ) }
						value={ moreText }
						placeholder={ __( 'Xem /now →', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { moreText: val } )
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
