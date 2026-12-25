import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import {
	useBlockProps,
	InspectorControls,
	RichText,
} from '@wordpress/block-editor';
import {
	PanelBody,
	Button,
	TextControl,
	ToggleControl,
} from '@wordpress/components';

function stripHtml( value ) {
	return String( value || '' )
		.replace( /<[^>]*>/g, '' )
		.trim();
}

export default function Edit( { attributes, setAttributes } ) {
	const {
		title = '',
		description = '',
		totalTime = '',
		steps = [],
	} = attributes;
	const [ openIndex, setOpenIndex ] = useState( 0 );

	const blockProps = useBlockProps( {
		className: 'lacadev-seo-howto rank-math-howto-block',
	} );

	const updateStep = ( index, field, val ) => {
		const next = [ ...steps ];
		next[ index ] = { ...next[ index ], [ field ]: val };
		setAttributes( { steps: next } );
	};

	const removeStep = ( index ) => {
		setAttributes( { steps: steps.filter( ( _, i ) => i !== index ) } );
		setOpenIndex( Math.max( 0, index - 1 ) );
	};

	const moveStep = ( index, direction ) => {
		const target = direction === 'up' ? index - 1 : index + 1;
		if ( target < 0 || target >= steps.length ) {
			return;
		}
		const next = [ ...steps ];
		[ next[ index ], next[ target ] ] = [ next[ target ], next[ index ] ];
		setAttributes( { steps: next } );
		setOpenIndex( target );
	};

	const addStep = () => {
		const next = [
			...steps,
			{
				id: 'step-' + Date.now(),
				title: '',
				content: '',
				visible: true,
			},
		];
		setAttributes( { steps: next } );
		setOpenIndex( next.length - 1 );
	};

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Cài đặt HowTo', 'laca' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __(
							'Tổng thời gian (ISO 8601, vd PT30M)',
							'laca'
						) }
						value={ totalTime }
						onChange={ ( v ) => setAttributes( { totalTime: v } ) }
					/>
				</PanelBody>

				<PanelBody
					title={ __( 'Các bước thực hiện', 'laca' ) }
					initialOpen={ true }
				>
					{ steps.map( ( s, idx ) => {
						const isOpen = openIndex === idx;
						const label = stripHtml( s.title );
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
										onClick={ () =>
											setOpenIndex( isOpen ? -1 : idx )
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
												label={ __( 'Lên', 'laca' ) }
												disabled={ idx === 0 }
												onClick={ () =>
													moveStep( idx, 'up' )
												}
											/>
											<Button
												size="small"
												icon="arrow-down-alt2"
												label={ __( 'Xuống', 'laca' ) }
												disabled={
													idx === steps.length - 1
												}
												onClick={ () =>
													moveStep( idx, 'down' )
												}
											/>
											<Button
												size="small"
												isDestructive
												icon="no-alt"
												label={ __(
													'Xóa bước',
													'laca'
												) }
												onClick={ () =>
													removeStep( idx )
												}
											/>
										</div>
										<ToggleControl
											label={ __( 'Hiển thị', 'laca' ) }
											checked={ s.visible !== false }
											onChange={ ( val ) =>
												updateStep(
													idx,
													'visible',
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
						variant="primary"
						onClick={ addStep }
						style={ { width: '100%', justifyContent: 'center' } }
					>
						{ __( '+ Thêm bước', 'laca' ) }
					</Button>
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				<RichText
					tagName="h2"
					className="rank-math-howto-title lacadev-howto-title"
					value={ title }
					onChange={ ( v ) => setAttributes( { title: v } ) }
					placeholder={ __( 'Tiêu đề hướng dẫn (How To)…', 'laca' ) }
					allowedFormats={ [] }
				/>
				<RichText
					tagName="p"
					className="rank-math-howto-description lacadev-howto-desc"
					value={ description }
					onChange={ ( v ) => setAttributes( { description: v } ) }
					placeholder={ __( 'Mô tả tổng quan…', 'laca' ) }
				/>

				<ol className="rank-math-howto-steps lacadev-howto-steps">
					{ steps.map( ( s, idx ) => {
						if ( s.visible === false ) {
							return null;
						}
						return (
							<li
								key={ idx }
								className="rank-math-howto-step lacadev-howto-step"
							>
								<RichText
									tagName="h3"
									className="rank-math-howto-step-title lacadev-howto-step-title"
									value={ s.title }
									onChange={ ( v ) =>
										updateStep( idx, 'title', v )
									}
									placeholder={ __(
										'Tiêu đề bước…',
										'laca'
									) }
								/>
								<div className="rank-math-howto-step-content lacadev-howto-step-content">
									<RichText
										tagName="p"
										value={ s.content }
										onChange={ ( v ) =>
											updateStep( idx, 'content', v )
										}
										placeholder={ __(
											'Nội dung chi tiết bước…',
											'laca'
										) }
									/>
								</div>
							</li>
						);
					} ) }
				</ol>
			</div>
		</>
	);
}
