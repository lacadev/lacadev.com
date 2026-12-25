import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	RichText,
	useBlockEditContext,
} from '@wordpress/block-editor';
import previewImage from './preview.png';

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const { title = '', content = '' } = attributes;

	const blockProps = useBlockProps( {
		className: 'block-tip-box',
	} );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Hộp lưu ý', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const isList = ! content || /<li[\s>]/i.test( content );

	return (
		<aside { ...blockProps }>
			<RichText
				tagName="h3"
				className="tip-box__title"
				value={ title }
				onChange={ ( val ) => setAttributes( { title: val } ) }
				placeholder={ __( 'Lưu ý nhỏ', 'laca' ) }
				allowedFormats={ [] }
			/>
			{ isList ? (
				<RichText
					tagName="ul"
					multiline="li"
					className="tip-box__content"
					value={ content }
					onChange={ ( val ) => setAttributes( { content: val } ) }
					placeholder={ __( 'Nhập từng dòng lưu ý…', 'laca' ) }
					allowedFormats={ [
						'core/bold',
						'core/italic',
						'core/link',
					] }
				/>
			) : (
				<RichText
					tagName="div"
					className="tip-box__content tip-box__content--prose"
					value={ content }
					onChange={ ( val ) => setAttributes( { content: val } ) }
					placeholder={ __( 'Nhập từng dòng lưu ý…', 'laca' ) }
					allowedFormats={ [
						'core/bold',
						'core/italic',
						'core/link',
					] }
				/>
			) }
		</aside>
	);
}
