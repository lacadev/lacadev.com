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
	SelectControl,
	RangeControl,
	CheckboxControl,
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
		title,
		description,
		categoryIds,
		orderBy,
		countDesktop,
		countMobile,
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
				} ) );
		},
		[ postType ]
	);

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

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước dự án', 'laca' ) }
					style={ {
						width: '100%',
						height: 'auto',
						display: 'block',
					} }
				/>
			</div>
		);
	}

	const effectiveTermIds =
		termIds && termIds.length > 0 ? termIds : categoryIds || [];

	const toggleCategory = ( id ) => {
		const newList = [ ...effectiveTermIds ];
		if ( newList.includes( id ) ) {
			const index = newList.indexOf( id );
			newList.splice( index, 1 );
		} else {
			newList.push( id );
		}
		setAttributes( { termIds: newList, categoryIds: [] } );
	};

	const renderTermPicker = () => {
		if ( ! taxonomy ) {
			return <p>{ __( 'Chọn taxonomy để bật tab.', 'laca' ) }</p>;
		}

		if ( ! terms ) {
			return <Spinner />;
		}

		return (
			<div
				style={ {
					maxHeight: '200px',
					overflowY: 'auto',
					border: '1px solid #ddd',
					padding: '10px',
					marginBottom: '15px',
				} }
			>
				{ terms.map( ( cat ) => (
					<CheckboxControl
						key={ cat.id }
						label={ decodeEntities( cat.name ) }
						checked={ effectiveTermIds.includes( cat.id ) }
						onChange={ () => toggleCategory( cat.id ) }
					/>
				) ) }
			</div>
		);
	};

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Cấu hình Project Block', 'laca' ) }>
					<SelectControl
						label={ __( 'Post Type', 'laca' ) }
						value={ postType }
						options={ postTypes }
						onChange={ ( value ) => {
							setAttributes( {
								postType: value,
								taxonomy: '',
								termIds: [],
								categoryIds: [],
							} );
						} }
					/>
					<SelectControl
						label={ __( 'Taxonomy (Tab)', 'laca' ) }
						value={ taxonomy }
						options={ [
							{
								label: __( 'Không dùng tab', 'laca' ),
								value: '',
							},
							...taxonomies,
						] }
						onChange={ ( value ) =>
							setAttributes( {
								taxonomy: value,
								termIds: [],
								categoryIds: [],
							} )
						}
					/>
					<TextControl
						label={ __( 'Tiêu đề block', 'laca' ) }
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
					<hr />

					<p>
						<strong>
							{ __( 'Chọn danh mục hiển thị (Tab)', 'laca' ) }
						</strong>
					</p>
					{ renderTermPicker() }

					<SelectControl
						label={ __( 'Sắp xếp theo', 'laca' ) }
						value={ orderBy }
						options={ [
							{ label: __( 'Mới nhất', 'laca' ), value: 'date' },
							{
								label: __( 'Ngẫu nhiên', 'laca' ),
								value: 'rand',
							},
							{
								label: __( 'Dự án thực tế', 'laca' ),
								value: 'hand_made',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { orderBy: value } )
						}
					/>

					<RangeControl
						label={ __( 'Số lượng hiển thị (Desktop)', 'laca' ) }
						value={ countDesktop }
						onChange={ ( value ) =>
							setAttributes( { countDesktop: value } )
						}
						min={ 1 }
						max={ 20 }
					/>

					<RangeControl
						label={ __( 'Số lượng hiển thị (Mobile)', 'laca' ) }
						value={ countMobile }
						onChange={ ( value ) =>
							setAttributes( { countMobile: value } )
						}
						min={ 1 }
						max={ 20 }
					/>

					<hr />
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
							{ __( 'Nhập URL:', 'laca' ) }
						</div>
						<URLInput
							value={ buttonUrl }
							onChange={ ( value ) =>
								setAttributes( { buttonUrl: value } )
							}
						/>
					</div>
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
