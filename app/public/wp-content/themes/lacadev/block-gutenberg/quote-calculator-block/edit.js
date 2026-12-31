import { __, sprintf } from '@wordpress/i18n';
import { useState, useEffect, useRef } from '@wordpress/element';
import {
	useBlockProps,
	InspectorControls,
	RichText,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
	Button,
	Flex,
	FlexBlock,
} from '@wordpress/components';

function getSurfaceClass( surface ) {
	if ( surface === 'alt' ) {
		return ' ed-section--alt';
	}
	if ( surface === 'ink' ) {
		return ' ed-section--ink';
	}
	return '';
}

function toNum( v ) {
	const parsed = parseFloat( String( v ).replace( ',', '.' ) );
	return Number.isNaN( parsed ) ? 0 : parsed;
}

function fmtNum( n ) {
	const val = toNum( n );
	const rounded = Math.round( val * 100 ) / 100;
	return String( rounded );
}

function makeItemKey( prefix, items ) {
	const base = `${ prefix }-${ Date.now().toString( 36 ) }`;
	const existing = new Set(
		( Array.isArray( items ) ? items : [] ).map( ( item ) => item.key )
	);
	let candidate = base;
	let suffix = 1;
	while ( existing.has( candidate ) ) {
		candidate = `${ base }-${ suffix }`;
		suffix += 1;
	}
	return candidate;
}

function getDefaultProjectTypes() {
	return [
		{
			key: 'landing',
			label: __( 'Landing page', 'laca' ),
			min: 15,
			max: 20,
			unit: 'project',
		},
		{
			key: 'company',
			label: __( 'Website giới thiệu', 'laca' ),
			min: 15,
			max: 25,
			unit: 'project',
		},
		{
			key: 'shop',
			label: __( 'Website bán hàng', 'laca' ),
			min: 25,
			max: 40,
			unit: 'project',
		},
		{
			key: 'branding',
			label: __( 'Nhận diện thương hiệu', 'laca' ),
			min: 8,
			max: 25,
			unit: 'project',
		},
		{
			key: 'seo',
			label: __( 'SEO hằng tháng', 'laca' ),
			min: 5,
			max: 15,
			unit: 'month',
		},
	];
}

function getDefaultFeatures() {
	return [
		{
			key: 'shop',
			label: __( 'Giỏ hàng & thanh toán', 'laca' ),
			min: 5,
			max: 8,
		},
		{
			key: 'blog',
			label: __( 'Blog / Ghi chép', 'laca' ),
			min: 2,
			max: 3,
		},
		{
			key: 'booking',
			label: __( 'Đặt lịch hẹn', 'laca' ),
			min: 4,
			max: 6,
		},
		{
			key: 'chatbot',
			label: __( 'Trợ lý AI / Chatbot', 'laca' ),
			min: 3,
			max: 5,
		},
	];
}

function FreeNumberControl( {
	label,
	value,
	onChange,
	help,
	placeholder,
	emptyWhenZero = false,
} ) {
	const formatDisplay = ( v ) => {
		if ( v === undefined || v === null || v === '' ) {
			return '';
		}
		if ( emptyWhenZero && toNum( v ) <= 0 ) {
			return '';
		}
		return String( v );
	};

	const [ raw, setRaw ] = useState( () => formatDisplay( value ) );
	const focusedRef = useRef( false );

	useEffect( () => {
		if ( ! focusedRef.current ) {
			if ( value === undefined || value === null || value === '' ) {
				setRaw( '' );
			} else if ( emptyWhenZero && toNum( value ) <= 0 ) {
				setRaw( '' );
			} else {
				setRaw( String( value ) );
			}
		}
	}, [ value, emptyWhenZero ] );

	return (
		<TextControl
			label={ label }
			help={ help }
			placeholder={ placeholder }
			type="number"
			step="any"
			value={ raw }
			onFocus={ () => {
				focusedRef.current = true;
			} }
			onBlur={ () => {
				focusedRef.current = false;
				const parsed = toNum( raw );
				setRaw( emptyWhenZero && parsed <= 0 ? '' : String( parsed ) );
			} }
			onChange={ ( next ) => {
				setRaw( next );
				onChange( toNum( next ) );
			} }
		/>
	);
}

