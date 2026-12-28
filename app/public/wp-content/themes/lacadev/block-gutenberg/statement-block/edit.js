import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	RichText,
	InspectorControls,
	useBlockEditContext,
} from '@wordpress/block-editor';
import { PanelBody, TextControl } from '@wordpress/components';
import DisplayFontControl, {
	getDisplayFontStyle,
} from '../utils/display-font-control';
import previewImage from './preview.png';

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const { title, subtitle, titleFont = '' } = attributes;
	const blockProps = useBlockProps( { className: 'block-statement' } );
	const titleStyle = getDisplayFontStyle( titleFont );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước tuyên ngôn', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Cài đặt Statement', 'laca' ) }>
					<TextControl
						label={ __( 'Phụ đề', 'laca' ) }
						value={ subtitle }
						onChange={ ( val ) =>
							setAttributes( { subtitle: val } )
						}
					/>
					<TextControl
						label={ __( 'Tuyên ngôn', 'laca' ) }
						value={ title }
						onChange={ ( val ) => setAttributes( { title: val } ) }
					/>
					<DisplayFontControl
						label={ __( 'Font dòng tuyên ngôn', 'laca' ) }
						value={ titleFont }
						defaultLabel={ __( 'Font của theme', 'laca' ) }
						onChange={ ( val ) =>
							setAttributes( { titleFont: val } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<section { ...blockProps }>
				<div className="container">
					<RichText
						tagName="p"
						className="statement-subtitle"
						value={ subtitle }
						onChange={ ( val ) =>
							setAttributes( { subtitle: val } )
						}
						placeholder={ __( 'Nhập phụ đề…', 'laca' ) }
						allowedFormats={ [] }
					/>
					<RichText
						tagName="h2"
						className="statement-title"
						style={ titleStyle }
						value={ title }
						onChange={ ( val ) => setAttributes( { title: val } ) }
						placeholder={ __( 'Nhập tuyên ngôn…', 'laca' ) }
					/>
				</div>
			</section>
		</>
	);
}
