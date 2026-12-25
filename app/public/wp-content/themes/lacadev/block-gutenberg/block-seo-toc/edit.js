import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	RichText,
} from '@wordpress/block-editor';
import { PanelBody, SelectControl } from '@wordpress/components';
import { useSelect } from '@wordpress/data';

function collectHeadings( blocks, acc = [] ) {
	if ( ! Array.isArray( blocks ) ) {
		return acc;
	}
	blocks.forEach( ( block ) => {
		if ( block.name === 'core/heading' ) {
			const level = Number( block.attributes?.level || 2 );
			if ( level >= 2 && level <= 6 ) {
				const raw = String( block.attributes?.content || '' );
				const text = raw.replace( /<[^>]*>/g, '' ).trim();
				if ( text ) {
					acc.push( {
						level,
						content: text,
						link: '#' + ( block.attributes?.anchor || '' ),
					} );
				}
			}
		}
		if ( block.innerBlocks && block.innerBlocks.length > 0 ) {
			collectHeadings( block.innerBlocks, acc );
		}
	} );
	return acc;
}

export default function Edit( { attributes, setAttributes } ) {
	const {
		title = '',
		titleWrapper = 'h2',
		listStyle = 'ul',
		headings = [],
	} = attributes;

	const blockProps = useBlockProps( {
		className: 'lacadev-seo-toc wp-block-rank-math-toc-block',
	} );

	const scannedHeadings = useSelect( ( select ) => {
		const blocks = select( 'core/block-editor' )?.getBlocks?.() || [];
		return collectHeadings( blocks );
	}, [] );

	const displayHeadings =
		Array.isArray( headings ) && headings.length > 0
			? headings.filter( ( h ) => ! h.disable )
			: scannedHeadings;
	const ListTag = listStyle === 'ol' ? 'ol' : 'ul';

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Cài đặt Mục lục (TOC)', 'laca' ) }
					initialOpen={ true }
				>
					<SelectControl
						label={ __( 'Thẻ tiêu đề', 'laca' ) }
						value={ titleWrapper }
						options={ [
							{ label: 'H2', value: 'h2' },
							{ label: 'H3', value: 'h3' },
							{ label: 'H4', value: 'h4' },
							{ label: 'H5', value: 'h5' },
							{ label: 'H6', value: 'h6' },
							{ label: 'P', value: 'p' },
							{ label: 'DIV', value: 'div' },
						] }
						onChange={ ( v ) =>
							setAttributes( { titleWrapper: v } )
						}
					/>
					<SelectControl
						label={ __( 'Kiểu danh sách', 'laca' ) }
						value={ listStyle }
						options={ [
							{
								label: __( 'Dấu chấm (UL)', 'laca' ),
								value: 'ul',
							},
							{
								label: __( 'Số thứ tự (OL)', 'laca' ),
								value: 'ol',
							},
						] }
						onChange={ ( v ) => setAttributes( { listStyle: v } ) }
					/>
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				<RichText
					tagName={ titleWrapper || 'h2' }
					className="lacadev-toc-title"
					value={ title }
					onChange={ ( v ) => setAttributes( { title: v } ) }
					placeholder={ __( 'Tiêu đề mục lục…', 'laca' ) }
					allowedFormats={ [] }
				/>
				<nav>
					{ displayHeadings.length > 0 ? (
						<ListTag>
							{ displayHeadings.map( ( h, idx ) => (
								<li key={ idx }>
									<a
										href={ h.link || '#' }
										onClick={ ( e ) => e.preventDefault() }
									>
										{ h.content }
									</a>
								</li>
							) ) }
						</ListTag>
					) : (
						<p className="ed-caption">
							{ __(
								'Mục lục sẽ tự động quét danh sách heading trong bài viết ngoài frontend.',
								'laca'
							) }
						</p>
					) }
				</nav>
			</div>
		</>
	);
}