function formatPriceRange( min, max, unit ) {
	const minVal = toNum( min );
	const maxVal = toNum( max );
	if ( minVal > 0 && maxVal <= 0 ) {
		const minStr = fmtNum( minVal );
		if ( unit === 'month' ) {
			return sprintf(
				/* translators: %s: minimum price in million VND per month */
				__( 'từ %s tr / tháng', 'laca' ),
				minStr
			);
		}
		return sprintf(
			/* translators: %s: minimum price in million VND */
			__( 'từ %s tr', 'laca' ),
			minStr
		);
	}
	const lo = maxVal > 0 && maxVal < minVal ? maxVal : minVal;
	const hi = maxVal > 0 && maxVal < minVal ? minVal : maxVal;
	const minStr = fmtNum( lo );
	const maxStr = fmtNum( hi );
	const rangeStr = minStr === maxStr ? minStr : `${ minStr }–${ maxStr }`;
	if ( unit === 'month' ) {
		return sprintf(
			/* translators: %s: price or range in million VND per month */
			__( '%s tr / tháng', 'laca' ),
			rangeStr
		);
	}
	return sprintf(
		/* translators: %s: price or range in million VND */
		__( '%s tr', 'laca' ),
		rangeStr
	);
}

export default function Edit( { attributes, setAttributes } ) {
	const {
		eyebrow = '',
		title = '',
		lead = '',
		note = '',
		surface = 'default',
		extraPagePrice = 1,
		extraPagesMax = 15,
		extraPageLabel = '',
		showMultilingual = true,
		multilingualLabel = '',
		multilingualMultiplier = 1.25,
		showBranding = true,
		brandingLabel = '',
		brandingMin = 8,
		brandingMax = 15,
		showRush = true,
		rushLabel = '',
		rushMultiplier = 1.3,
		projectTypes = [],
		features = [],
	} = attributes;

	const [ openProjectTypes, setOpenProjectTypes ] = useState( {} );
	const [ openFeatures, setOpenFeatures ] = useState( {} );
	const initializedRef = useRef( false );

	useEffect( () => {
		if ( initializedRef.current ) {
			return;
		}
		initializedRef.current = true;
		const patch = {};
		if ( ! Array.isArray( projectTypes ) || projectTypes.length === 0 ) {
			patch.projectTypes = getDefaultProjectTypes();
		}
		if ( ! Array.isArray( features ) || features.length === 0 ) {
			patch.features = getDefaultFeatures();
		}
		if ( Object.keys( patch ).length > 0 ) {
			setAttributes( patch );
		}
	}, [ projectTypes, features, setAttributes ] );

	const blockProps = useBlockProps( {
		className: `ed-section${ getSurfaceClass(
			surface
		) } block-quote-calculator`,
	} );

	const safeProjectTypes = Array.isArray( projectTypes ) ? projectTypes : [];
	const safeFeatures = Array.isArray( features ) ? features : [];

	const updateProjectType = ( idx, field, val ) => {
		setAttributes( {
			projectTypes: safeProjectTypes.map( ( item, i ) =>
				i === idx ? { ...item, [ field ]: val } : item
			),
		} );
	};

	const moveProjectType = ( idx, dir ) => {
		const target = idx + dir;
		if ( target < 0 || target >= safeProjectTypes.length ) {
			return;
		}
		const next = [ ...safeProjectTypes ];
		[ next[ idx ], next[ target ] ] = [ next[ target ], next[ idx ] ];
		setAttributes( { projectTypes: next } );
	};

	const removeProjectType = ( idx ) => {
		setAttributes( {
			projectTypes: safeProjectTypes.filter( ( _, i ) => i !== idx ),
		} );
	};

	const addProjectType = () => {
		const key = makeItemKey( 'pt', safeProjectTypes );
		setAttributes( {
			projectTypes: [
				...safeProjectTypes,
				{
					key,
					label: __( 'Loại dự án mới', 'laca' ),
					min: 10,
					max: 20,
					unit: 'project',
				},
			],
		} );
		setOpenProjectTypes( ( prev ) => ( { ...prev, [ key ]: true } ) );
	};

	const updateFeature = ( idx, field, val ) => {
		setAttributes( {
			features: safeFeatures.map( ( item, i ) =>
				i === idx ? { ...item, [ field ]: val } : item
			),
		} );
	};

	const moveFeature = ( idx, dir ) => {
		const target = idx + dir;
		if ( target < 0 || target >= safeFeatures.length ) {
			return;
		}
		const next = [ ...safeFeatures ];
		[ next[ idx ], next[ target ] ] = [ next[ target ], next[ idx ] ];
		setAttributes( { features: next } );
	};

	const removeFeature = ( idx ) => {
		setAttributes( {
			features: safeFeatures.filter( ( _, i ) => i !== idx ),
		} );
	};

	const addFeature = () => {
		const key = makeItemKey( 'ft', safeFeatures );
		setAttributes( {
			features: [
				...safeFeatures,
				{
					key,
					label: __( 'Tính năng mới', 'laca' ),
					min: 2,
					max: 5,
				},
			],
		} );
		setOpenFeatures( ( prev ) => ( { ...prev, [ key ]: true } ) );
	};

	const unitOptions = [
		{ label: __( 'Dự án', 'laca' ), value: 'project' },
		{ label: __( 'Tháng', 'laca' ), value: 'month' },
	];

	const defaultExtraPageLabel = __(
		'Số trang thêm ngoài khung cơ bản',
		'laca'
	);
	const defaultMultiLabel = __( 'Đa ngôn ngữ (VI + EN)', 'laca' );
	const defaultBrandingLabel = __( 'Thêm gói nhận diện thương hiệu', 'laca' );
	const defaultRushLabel = sprintf(
		/* translators: %s: rush multiplier */
		__( 'Cần làm gấp (×%s)', 'laca' ),
		fmtNum( rushMultiplier > 0 ? rushMultiplier : 1 )
	);

	const previewSteps = [];
	let stepNum = 0;

	if ( safeProjectTypes.length > 0 ) {
		stepNum += 1;
		previewSteps.push( {
			id: 'projects',
			label: `${ String( stepNum ).padStart( 2, '0' ) }. ${ __(
				'Loại dự án',
				'laca'
			) }`,
			chips: safeProjectTypes.map( ( pt, idx ) => ( {
				key: pt.key || `pt-${ idx }`,
				text: pt.label || __( '(Chưa đặt tên)', 'laca' ),
				price: formatPriceRange( pt.min, pt.max, pt.unit ),
				active: idx === 0,
			} ) ),
		} );
	}

	const pagesMaxInt = Math.max( 0, Math.round( toNum( extraPagesMax ) ) );
	if ( pagesMaxInt > 0 ) {
		stepNum += 1;
		previewSteps.push( {
			id: 'pages',
			label: `${ String( stepNum ).padStart( 2, '0' ) }. ${
				extraPageLabel.trim() || defaultExtraPageLabel
			}`,
			summary: sprintf(
				/* translators: 1: max extra pages, 2: price per page in million VND */
				__( 'Thanh kéo 0–%1$d trang · %2$s tr / trang', 'laca' ),
				pagesMaxInt,
				fmtNum( extraPagePrice )
			),
		} );
	}

	if ( safeFeatures.length > 0 ) {
		stepNum += 1;
		previewSteps.push( {
			id: 'features',
			label: `${ String( stepNum ).padStart( 2, '0' ) }. ${ __(
				'Tính năng bổ sung',
				'laca'
			) }`,
			chips: safeFeatures.map( ( ft, idx ) => ( {
				key: ft.key || `ft-${ idx }`,
				text: ft.label || __( '(Chưa đặt tên)', 'laca' ),
				price: `+${ formatPriceRange( ft.min, ft.max, 'project' ) }`,
				active: false,
			} ) ),
		} );
	}

	const activeOptions = [];
	if ( showMultilingual ) {
		activeOptions.push( {
			key: 'multilingual',
			text: multilingualLabel.trim() || defaultMultiLabel,
			price: `×${ fmtNum(
				multilingualMultiplier > 0 ? multilingualMultiplier : 1
			) }`,
		} );
	}
	if ( showBranding ) {
		activeOptions.push( {
			key: 'branding',
			text: brandingLabel.trim() || defaultBrandingLabel,
			price: `+${ formatPriceRange(
				brandingMin,
				brandingMax,
				'project'
			) }`,
		} );
	}
	if ( showRush ) {
		activeOptions.push( {
			key: 'rush',
			text: rushLabel.trim() || defaultRushLabel,
			price:
				rushLabel.trim() !== ''
					? `×${ fmtNum( rushMultiplier > 0 ? rushMultiplier : 1 ) }`
					: '',
		} );
	}
	if ( activeOptions.length > 0 ) {
		stepNum += 1;
		previewSteps.push( {
			id: 'options',
			label: `${ String( stepNum ).padStart( 2, '0' ) }. ${ __(
				'Tuỳ chọn thêm',
				'laca'
			) }`,
			chips: activeOptions,
		} );
	}

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Loại dự án', 'laca' ) }
					initialOpen={ true }
				>
					<p className="components-base-control__help">
						{ __(
							'Mục đầu tiên trong danh sách sẽ được chọn sẵn ngoài trang.',
							'laca'
						) }
					</p>
					{ safeProjectTypes.map( ( pt, idx ) => {
						const itemKey = pt.key || `pt-${ idx }`;
						const isOpen = !! openProjectTypes[ itemKey ];
						const headerLabel =
							pt.label && pt.label.trim() !== ''
								? pt.label
								: sprintf(
										/* translators: %d: item number */
										__( 'Mục %d', 'laca' ),
										idx + 1
								  );
						const headerSummary = `${ headerLabel } — ${ formatPriceRange(
							pt.min,
							pt.max,
							pt.unit
						) }`;

						return (
							<div key={ itemKey } className="ed-repeater-card">
								<div className="ed-repeater-card__head">
									<Button
										variant="tertiary"
										className="ed-repeater-card__toggle"
										onClick={ () =>
											setOpenProjectTypes( ( prev ) => ( {
												...prev,
												[ itemKey ]: ! prev[ itemKey ],
											} ) )
										}
									>
										<span>
											{ `${
												isOpen ? '▾' : '▸'
											} ${ headerSummary }` }
										</span>
									</Button>
								</div>
								{ isOpen && (
									<div className="ed-repeater-card__body">
										<TextControl
											label={ __( 'Tên', 'laca' ) }
											value={ pt.label || '' }
											onChange={ ( val ) =>
												updateProjectType(
													idx,
													'label',
													val
												)
											}
										/>
										<Flex gap={ 2 } align="flex-start">
											<FlexBlock>
												<FreeNumberControl
													label={ __(
														'Giá thấp (triệu)',
														'laca'
													) }
													value={ pt.min }
													onChange={ ( val ) =>
														updateProjectType(
															idx,
															'min',
															val
														)
													}
												/>
											</FlexBlock>
											<FlexBlock>
												<FreeNumberControl
													label={ __(
														'Giá cao (triệu)',
														'laca'
													) }
													placeholder={ __(
														'Không giới hạn',
														'laca'
													) }
													help={ __(
														'Để trống hoặc 0 để hiển thị "Từ … triệu".',
														'laca'
													) }
													emptyWhenZero={ true }
													value={ pt.max }
													onChange={ ( val ) =>
														updateProjectType(
															idx,
															'max',
															val
														)
													}
												/>
											</FlexBlock>
										</Flex>
										<SelectControl
											label={ __( 'Tính theo', 'laca' ) }
											value={ pt.unit || 'project' }
											options={ unitOptions }
											onChange={ ( val ) =>
												updateProjectType(
													idx,
													'unit',
													val
												)
											}
										/>
										<div className="ed-repeater-card__actions">
											<Button
												size="small"
												variant="secondary"
												disabled={ idx === 0 }
												onClick={ () =>
													moveProjectType( idx, -1 )
												}
											>
												{ __( 'Lên', 'laca' ) }
											</Button>
											<Button
												size="small"
												variant="secondary"
												disabled={
													idx ===
													safeProjectTypes.length - 1
												}
												onClick={ () =>
													moveProjectType( idx, 1 )
												}
											>
												{ __( 'Xuống', 'laca' ) }
											</Button>
											<Button
												size="small"
												isDestructive
												onClick={ () =>
													removeProjectType( idx )
												}
											>
												{ __( 'Xoá mục', 'laca' ) }
											</Button>
										</div>
									</div>
								) }
							</div>
						);
					} ) }
					<Button
						variant="secondary"
						onClick={ addProjectType }
						style={ { width: '100%', justifyContent: 'center' } }
					>
						{ __( '+ Thêm loại dự án', 'laca' ) }
					</Button>
				</PanelBody>

				<PanelBody
					title={ __( 'Tính năng bổ sung', 'laca' ) }
					initialOpen={ false }
				>
					{ safeFeatures.map( ( ft, idx ) => {
						const itemKey = ft.key || `ft-${ idx }`;
						const isOpen = !! openFeatures[ itemKey ];
						const headerLabel =
							ft.label && ft.label.trim() !== ''
								? ft.label
								: sprintf(
										/* translators: %d: item number */
										__( 'Mục %d', 'laca' ),
										idx + 1
								  );
						const headerSummary = `${ headerLabel } — ${ formatPriceRange(
							ft.min,
							ft.max,
							'project'
						) }`;

						return (
							<div key={ itemKey } className="ed-repeater-card">
								<div className="ed-repeater-card__head">
									<Button
										variant="tertiary"
										className="ed-repeater-card__toggle"
										onClick={ () =>
											setOpenFeatures( ( prev ) => ( {
												...prev,
												[ itemKey ]: ! prev[ itemKey ],
											} ) )
										}
									>
										<span>
											{ `${
												isOpen ? '▾' : '▸'
											} ${ headerSummary }` }
										</span>
									</Button>
								</div>
								{ isOpen && (
									<div className="ed-repeater-card__body">
										<TextControl
											label={ __( 'Tên', 'laca' ) }
											value={ ft.label || '' }
											onChange={ ( val ) =>
												updateFeature(
													idx,
													'label',
													val
												)
											}
										/>
										<Flex gap={ 2 } align="flex-start">
											<FlexBlock>
												<FreeNumberControl
													label={ __(
														'Giá thấp (triệu)',
														'laca'
													) }
													value={ ft.min }
													onChange={ ( val ) =>
														updateFeature(
															idx,
															'min',
															val
														)
													}
												/>
											</FlexBlock>
											<FlexBlock>
												<FreeNumberControl
													label={ __(
														'Giá cao (triệu)',
														'laca'
													) }
													placeholder={ __(
														'Không giới hạn',
														'laca'
													) }
													help={ __(
														'Để trống hoặc 0 để hiển thị "Từ … triệu".',
														'laca'
													) }
													emptyWhenZero={ true }
													value={ ft.max }
													onChange={ ( val ) =>
														updateFeature(
															idx,
															'max',
															val
														)
													}
												/>
											</FlexBlock>
										</Flex>
										<div className="ed-repeater-card__actions">
											<Button
												size="small"
												variant="secondary"
												disabled={ idx === 0 }
												onClick={ () =>
													moveFeature( idx, -1 )
												}
											>
												{ __( 'Lên', 'laca' ) }
											</Button>
											<Button
												size="small"
												variant="secondary"
												disabled={
													idx ===
													safeFeatures.length - 1
												}
												onClick={ () =>
													moveFeature( idx, 1 )
												}
											>
												{ __( 'Xuống', 'laca' ) }
											</Button>
											<Button
												size="small"
												isDestructive
												onClick={ () =>
													removeFeature( idx )
												}
											>
												{ __( 'Xoá mục', 'laca' ) }
											</Button>
										</div>
									</div>
								) }
							</div>
						);
					} ) }
					<Button
						variant="secondary"
						onClick={ addFeature }
						style={ { width: '100%', justifyContent: 'center' } }
					>
						{ __( '+ Thêm tính năng', 'laca' ) }
					</Button>
				</PanelBody>

				<PanelBody
					title={ __( 'Trang thêm', 'laca' ) }
					initialOpen={ false }
				>
					<FreeNumberControl
						label={ __( 'Đơn giá mỗi trang (triệu)', 'laca' ) }
						value={ extraPagePrice }
						onChange={ ( val ) =>
							setAttributes( { extraPagePrice: val } )
						}
					/>
					<FreeNumberControl
						label={ __( 'Số trang tối đa trên thanh kéo', 'laca' ) }
						help={ __( 'Nhập 0 để ẩn bước này.', 'laca' ) }
						value={ extraPagesMax }
						onChange={ ( val ) =>
							setAttributes( { extraPagesMax: val } )
						}
					/>
					<TextControl
						label={ __( 'Nhãn bước', 'laca' ) }
						value={ extraPageLabel }
						placeholder={ defaultExtraPageLabel }
						onChange={ ( val ) =>
							setAttributes( { extraPageLabel: val } )
						}
					/>
				</PanelBody>

				<PanelBody
					title={ __( 'Tuỳ chọn thêm', 'laca' ) }
					initialOpen={ false }
				>
					<ToggleControl
						label={ __( 'Hiện tuỳ chọn đa ngôn ngữ', 'laca' ) }
						checked={ !! showMultilingual }
						onChange={ ( val ) =>
							setAttributes( { showMultilingual: val } )
						}
					/>
					{ showMultilingual && (
						<>
							<TextControl
								label={ __( 'Nhãn đa ngôn ngữ', 'laca' ) }
								value={ multilingualLabel }
								placeholder={ defaultMultiLabel }
								onChange={ ( val ) =>
									setAttributes( { multilingualLabel: val } )
								}
							/>
							<FreeNumberControl
								label={ __( 'Hệ số nhân', 'laca' ) }
								value={ multilingualMultiplier }
								onChange={ ( val ) =>
									setAttributes( {
										multilingualMultiplier: val,
									} )
								}
							/>
						</>
					) }

					<ToggleControl
						label={ __( 'Hiện gói nhận diện đi kèm', 'laca' ) }
						checked={ !! showBranding }
						onChange={ ( val ) =>
							setAttributes( { showBranding: val } )
						}
					/>
					{ showBranding && (
						<>
							<TextControl
								label={ __( 'Nhãn gói nhận diện', 'laca' ) }
								value={ brandingLabel }
								placeholder={ defaultBrandingLabel }
								onChange={ ( val ) =>
									setAttributes( { brandingLabel: val } )
								}
							/>
							<Flex gap={ 2 } align="flex-start">
								<FlexBlock>
									<FreeNumberControl
										label={ __(
											'Giá thấp (triệu)',
											'laca'
										) }
										value={ brandingMin }
										onChange={ ( val ) =>
											setAttributes( {
												brandingMin: val,
											} )
										}
									/>
								</FlexBlock>
								<FlexBlock>
									<FreeNumberControl
										label={ __(
											'Giá cao (triệu)',
											'laca'
										) }
										placeholder={ __(
											'Không giới hạn',
											'laca'
										) }
										help={ __(
											'Để trống hoặc 0 để hiển thị "Từ … triệu".',
											'laca'
										) }
										emptyWhenZero={ true }
										value={ brandingMax }
										onChange={ ( val ) =>
											setAttributes( {
												brandingMax: val,
											} )
										}
									/>
								</FlexBlock>
							</Flex>
						</>
					) }

					<ToggleControl
						label={ __( 'Hiện tuỳ chọn làm gấp', 'laca' ) }
						checked={ !! showRush }
						onChange={ ( val ) =>
							setAttributes( { showRush: val } )
						}
					/>
					{ showRush && (
						<>
							<TextControl
								label={ __( 'Nhãn làm gấp', 'laca' ) }
								value={ rushLabel }
								placeholder={ defaultRushLabel }
								onChange={ ( val ) =>
									setAttributes( { rushLabel: val } )
								}
							/>
							<FreeNumberControl
								label={ __( 'Hệ số nhân', 'laca' ) }
								value={ rushMultiplier }
								onChange={ ( val ) =>
									setAttributes( { rushMultiplier: val } )
								}
							/>
						</>
					) }
				</PanelBody>

				<PanelBody
					title={ __( 'Hiển thị', 'laca' ) }
					initialOpen={ false }
				>
					<TextControl
						label={ __( 'Ghi chú cuối bảng tính', 'laca' ) }
						value={ note }
						placeholder={ __(
							'Giá tham khảo, báo giá chính thức sau khi trao đổi.',
							'laca'
						) }
						onChange={ ( val ) => setAttributes( { note: val } ) }
					/>
					<SelectControl
						label={ __( 'Màu nền khối', 'laca' ) }
						value={ surface }
						options={ [
							{
								label: __( 'Nền giấy trắng', 'laca' ),
								value: 'default',
							},
							{
								label: __( 'Nền giấy phụ (--alt)', 'laca' ),
								value: 'alt',
							},
							{
								label: __( 'Nền mực tối (--ink)', 'laca' ),
								value: 'ink',
							},
						] }
						onChange={ ( val ) =>
							setAttributes( { surface: val } )
						}
					/>
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				<div className="ed-wrap">
					<div className="quote-calc__head">
						<RichText
							tagName="p"
							className="quote-calc__eyebrow ed-eyebrow"
							value={ eyebrow }
							onChange={ ( val ) =>
								setAttributes( { eyebrow: val } )
							}
							placeholder={ __( 'Ước tính nhanh', 'laca' ) }
							allowedFormats={ [] }
						/>
						<RichText
							tagName="h2"
							className="ed-h2 quote-calc__title"
							value={ title }
							onChange={ ( val ) =>
								setAttributes( { title: val } )
							}
							placeholder={ __(
								'Tính khoảng chi phí dự án',
								'laca'
							) }
							allowedFormats={ [] }
						/>
						<RichText
							tagName="p"
							className="quote-calc__lead ed-lead"
							value={ lead }
							onChange={ ( val ) =>
								setAttributes( { lead: val } )
							}
							placeholder={ __(
								'Chọn nhu cầu để xem khoảng chi phí ước tính ngay lập tức.',
								'laca'
							) }
							allowedFormats={ [] }
						/>
					</div>

					<div className="quote-calc__controls quote-calc__editor-preview">
						{ previewSteps.map( ( step ) => (
							<div key={ step.id } className="quote-calc__group">
								<p className="quote-calc__label">
									{ step.label }
								</p>
								{ step.summary && (
									<p className="quote-calc__note ed-caption">
										{ step.summary }
									</p>
								) }
								{ step.chips && (
									<div className="quote-calc__chips">
										{ step.chips.map( ( chip ) => (
											<span
												key={ chip.key }
												className={ `quote-calc__chip quote-calc__chip--static${
													chip.active
														? ' is-active'
														: ''
												}` }
											>
												<span>{ chip.text }</span>
												{ chip.price && (
													<span className="quote-calc__chip-price">
														{ chip.price }
													</span>
												) }
											</span>
										) ) }
									</div>
								) }
							</div>
						) ) }
					</div>
				</div>
			</section>
		</>
	);
}
