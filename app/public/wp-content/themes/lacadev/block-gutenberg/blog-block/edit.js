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
	CheckboxControl,
	RangeControl,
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
		mode,
		orderBy,
		categoryIds,
		postIds,
		count,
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

	const manualPosts = useSelect(
		( select ) => {
			if ( mode !== 'manual' ) {
				return [];
			}
			return select( coreStore ).getEntityRecords( 'postType', postType, {
				per_page: 50,
				status: 'publish',
			} );
		},
		[ postType, mode ]
	);

	if (
		( __unstableIsPreviewMode ?? false ) ||
		( attributes.__isPreview ?? false )
	) {
		return (
			<div style={ { width: '100%', lineHeight: 0 } }>
				<img
					src={ previewImage }
					alt={ __( 'Xem trước danh sách bài viết', 'laca' ) }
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

	const renderTermPicker = () => {
		if ( ! taxonomy ) {
			return <p>{ __( 'Chọn taxonomy để bật bộ lọc.', 'laca' ) }</p>;
		}

		if ( ! terms ) {
			return <Spinner />;
		}

		return (
			<div
				style={ {
					maxHeight: '150px',
					overflowY: 'auto',
					border: '1px solid #ddd',
					padding: '10px',
					marginBottom: '15px',
				} }
			>
				{ terms.map( ( term ) => (
					<CheckboxControl
						key={ term.id }
						label={ decodeEntities( term.name ) }
						checked={ effectiveTermIds.includes( term.id ) }
						onChange={ () =>
							setAttributes( {
								termIds: toggleItem(
									effectiveTermIds,
									term.id
								),
								categoryIds: [],
							} )
						}
					/>
				) ) }
			</div>
		);
	};

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Cấu hình Blog', 'laca' ) }>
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
								postIds: [],
							} );
						} }
					/>
					<SelectControl
						label={ __( 'Taxonomy (lọc)', 'laca' ) }
						value={ taxonomy }
						options={ [
							{ label: __( 'Không lọc', 'laca' ), value: '' },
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
					<SelectControl
						label={ __( 'Chế độ hiển thị', 'laca' ) }
						value={ mode }
						options={ [
							{
								label: __( 'Tự động (Auto)', 'laca' ),
								value: 'auto',
							},
							{
								label: __( 'Thủ công (Manual)', 'laca' ),
								value: 'manual',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { mode: value } )
						}
					/>

					{ mode === 'auto' && (
						<>
							<p>
								<strong>
									{ __( 'Lọc theo taxonomy:', 'laca' ) }
								</strong>
							</p>
							{ renderTermPicker() }

							<SelectControl
								label={ __( 'Sắp xếp theo', 'laca' ) }
								value={ orderBy }
								options={ [
									{
										label: __( 'Mới nhất', 'laca' ),
										value: 'date',
									},
									{
										label: __( 'Ngẫu nhiên', 'laca' ),
										value: 'rand',
									},
									{
										label: __(
											'Nhiều bình luận nhất (Proxy Popularity)',
											'laca'
										),
										value: 'comment_count',
									},
								] }
								onChange={ ( value ) =>
									setAttributes( { orderBy: value } )
								}
							/>
							<RangeControl
								label={ __( 'Số lượng bài viết', 'laca' ) }
								value={ count }
								onChange={ ( value ) =>
									setAttributes( { count: value } )
								}
								min={ 1 }
								max={ 12 }
							/>
						</>
					) }

					{ mode === 'manual' && (
						<div className="manual-selection">
							<p>
								<strong>
									{ __( 'Chọn nội dung hiển thị:', 'laca' ) }
								</strong>
							</p>
							{ ! manualPosts ? (
								<Spinner />
							) : (
								<div
									style={ {
										maxHeight: '300px',
										overflowY: 'auto',
										border: '1px solid #ddd',
										padding: '10px',
									} }
								>
									{ manualPosts.map( ( post ) => (
										<CheckboxControl
											key={ post.id }
											label={ decodeEntities(
												post.title?.rendered ||
													'#' + post.id
											) }
											checked={ postIds.includes(
												post.id
											) }
											onChange={ () =>
												setAttributes( {
													postIds: toggleItem(
														postIds,
														post.id
													),
												} )
											}
										/>
									) ) }
								</div>
							) }
						</div>
					) }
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
