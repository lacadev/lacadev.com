import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import {
	useBlockProps,
	RichText,
	InspectorControls,
	PanelColorSettings,
	useBlockEditContext,
} from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	TextareaControl,
	Button,
} from '@wordpress/components';
import previewImage from './preview.png';

const stripHtml = ( value ) =>
	( value || '' )
		.replace( /<[^>]*>/g, '' )
		.replace( /\s+/g, ' ' )
		.trim();

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const { subTitle, title, steps = [], backgroundColor } = attributes;
	const [ openIndex, setOpenIndex ] = useState( 0 );

	const blockProps = useBlockProps( {
		className: 'py-32 px-8 overflow-hidden',
		style: backgroundColor ? { backgroundColor } : undefined,
	} );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước Quy trình làm việc', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const formatNum = ( index ) => String( index + 1 ).padStart( 2, '0' );

	const updateStep = ( index, key, value ) => {
		const newSteps = [ ...steps ];
		newSteps[ index ] = { ...newSteps[ index ], [ key ]: value };
		setAttributes( { steps: newSteps } );
	};

	const addStep = () => {
		const next = [
			...steps,
			{ title: 'New Step', desc: 'Step description here.' },
		];
		setAttributes( { steps: next } );
		setOpenIndex( next.length - 1 );
	};

	const removeStep = ( index ) => {
		const next = steps.filter( ( _, i ) => i !== index );
		setAttributes( { steps: next } );
		if ( openIndex === index ) {
			setOpenIndex( -1 );
		} else if ( openIndex > index ) {
			setOpenIndex( openIndex - 1 );
		}
	};

	const moveStep = ( index, direction ) => {
		const newSteps = [ ...steps ];
		const newIndex = direction === 'up' ? index - 1 : index + 1;
		if ( newIndex >= 0 && newIndex < newSteps.length ) {
			[ newSteps[ index ], newSteps[ newIndex ] ] = [
				newSteps[ newIndex ],
				newSteps[ index ],
			];
			setAttributes( { steps: newSteps } );
			setOpenIndex( newIndex );
		}
	};

	return (
		<>
			<InspectorControls>
				<PanelColorSettings
					title={ __( 'Màu nền', 'laca' ) }
					initialOpen={ true }
					colorSettings={ [
						{
							value: backgroundColor,
							onChange: ( val ) =>
								setAttributes( { backgroundColor: val || '' } ),
							label: __( 'Background color', 'laca' ),
						},
					] }
				/>
				<PanelBody title={ __( 'Header', 'laca' ) }>
					<TextControl
						label={ __( 'Sub tiêu đề (nhỏ phía trên)', 'laca' ) }
						value={ subTitle }
						onChange={ ( val ) =>
							setAttributes( { subTitle: val } )
						}
					/>
					<TextControl
						label={ __( 'Tiêu đề chính', 'laca' ) }
						value={ title }
						onChange={ ( val ) => setAttributes( { title: val } ) }
					/>
				</PanelBody>

				<PanelBody title={ __( 'Các bước — Steps', 'laca' ) }>
					{ steps.map( ( step, index ) => {
						const isOpen = openIndex === index;
						const labelText = stripHtml( step.title );
						const prefix = sprintf(
							/* translators: %d: item number (1-based) */
							__( 'Mục %d', 'laca' ),
							index + 1
						);
						const heading = labelText
							? `${ prefix } — ${ labelText }`
							: prefix;

						return (
							<div key={ index } className="ed-repeater-card">
								<div className="ed-repeater-card__head">
									<Button
										className="ed-repeater-card__toggle"
										onClick={ () =>
											setOpenIndex( isOpen ? -1 : index )
										}
										aria-expanded={ isOpen }
									>
										<span>{ heading }</span>
										<span aria-hidden="true">
											{ isOpen ? '▾' : '▸' }
										</span>
									</Button>
								</div>

								{ isOpen && (
									<div className="ed-repeater-card__body">
										<div className="ed-repeater-card__actions">
											<Button
												size="small"
												icon="arrow-up-alt2"
												label={ __(
													'Di chuyển lên',
													'laca'
												) }
												onClick={ () =>
													moveStep( index, 'up' )
												}
												disabled={ index === 0 }
											/>
											<Button
												size="small"
												icon="arrow-down-alt2"
												label={ __(
													'Di chuyển xuống',
													'laca'
												) }
												onClick={ () =>
													moveStep( index, 'down' )
												}
												disabled={
													index === steps.length - 1
												}
											/>
											<Button
												size="small"
												isDestructive
												icon="no-alt"
												label={ __( 'Xóa', 'laca' ) }
												onClick={ () =>
													removeStep( index )
												}
											/>
										</div>
										<TextControl
											label={ __(
												'Tiêu đề bước',
												'laca'
											) }
											value={ step.title }
											onChange={ ( v ) =>
												updateStep( index, 'title', v )
											}
										/>
										<TextareaControl
											label={ __( 'Mô tả bước', 'laca' ) }
											value={ step.desc }
											onChange={ ( v ) =>
												updateStep( index, 'desc', v )
											}
											rows={ 2 }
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

			<section { ...blockProps }>
				<div className="max-w-screen-2xl mx-auto">
					<div className="text-center mb-24">
						<RichText
							tagName="span"
							className="text-secondary font-label tracking-widest uppercase text-xs"
							value={ subTitle }
							onChange={ ( v ) =>
								setAttributes( { subTitle: v } )
							}
							placeholder={ __( 'Sub tiêu đề…', 'laca' ) }
							allowedFormats={ [] }
						/>
						<RichText
							tagName="h2"
							className="font-headline text-5xl font-bold mt-4"
							value={ title }
							onChange={ ( v ) => setAttributes( { title: v } ) }
							placeholder={ __( 'Tiêu đề…', 'laca' ) }
							allowedFormats={ [] }
						/>
					</div>

					{ steps.length > 0 && (
						<div className="relative flex flex-col md:flex-row gap-12 md:gap-0">
							<div className="hidden md:block absolute top-10 left-0 w-full h-px bg-surface-container-highest z-0" />

							{ steps.map( ( step, index ) => (
								<div
									key={ index }
									className="relative z-10 flex-1 px-4"
								>
									<div className="w-20 h-20 bg-surface-container-lowest flex items-center justify-center rounded-full mb-8 shadow-sm border border-surface-container mx-auto md:mx-0">
										<span className="text-4xl font-headline font-extrabold text-primary-dim opacity-20">
											{ formatNum( index ) }
										</span>
									</div>
									<RichText
										tagName="h4"
										className="font-headline text-xl font-bold mb-3 text-center md:text-left"
										value={ step.title }
										onChange={ ( v ) =>
											updateStep( index, 'title', v )
										}
										placeholder={ __(
											'Tiêu đề bước…',
											'laca'
										) }
										allowedFormats={ [] }
									/>
									<RichText
										tagName="p"
										className="text-on-surface-variant text-sm text-center md:text-left"
										value={ step.desc }
										onChange={ ( v ) =>
											updateStep( index, 'desc', v )
										}
										placeholder={ __( 'Mô tả…', 'laca' ) }
										allowedFormats={ [] }
									/>
								</div>
							) ) }
						</div>
					) }
				</div>
			</section>
		</>
	);
}
