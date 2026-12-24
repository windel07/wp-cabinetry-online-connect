import { __ } from '@wordpress/i18n';
import { driver } from 'driver.js';
import 'driver.js/dist/driver.css';

const steps = [
	{
		element: '#coc-status',
		popover: {
			title: __( 'Setup status', 'cabinetry-online-connect' ),
			description: __(
				'This shows which required settings are still missing.',
				'cabinetry-online-connect'
			),
		},
	},
	{
		element: '#coc-card-portal',
		popover: {
			title: __( '1. Your portal', 'cabinetry-online-connect' ),
			description: __(
				'Start here. Enter your subdomain or paste your full portal address.',
				'cabinetry-online-connect'
			),
		},
	},
	{
		element: '#coc-card-login',
		popover: {
			title: __( '2. Customer login', 'cabinetry-online-connect' ),
			description: __(
				'Optional. Add a login form key to show a login form on your site. Without one, customers get a button to the portal.',
				'cabinetry-online-connect'
			),
		},
	},
	{
		element: '#coc-card-registration',
		popover: {
			title: __( '3. Registration', 'cabinetry-online-connect' ),
			description: __(
				'Choose who receives registrations, and whether portal accounts are created automatically.',
				'cabinetry-online-connect'
			),
		},
	},
	{
		element: '#coc-card-key',
		popover: {
			title: __( '4. Private API key', 'cabinetry-online-connect' ),
			description: __(
				'Only needed for automatic account creation. The key is encrypted and never shown again.',
				'cabinetry-online-connect'
			),
		},
	},
	{
		element: '#coc-save',
		popover: {
			title: __( '5. Save', 'cabinetry-online-connect' ),
			description: __(
				'Save your settings. If you entered a private API key, test the connection afterwards.',
				'cabinetry-online-connect'
			),
		},
	},
	{
		element: '#coc-card-shortcodes',
		popover: {
			title: __( '6. Add it to your pages', 'cabinetry-online-connect' ),
			description: __(
				'Copy these shortcodes into your Login and Register pages.',
				'cabinetry-online-connect'
			),
		},
	},
];

/**
 * Start the setup tour.
 *
 * @param {() => void} onEnd Called when the tour is finished or closed.
 */
export function startTour( onEnd ) {
	driver( {
		steps,
		showProgress: true,
		animate: ! window.matchMedia( '(prefers-reduced-motion: reduce)' )
			.matches,
		nextBtnText: __( 'Next', 'cabinetry-online-connect' ),
		prevBtnText: __( 'Back', 'cabinetry-online-connect' ),
		doneBtnText: __( 'Done', 'cabinetry-online-connect' ),
		closeBtnLabel: __( 'Close tour', 'cabinetry-online-connect' ),
		onDestroyed: onEnd,
	} ).drive();
}
