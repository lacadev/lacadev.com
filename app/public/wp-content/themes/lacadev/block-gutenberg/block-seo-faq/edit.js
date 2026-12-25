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
	SelectControl,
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
		titleWrapper = 'h3',
		listStyle = 'none',
		questions = [],
		className = '',
	} = attributes;
	const [ openIndex, setOpenIndex ] = useState( 0 );

	const blockProps = useBlockProps( {
		className: 'lacadev-seo-faq rank-math-block',
	} );

	const isEditorial = String( className ).includes( 'is-style-editorial' );
	let ListTag = 'div';
	if ( listStyle === 'numbered' ) {
		ListTag = 'ol';
	} else if ( listStyle === 'unordered' ) {
		ListTag = 'ul';
	}
	const ItemTag = ListTag === 'div' ? 'div' : 'li';

	const updateQuestion = ( index, field, val ) => {
		const next = [ ...questions ];
		next[ index ] = { ...next[ index ], [ field ]: val };
		setAttributes( { questions: next } );
	};

	const removeQuestion = ( index ) => {
		setAttributes( {
			questions: questions.filter( ( _, i ) => i !== index ),
		} );
		setOpenIndex( Math.max( 0, index - 1 ) );
	};

	const moveQuestion = ( index, direction ) => {
		const target = direction === 'up' ? index - 1 : index + 1;
		if ( target < 0 || target >= questions.length ) {
			return;
		}
		const next = [ ...questions ];
		[ next[ index ], next[ target ] ] = [ next[ target ], next[ index ] ];
		setAttributes( { questions: next } );
		setOpenIndex( target );
	};

	const addQuestion = () => {
		const next = [
			...questions,
			{
				id: 'faq-' + Date.now(),
				title: '',
				content: '',
				visible: true,
			},
		];
		setAttributes( { questions: next } );
		setOpenIndex( next.length - 1 );
	};

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Cài đặt FAQ', 'laca' ) }
					initialOpen={ true }
				>
					<SelectControl
						label={ __( 'Thẻ tiêu đề câu hỏi', 'laca' ) }
						value={ titleWrapper }
						options={ [
							{ label: 'H2', value: 'h2' },
							{ label: 'H3', value: 'h3' },
							{ label: 'H4', value: 'h4' },
							{ label: 'H5', value: 'h5' },
							{ label: 'H6', value: 'h6' },
							{ label: 'P', value: 'p' },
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
								label: __( 'Không có (Mặc định)', 'laca' ),
								value: 'none',
							},
							{
								label: __( 'Số thứ tự (OL)', 'laca' ),
								value: 'numbered',
							},
							{
								label: __( 'Dấu chấm (UL)', 'laca' ),
								value: 'unordered',
							},
						] }
						onChange={ ( v ) => setAttributes( { listStyle: v } ) }
					/>
				</PanelBody>

				<PanelBody
					title={ __( 'Câu hỏi thường gặp', 'laca' ) }
					initialOpen={ true }
				>
					{ questions.map( ( q, idx ) => {
						const isOpen = openIndex === idx;
						const label = stripHtml( q.title );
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
													moveQuestion( idx, 'up' )
												}
											/>
											<Button
												size="small"
												icon="arrow-down-alt2"
												label={ __( 'Xuống', 'laca' ) }
												disabled={
													idx === questions.length - 1
												}
												onClick={ () =>
													moveQuestion( idx, 'down' )
												}
											/>
											<Button
												size="small"
												isDestructive
												icon="no-alt"
												label={ __(
													'Xóa câu hỏi',
													'laca'
												) }
												onClick={ () =>
													removeQuestion( idx )
												}
											/>
										</div>
										<ToggleControl
											label={ __( 'Hiển thị', 'laca' ) }
											checked={ q.visible !== false }
											onChange={ ( val ) =>
												updateQuestion(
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
						onClick={ addQuestion }
						style={ { width: '100%', justifyContent: 'center' } }
					>
						{ __( '+ Thêm câu hỏi', 'laca' ) }
					</Button>
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				<RichText
					tagName="h2"
					className="lacadev-faq-main-title"
					value={ title }
					onChange={ ( v ) => setAttributes( { title: v } ) }
					placeholder={ __( 'Tiêu đề FAQ…', 'laca' ) }
					allowedFormats={ [] }
				/>
				<ListTag className="rank-math-list lacadev-faq-list">
					{ questions.map( ( q, idx ) => {
						if ( q.visible === false ) {
							return null;
						}
						return (
							<ItemTag
								key={ idx }
								className="rank-math-list-item lacadev-faq-item"
							>
								{ isEditorial ? (
									<details
										className="lacadev-faq-details"
										open
									>
										<summary
											className="rank-math-question lacadev-faq-question"
											onClick={ ( e ) =>
												e.preventDefault()
											}
										>
											<RichText
												tagName="span"
												className="lacadev-faq-question-text"
												value={ q.title }
												onChange={ ( v ) =>
													updateQuestion(
														idx,
														'title',
														v
													)
												}
												placeholder={ __(
													'Nhập câu hỏi…',
													'laca'
												) }
											/>
											<span
												className="lacadev-faq-icon"
												aria-hidden="true"
											/>
										</summary>
										<div className="rank-math-answer lacadev-faq-answer">
											{ q.imageUrl && (
												<img
													src={ q.imageUrl }
													alt=""
												/>
											) }
											<RichText
												tagName="p"
												value={ q.content }
												onChange={ ( v ) =>
													updateQuestion(
														idx,
														'content',
														v
													)
												}
												placeholder={ __(
													'Nhập câu trả lời…',
													'laca'
												) }
											/>
										</div>
									</details>
								) : (
									<>
										<RichText
											tagName={ titleWrapper || 'h3' }
											className="rank-math-question lacadev-faq-question"
											value={ q.title }
											onChange={ ( v ) =>
												updateQuestion(
													idx,
													'title',
													v
												)
											}
											placeholder={ __(
												'Nhập câu hỏi…',
												'laca'
											) }
										/>
										<div className="rank-math-answer lacadev-faq-answer">
											{ q.imageUrl && (
												<img
													src={ q.imageUrl }
													alt={ stripHtml( q.title ) }
												/>
											) }
											<RichText
												tagName="p"
												value={ q.content }
												onChange={ ( v ) =>
													updateQuestion(
														idx,
														'content',
														v
													)
												}
												placeholder={ __(
													'Nhập câu trả lời…',
													'laca'
												) }
											/>
										</div>
									</>
								) }
							</ItemTag>
						);
					} ) }
				</ListTag>
			</div>
		</>
	);
}
