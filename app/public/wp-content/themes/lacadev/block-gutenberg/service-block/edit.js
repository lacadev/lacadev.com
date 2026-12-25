import { __ } from '@wordpress/i18n';
import { decodeEntities } from '@wordpress/html-entities';
import {
	useBlockProps,
	InspectorControls,
	URLInput,
	useBlockEditContext,
} from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	TextareaControl,
	CheckboxControl,
	SelectControl,
	Disabled,
	Spinner,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';
import previewImage from './preview.png';

export default function Edit( { attributes, setAttributes } ) {
	const { __unstableIsPreviewMode } = useBlockEditContext();
	const {
		postType,
		taxonomy,
		termIds,
		mode,
		postIds,
		serviceIds,
		title,
		description,
		buttonText,
		buttonUrl,
	} = attributes;

	const blockProps = useBlockProps();

	const postTypes = useSelect( ( select ) => {
		const core = select( coreStore );
		const types = core.getPostTypes
			? core.getPostTypes( { per_page: -1 } )
			: [];
		return ( types || [] )
			.filter( ( t ) => t.viewable )
			.map( ( t ) => ( {
				label: decodeEntities( t.labels?.singular_name || t.name ),
				value: t.slug,
			} ) );
	}, [] );

	const taxonomies = useSelect(
		( select ) => {
			const core = select( coreStore );
			const list = core.getTaxonomies
				? core.getTaxonomies( { per_page: -1 } )
				: [];
			return ( list || [] )
				.filter(
					( t ) =>
						Array.isArray( t.types ) && t.types.includes( postType )
				)
				.map( ( t ) => ( {
					label: decodeEntities( t.labels?.singular_name || t.name ),
					value: t.slug,
					restBase: t.rest_base || t.slug,
				} ) );
		},
		[ postType ]
	);

	const selectedTax = taxonomies.find( ( t ) => t.value === taxonomy );
	const taxonomyRestBase = selectedTax?.restBase || taxonomy;

	const terms = useSelect(
		( select ) => {
			if ( ! taxonomy ) {
				return [];
			}
			return select( coreStore ).getEntityRecords( 'taxonomy', taxonomy, {
				per_page: -1,
				hide_empty: true,
			} );
		},
		[ taxonomy ]
	);

	const posts = useSelect(
		( select ) => {
			const query = {
				per_page: 50,
				status: 'publish',
			};

			if ( mode !== 'manual' && taxonomy && termIds?.length > 0 ) {
				query[ taxonomyRestBase ] = termIds
					.map( ( id ) => String( id ) )
					.join( ',' );
			}

			return select( coreStore ).getEntityRecords(
				'postType',
				postType,
				query
			);
		},
		[ postType, mode, taxonomy, termIds, taxonomyRestBase ]
	);

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước danh sách dịch vụ', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const effectivePostIds =
		postIds && postIds.length > 0 ? postIds : serviceIds || [];

	const toggleItem = ( list, id ) => {
		const newList = [ ...list ];
		if ( newList.includes( id ) ) {
			const index = newList.indexOf( id );
			newList.splice( index, 1 );
		} else {
			newList.push( id );
		}
		return newList;
	};

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Cấu hình Dịch vụ', 'laca' ) }>
					<SelectControl
						label={ __( 'Post Type', 'laca' ) }
						value={ postType }
						options={ postTypes }
						onChange={ ( value ) => {
							setAttributes( {
								postType: value,
								taxonomy: '',
								termIds: [],
								mode: 'manual',
								postIds: [],
								serviceIds: [],
							} );
						} }
					/>
					<SelectControl
						label={ __( 'Chế độ hiển thị', 'laca' ) }
						value={ mode }
						options={ [
							{
								label: __( 'Thủ công (Manual)', 'laca' ),
								value: 'manual',
							},
							{
								label: __( 'Tự động (Auto)', 'laca' ),
								value: 'auto',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( {
								mode: value,
								postIds: [],
								serviceIds: [],
							} )
						}
					/>
					<SelectControl
						label={ __( 'Taxonomy (lọc)', 'laca' ) }
						value={ taxonomy }
						options={ [
							{ label: __( 'Không lọc', 'laca' ), value: '' },
							...taxonomies.map( ( t ) => ( {
								label: t.label,
								value: t.value,
							} ) ),
						] }
						onChange={ ( value ) =>
							setAttributes( {
								taxonomy: value,
								termIds: [],
							} )
						}
					/>
					{ mode === 'auto' && taxonomy && (
						<>
							<p>
								<strong>
									{ __( 'Lọc theo taxonomy:', 'laca' ) }
								</strong>
							</p>
							{ ! terms ? (
								<Spinner />
							) : (
								<div
									style={ {
										maxHeight: '200px',
										overflowY: 'auto',
										border: '1px solid #ddd',
										padding: '10px',
										marginBottom: '15px',
									} }
								>
									{ terms.map( ( term ) => (
										<CheckboxControl
											key={ term.id }
											label={ decodeEntities(
												term.name
											) }
											checked={ termIds.includes(
												term.id
											) }
											onChange={ () =>
												setAttributes( {
													termIds: toggleItem(
														termIds,
														term.id
													),
												} )
											}
										/>
									) ) }
								</div>
							) }
						</>
					) }
					<TextControl
						label={ __( 'Tiêu đề', 'laca' ) }
						value={ title }
						onChange={ ( value ) =>
							setAttributes( { title: value } )
						}
					/>
					<TextareaControl
						label={ __( 'Mô tả block', 'laca' ) }
						value={ description }
						onChange={ ( value ) =>
							setAttributes( { description: value } )
						}
						rows={ 3 }
					/>
					<hr style={ { margin: '20px 0' } } />
					<p>
						<strong>{ __( 'Cấu hình Button:', 'laca' ) }</strong>
					</p>
					<TextControl
						label={ __( 'Nội dung button', 'laca' ) }
						value={ buttonText }
						onChange={ ( value ) =>
							setAttributes( { buttonText: value } )
						}
					/>
					<div style={ { marginBottom: '15px' } }>
						<div
							style={ { display: 'block', marginBottom: '5px' } }
						>
							{ __(
								'Nhập URL (chọn page hoặc nhập thủ công):',
								'laca'
							) }
						</div>
						<URLInput
							value={ buttonUrl }
							onChange={ ( value ) =>
								setAttributes( { buttonUrl: value } )
							}
						/>
					</div>
					<hr style={ { margin: '20px 0' } } />
					<p>
						<strong>
							{ __( 'Chọn nội dung hiển thị:', 'laca' ) }
						</strong>
					</p>
					{ ! posts ? (
						<Spinner />
					) : (
						<div
							style={ { maxHeight: '300px', overflowY: 'auto' } }
						>
							{ posts.map( ( item ) => (
								<CheckboxControl
									key={ item.id }
									label={ decodeEntities(
										item.title?.rendered || '#' + item.id
									) }
									checked={ effectivePostIds.includes(
										item.id
									) }
									onChange={ () =>
										setAttributes( {
											postIds: toggleItem(
												effectivePostIds,
												item.id
											),
											serviceIds: [],
										} )
									}
								/>
							) ) }
						</div>
					) }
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
