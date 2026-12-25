import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import {
	useBlockProps,
	RichText,
	InspectorControls,
	useBlockEditContext,
} from '@wordpress/block-editor';
import previewImage from './preview.png';
import {
	PanelBody,
	TextControl,
	TextareaControl,
	Button,
} from '@wordpress/components';

function stripHtml( value ) {
	return String( value || '' )
		.replace( /<[^>]*>/g, '' )
		.trim();
}

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const { title, description, steps = [] } = attributes;
	const [ openIndex, setOpenIndex ] = useState( 0 );
	const blockProps = useBlockProps( { className: 'block-process' } );

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt="Block Preview"
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const updateStep = ( index, key, value ) => {
		const newSteps = [ ...steps ];
		newSteps[ index ] = { ...newSteps[ index ], [ key ]: value };
		setAttributes( { steps: newSteps } );
	};

	const addStep = () => {
		const nextNum = ( steps.length + 1 ).toString().padStart( 2, '0' );
		const next = [
			...steps,
			{
				num: nextNum,
				time: '',
				title: __( 'Bước mới', 'laca' ),
				desc: '',
			},
		];
		setAttributes( { steps: next } );
		setOpenIndex( next.length - 1 );
	};

	const removeStep = ( index ) => {
		const newSteps = steps.filter( ( _, i ) => i !== index );
		setAttributes( { steps: newSteps } );
		setOpenIndex( Math.max( 0, index - 1 ) );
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
				<PanelBody title={ __( 'Cài đặt Quy trình', 'laca' ) }>
					<TextControl
						label={ __( 'Tiêu đề chính', 'laca' ) }
						value={ title }
						onChange={ ( val ) => setAttributes( { title: val } ) }
					/>
					<TextareaControl
						label={ __( 'Mô tả block', 'laca' ) }
						value={ description }
						onChange={ ( val ) =>
							setAttributes( { description: val } )
						}
						rows={ 3 }
					/>
					<hr style={ { margin: '16px 0' } } />
					{ steps.map( ( step, index ) => {
						const isOpen = openIndex === index;
						const label = stripHtml( step.title );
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
											setOpenIndex( isOpen ? -1 : index )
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
												onClick={ () =>
													moveStep( index, 'up' )
												}
												disabled={ index === 0 }
												icon="arrow-up-alt2"
												label={ __( 'Lên', 'laca' ) }
											/>
											<Button
												size="small"
												onClick={ () =>
													moveStep( index, 'down' )
												}
												disabled={
													index === steps.length - 1
												}
												icon="arrow-down-alt2"
												label={ __( 'Xuống', 'laca' ) }
											/>
											<Button
												isDestructive
												size="small"
												onClick={ () =>
													removeStep( index )
												}
												icon="no-alt"
												label={ __(
													'Xóa mục',
													'laca'
												) }
											/>
										</div>
										<TextControl
											label={ __( 'Số thứ tự', 'laca' ) }
											value={ step.num || '' }
											onChange={ ( val ) =>
												updateStep( index, 'num', val )
											}
										/>
										<TextControl
											label={ __(
												'Mốc thời gian (tùy chọn)',
												'laca'
											) }
											value={ step.time || '' }
											placeholder={ __(
												'Ví dụ: Tuần 1',
												'laca'
											) }
											onChange={ ( val ) =>
												updateStep( index, 'time', val )
											}
										/>
										<TextControl
											label={ __(
												'Tiêu đề bước',
												'laca'
											) }
											value={ step.title || '' }
											onChange={ ( val ) =>
												updateStep(
													index,
													'title',
													val
												)
											}
										/>
										<TextareaControl
											label={ __( 'Mô tả bước', 'laca' ) }
											value={ step.desc || '' }
											onChange={ ( val ) =>
												updateStep( index, 'desc', val )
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
						{ __( 'Thêm bước quy trình', 'laca' ) }
					</Button>
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				<div className="container">
					<div className="block-header">
						<RichText
							tagName="h2"
							className="block-title"
							value={ title }
							onChange={ ( val ) =>
								setAttributes( { title: val } )
							}
							placeholder={ __( 'Tiêu đề quy trình…', 'laca' ) }
						/>
						<RichText
							tagName="div"
							className="block-desc"
							value={ description }
							onChange={ ( val ) =>
								setAttributes( { description: val } )
							}
							placeholder={ __( 'Mô tả quy trình…', 'laca' ) }
						/>
					</div>

					<div className="process-grid">
						{ steps.map( ( step, index ) => (
							<div
								key={ index }
								className="process-item staggered-item"
							>
								<RichText
									tagName="div"
									className="process-num"
									value={ step.num }
									onChange={ ( val ) =>
										updateStep( index, 'num', val )
									}
								/>
								<div className="process-info">
									{ step.time && (
										<RichText
											tagName="div"
											className="process-step-time ed-meta"
											value={ step.time }
											onChange={ ( val ) =>
												updateStep( index, 'time', val )
											}
											allowedFormats={ [] }
										/>
									) }
									<RichText
										tagName="h3"
										className="process-step-title"
										value={ step.title }
										onChange={ ( val ) =>
											updateStep( index, 'title', val )
										}
										placeholder={ __(
											'Tiêu đề bước…',
											'laca'
										) }
									/>
									<RichText
										tagName="p"
										className="process-step-desc"
										value={ step.desc }
										onChange={ ( val ) =>
											updateStep( index, 'desc', val )
										}
										placeholder={ __(
											'Mô tả bước…',
											'laca'
										) }
									/>
								</div>
							</div>
						) ) }
					</div>
				</div>
			</section>
		</>
	);
}
