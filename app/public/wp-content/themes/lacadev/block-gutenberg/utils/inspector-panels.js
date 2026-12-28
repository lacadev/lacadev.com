/**
 * Shared responsive Inspector controls for Gutenberg blocks (PC / Tablet / Mobile).
 *
 * Adapted from lixroastery/lacadev-client-child (`block-gutenberg/utils/inspector-panels.js`).
 * Convention: flat per-device attributes (e.g. `maxWidth` / `maxWidthTablet` / `maxWidthMobile`,
 * `contentAlign` / `contentAlignTablet` / `contentAlignMobile`) rather than nested device objects.
 */
import { __ } from '@wordpress/i18n';
import {
	Button,
	ButtonGroup,
	RangeControl,
	SelectControl,
} from '@wordpress/components';
import { useState } from '@wordpress/element';

export const RESPONSIVE_DEVICE_TABS = [
	{ key: 'pc', label: __( 'PC', 'laca' ) },
	{ key: 'tablet', label: __( 'Tablet', 'laca' ) },
	{ key: 'mobile', label: __( 'Mobile', 'laca' ) },
];

/**
 * SelectControl with PC / Tablet / Mobile tabs — each tab reads/writes a flat
 * attribute via `valuesByDevice` (`{ pc, tablet, mobile }`).
 *
 * @param {Object}   props                Component props.
 * @param {string}   props.label          Control heading label.
 * @param {string}   [props.help]         Help text (shown on PC tab to avoid repetition).
 * @param {Array}    props.options        SelectControl options.
 * @param {Object}   props.valuesByDevice Current values `{ pc, tablet, mobile }`.
 * @param {Function} props.onChange       `( device, value ) => void`.
 * @return {JSX.Element} Device tabs + SelectControl.
 */
export function ResponsiveSelectControl( {
	label,
	help,
	options,
	valuesByDevice,
	onChange,
} ) {
	const [ activeDevice, setActiveDevice ] = useState( 'pc' );

	return (
		<div style={ { marginBottom: '16px' } }>
			<p style={ { marginBottom: '6px', fontWeight: 600 } }>{ label }</p>
			<ButtonGroup
				className="laca-segmented"
				style={ { marginBottom: '8px' } }
			>
				{ RESPONSIVE_DEVICE_TABS.map( ( tab ) => (
					<Button
						key={ tab.key }
						variant={
							activeDevice === tab.key ? 'primary' : 'secondary'
						}
						onClick={ () => setActiveDevice( tab.key ) }
					>
						{ tab.label }
					</Button>
				) ) }
			</ButtonGroup>
			<SelectControl
				help={ activeDevice === 'pc' ? help : undefined }
				value={ valuesByDevice[ activeDevice ] }
				options={ options }
				onChange={ ( value ) => onChange( activeDevice, value ) }
			/>
		</div>
	);
}

/**
 * RangeControl with PC / Tablet / Mobile tabs — each tab reads/writes a flat
 * numeric attribute via `valuesByDevice` (`{ pc, tablet, mobile }`).
 *
 * @param {Object}   props                Component props.
 * @param {string}   props.label          Control heading label.
 * @param {string}   [props.help]         Help text (shown on PC tab to avoid repetition).
 * @param {number}   [props.min]          Minimum value.
 * @param {number}   [props.max]          Maximum value.
 * @param {number}   [props.step]         Step increment.
 * @param {Object}   props.valuesByDevice Current values `{ pc, tablet, mobile }`.
 * @param {Function} props.onChange       `( device, value ) => void`.
 * @return {JSX.Element} Device tabs + RangeControl.
 */
export function ResponsiveRangeControl( {
	label,
	help,
	min = 0,
	max = 100,
	step = 1,
	valuesByDevice,
	onChange,
} ) {
	const [ activeDevice, setActiveDevice ] = useState( 'pc' );

	return (
		<div style={ { marginBottom: '16px' } }>
			<p style={ { marginBottom: '6px', fontWeight: 600 } }>{ label }</p>
			<ButtonGroup
				className="laca-segmented"
				style={ { marginBottom: '8px' } }
			>
				{ RESPONSIVE_DEVICE_TABS.map( ( tab ) => (
					<Button
						key={ tab.key }
						variant={
							activeDevice === tab.key ? 'primary' : 'secondary'
						}
						onClick={ () => setActiveDevice( tab.key ) }
					>
						{ tab.label }
					</Button>
				) ) }
			</ButtonGroup>
			<RangeControl
				help={ activeDevice === 'pc' ? help : undefined }
				value={ valuesByDevice[ activeDevice ] }
				min={ min }
				max={ max }
				step={ step }
				onChange={ ( value ) => onChange( activeDevice, value ) }
			/>
		</div>
	);
}
