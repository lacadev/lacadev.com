import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	useBlockEditContext,
} from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	TextareaControl,
	RangeControl,
	SelectControl,
	Disabled,
	Spinner,
} from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		eyebrow = '',
		title = '',
		lead = '',
		count = 6,
		buttonText = '',
		surface = 'default',
	} = attributes;

	const blockProps = useBlockProps();

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div className="ed-section block-guestbook-wall">
				<div className="ed-wrap">
					<div className="ed-section-head">
						<div>
							<p className="ed-eyebrow">
								{ __( 'Ghé trạm', 'laca' ) }
							</p>
							<h2 className="ed-h2">
								{ __( 'Sổ lưu bút', 'laca' ) }
							</h2>
						</div>
					</div>
					<div className="gb-wall__grid">
						<article className="ed-gb-note ed-gb-note--card ed-gb-note--align-left">
							<span className="ed-gb-note__paper" />
							<p className="ed-gb-note__text">
								{ __(
									'Cảm ơn những bài viết chi tiết về WordPress và cung đường Tây Bắc.',
									'laca'
								) }
							</p>
							<footer className="ed-gb-note__foot">
								<strong className="ed-gb-note__author">
									— { __( 'Bạn đọc', 'laca' ) }
								</strong>
							</footer>
						</article>
						<article className="ed-gb-note ed-gb-note--sticky ed-gb-note--align-left">
							<span className="ed-gb-note__paper" />
							<p className="ed-gb-note__text">
								{ __(
									'Trang gọn, đọc rất dễ chịu. Chúc bạn thêm nhiều chuyến đi mới!',
									'laca'
								) }
							</p>
							<footer className="ed-gb-note__foot">
								<strong className="ed-gb-note__author">
									— { __( 'Khách ghé qua', 'laca' ) }
								</strong>
							</footer>
						</article>
					</div>
				</div>
			</div>
		);
	}

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Cài đặt Sổ lưu bút', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Nhãn nhỏ (Eyebrow)', 'laca' ) }
						value={ eyebrow }
						placeholder={ __( 'Ghé trạm', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { eyebrow: val } )
						}
					/>
					<TextControl
						label={ __( 'Tiêu đề khối', 'laca' ) }
						value={ title }
						placeholder={ __( 'Sổ lưu bút', 'laca' ) }
						onChange={ ( val ) => setAttributes( { title: val } ) }
					/>
					<TextareaControl
						label={ __( 'Mô tả ngắn (tùy chọn)', 'laca' ) }
						value={ lead }
						rows={ 2 }
						onChange={ ( val ) => setAttributes( { lead: val } ) }
					/>
					<RangeControl
						label={ __( 'Số ghi chú hiển thị', 'laca' ) }
						value={ count }
						min={ 3 }
						max={ 9 }
						onChange={ ( val ) =>
							setAttributes( {
								count: Math.max(
									3,
									Math.min( 9, Number( val ) || 6 )
								),
							} )
						}
					/>
					<TextControl
						label={ __( 'Chữ nút viết lời nhắn', 'laca' ) }
						value={ buttonText }
						placeholder={ __( 'Viết vài dòng →', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { buttonText: val } )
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
