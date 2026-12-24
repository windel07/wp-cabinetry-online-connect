import apiFetch from '@wordpress/api-fetch';
import {
	Button,
	Card,
	CardBody,
	CardHeader,
	Modal,
	Notice,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { useCopyToClipboard } from '@wordpress/compose';
import { createRoot, useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import { startTour } from './tour';
import './index.scss';

const FIELD_NAMES = {
	subdomain: __( 'Portal subdomain', 'cabinetry-online-connect' ),
	notify: __( 'Notification email', 'cabinetry-online-connect' ),
	api_key: __( 'Private API key', 'cabinetry-online-connect' ),
};

const KEY_STATUS = {
	constant: __(
		'Set in wp-config.php, which takes priority over this page.',
		'cabinetry-online-connect'
	),
	saved: __( 'Saved and encrypted.', 'cabinetry-online-connect' ),
	unreadable: __(
		'The saved key can no longer be read, usually because the security salts in wp-config.php changed. Enter it again.',
		'cabinetry-online-connect'
	),
	missing: __( 'No key saved.', 'cabinetry-online-connect' ),
};

const TEST_RESULT = {
	valid: {
		status: 'success',
		text: __(
			'Connected. Cabinetry.Online accepted the key.',
			'cabinetry-online-connect'
		),
	},
	invalid: {
		status: 'error',
		text: __(
			'Cabinetry.Online rejected the key. Copy it again from your portal settings.',
			'cabinetry-online-connect'
		),
	},
	unknown: {
		status: 'warning',
		text: __(
			'Could not check the key. Cabinetry.Online did not respond as expected. Try again later.',
			'cabinetry-online-connect'
		),
	},
};

function Section( { id, title, children } ) {
	return (
		<Card id={ id } className="coc-card">
			<CardHeader>
				<h2>{ title }</h2>
			</CardHeader>
			<CardBody>{ children }</CardBody>
		</Card>
	);
}

function Field( { name, help, error, ...props } ) {
	return (
		<TextControl
			__nextHasNoMarginBottom
			__next40pxDefaultSize
			id={ `coc-${ name }` }
			className="coc-field"
			aria-invalid={ error ? true : undefined }
			help={
				<>
					{ error && (
						<strong className="coc-error">{ error }</strong>
					) }
					{ help }
				</>
			}
			{ ...props }
		/>
	);
}

function Shortcode( { code, children } ) {
	const [ copied, setCopied ] = useState( false );
	const ref = useCopyToClipboard( code, () => setCopied( true ) );

	return (
		<li>
			<code>{ code }</code>
			<Button ref={ ref } variant="secondary" size="small">
				{ copied
					? __( 'Copied', 'cabinetry-online-connect' )
					: __( 'Copy', 'cabinetry-online-connect' ) }
			</Button>
			<span>{ children }</span>
		</li>
	);
}

function App( { initial } ) {
	const [ state, setState ] = useState( initial );
	const [ form, setForm ] = useState( initial.settings );
	const [ apiKey, setApiKey ] = useState( '' );
	const [ errors, setErrors ] = useState( {} );
	const [ notice, setNotice ] = useState( null );
	const [ testNotice, setTestNotice ] = useState( null );
	const [ busy, setBusy ] = useState( '' );
	const [ confirming, setConfirming ] = useState( false );
	const noticeRef = useRef();

	const { keyStatus, secureSalts, missing } = state;
	const hasStoredKey = keyStatus === 'saved' || keyStatus === 'unreadable';

	const runTour = () =>
		startTour( () => {
			apiFetch( { path: '/coc/v1/tour', method: 'POST' } ).catch(
				() => {}
			);
		} );

	useEffect( () => {
		if ( ! initial.tourSeen ) {
			runTour();
		}
		// eslint-disable-next-line react-hooks/exhaustive-deps -- Only on first load.
	}, [] );

	useEffect( () => {
		const first = Object.keys( errors )[ 0 ];
		if ( first ) {
			document.getElementById( `coc-${ first }` )?.focus();
		} else if ( notice ) {
			noticeRef.current?.scrollIntoView( { block: 'center' } );
		}
	}, [ errors, notice ] );

	const field = ( name ) => ( {
		name,
		value: form[ name ],
		error: errors[ name ],
		onChange: ( value ) => setForm( { ...form, [ name ]: value } ),
	} );

	const save = async ( event ) => {
		event.preventDefault();
		setBusy( 'save' );
		setNotice( null );
		setTestNotice( null );
		try {
			const next = await apiFetch( {
				path: '/coc/v1/settings',
				method: 'POST',
				data: { ...form, api_key: apiKey },
			} );
			setState( next );
			setForm( next.settings );
			setApiKey( '' );
			setErrors( {} );
			setNotice( {
				status: 'success',
				text: __( 'Settings saved.', 'cabinetry-online-connect' ),
			} );
		} catch ( error ) {
			setErrors( error.data?.fields ?? {} );
			setNotice( { status: 'error', text: error.message } );
		}
		setBusy( '' );
	};

	const test = async () => {
		setBusy( 'test' );
		setTestNotice( null );
		try {
			const { result } = await apiFetch( {
				path: '/coc/v1/test-connection',
				method: 'POST',
			} );
			setTestNotice( TEST_RESULT[ result ] );
		} catch ( error ) {
			setTestNotice( { status: 'error', text: error.message } );
		}
		setBusy( '' );
	};

	const removeKey = async () => {
		setBusy( 'remove' );
		setTestNotice( null );
		try {
			setState(
				await apiFetch( { path: '/coc/v1/api-key', method: 'DELETE' } )
			);
			setTestNotice( {
				status: 'success',
				text: __( 'Key removed.', 'cabinetry-online-connect' ),
			} );
		} catch ( error ) {
			setTestNotice( { status: 'error', text: error.message } );
		}
		setConfirming( false );
		setBusy( '' );
	};

	return (
		<form className="coc-settings" onSubmit={ save } noValidate>
			<div className="coc-intro">
				<p>
					{ __(
						'Connect this site to your Cabinetry.Online portal. You need your own manufacturer account.',
						'cabinetry-online-connect'
					) }
				</p>
				<Button variant="secondary" onClick={ runTour }>
					{ __( 'Take the tour', 'cabinetry-online-connect' ) }
				</Button>
			</div>

			<div id="coc-status">
				{ missing.length ? (
					<Notice status="warning" isDismissible={ false }>
						{ __(
							'Setup is not finished. Still needed:',
							'cabinetry-online-connect'
						) }{ ' ' }
						<strong>
							{ missing
								.map( ( name ) => FIELD_NAMES[ name ] )
								.join( ', ' ) }
						</strong>
					</Notice>
				) : (
					<Notice status="success" isDismissible={ false }>
						{ __(
							'All required settings are filled in.',
							'cabinetry-online-connect'
						) }
					</Notice>
				) }
			</div>

			<Section
				id="coc-card-portal"
				title={ __( 'Portal', 'cabinetry-online-connect' ) }
			>
				<Field
					{ ...field( 'subdomain' ) }
					label={ __(
						'Portal subdomain (required)',
						'cabinetry-online-connect'
					) }
					placeholder="yourcompany"
					help={ __(
						'The first part of your portal address. For https://yourcompany.cabinetry.online, enter "yourcompany". You can also paste the full address.',
						'cabinetry-online-connect'
					) }
				/>
			</Section>

			<Section
				id="coc-card-login"
				title={ __( 'Customer login', 'cabinetry-online-connect' ) }
			>
				<Field
					{ ...field( 'login_key' ) }
					label={ __(
						'Login form key (optional)',
						'cabinetry-online-connect'
					) }
					autoComplete="off"
					help={ __(
						'Public: visitors can see this key in the page source. Ask Cabinetry.Online for it, and never enter your private API key here. If you leave it empty, customers get a button to the portal instead of a login form.',
						'cabinetry-online-connect'
					) }
				/>
				<Field
					{ ...field( 'register_url' ) }
					label={ __(
						'Registration page address (optional)',
						'cabinetry-online-connect'
					) }
					type="url"
					placeholder="https://"
					help={ __(
						'The page on this site that contains [cabinetry_register]. The login form links to it. Leave empty to hide the link.',
						'cabinetry-online-connect'
					) }
				/>
			</Section>

			<Section
				id="coc-card-registration"
				title={ __( 'Registration', 'cabinetry-online-connect' ) }
			>
				<Field
					{ ...field( 'notify' ) }
					label={ __(
						'Notification email (required)',
						'cabinetry-online-connect'
					) }
					type="email"
					help={ __(
						'Receives registrations that need you to create the account, including any that automatic creation could not complete.',
						'cabinetry-online-connect'
					) }
				/>
				<ToggleControl
					__nextHasNoMarginBottom
					className="coc-field"
					label={ __(
						'Create portal accounts automatically',
						'cabinetry-online-connect'
					) }
					checked={ form.auto_create }
					onChange={ ( value ) =>
						setForm( { ...form, auto_create: value } )
					}
					help={
						form.auto_create
							? __(
									'New customers are added to your portal straight away. Needs the private API key below.',
									'cabinetry-online-connect'
								)
							: __(
									'Registrations are emailed to you, and you create each account in the portal.',
									'cabinetry-online-connect'
								)
					}
				/>
				{ form.auto_create && (
					<Field
						{ ...field( 'label' ) }
						label={ __(
							'Customer label (optional)',
							'cabinetry-online-connect'
						) }
						placeholder="Website"
						help={ __(
							'Added to accounts created from this site, so you can find them in the portal.',
							'cabinetry-online-connect'
						) }
					/>
				) }
			</Section>

			<Section
				id="coc-card-key"
				title={ __( 'Private API key', 'cabinetry-online-connect' ) }
			>
				<p className={ `coc-key-status is-${ keyStatus }` }>
					<strong>
						{ __( 'Status:', 'cabinetry-online-connect' ) }
					</strong>{ ' ' }
					{ KEY_STATUS[ keyStatus ] }
				</p>
				{ ! form.auto_create && (
					<p>
						{ __(
							'Not needed while automatic account creation is off.',
							'cabinetry-online-connect'
						) }
					</p>
				) }
				{ ! secureSalts && keyStatus !== 'constant' && (
					<Notice status="warning" isDismissible={ false }>
						{ __(
							'A key cannot be saved here yet, because wp-config.php has no unique security keys and salts to encrypt it with. Ask your developer or host to add them.',
							'cabinetry-online-connect'
						) }
					</Notice>
				) }
				{ keyStatus !== 'constant' && (
					<Field
						name="api_key"
						value={ apiKey }
						error={ errors.api_key }
						onChange={ setApiKey }
						label={
							hasStoredKey
								? __(
										'Replace the key',
										'cabinetry-online-connect'
									)
								: __( 'Key', 'cabinetry-online-connect' )
						}
						type="password"
						autoComplete="new-password"
						help={ __(
							'Secret: find it on the Settings page of your manufacturer portal. It is encrypted before it is stored and is never shown again. Leave empty to keep the current key.',
							'cabinetry-online-connect'
						) }
					/>
				) }
				<div className="coc-actions">
					<Button
						variant="secondary"
						onClick={ test }
						isBusy={ busy === 'test' }
						disabled={
							!! busy ||
							!! apiKey ||
							! [ 'saved', 'constant' ].includes( keyStatus )
						}
					>
						{ __( 'Test connection', 'cabinetry-online-connect' ) }
					</Button>
					{ hasStoredKey && (
						<Button
							variant="tertiary"
							isDestructive
							disabled={ !! busy }
							onClick={ () => setConfirming( true ) }
						>
							{ __( 'Remove key', 'cabinetry-online-connect' ) }
						</Button>
					) }
				</div>
				<p className="coc-hint">
					{ __(
						'The test uses the saved key, so save first. It only reads from your product catalogue and creates nothing.',
						'cabinetry-online-connect'
					) }
				</p>
				{ testNotice && (
					<Notice
						status={ testNotice.status }
						onRemove={ () => setTestNotice( null ) }
					>
						{ testNotice.text }
					</Notice>
				) }
			</Section>

			<div className="coc-save" ref={ noticeRef }>
				{ notice && (
					<Notice
						status={ notice.status }
						onRemove={ () => setNotice( null ) }
					>
						{ notice.text }
					</Notice>
				) }
				<Button
					id="coc-save"
					variant="primary"
					type="submit"
					isBusy={ busy === 'save' }
					disabled={ !! busy }
				>
					{ __( 'Save settings', 'cabinetry-online-connect' ) }
				</Button>
			</div>

			<Section
				id="coc-card-shortcodes"
				title={ __(
					'Add it to your pages',
					'cabinetry-online-connect'
				) }
			>
				<ul className="coc-shortcodes">
					<Shortcode code="[cabinetry_login]">
						{ __(
							'Login form, or a portal button if there is no login form key.',
							'cabinetry-online-connect'
						) }
					</Shortcode>
					<Shortcode code="[cabinetry_register]">
						{ __(
							'Registration form. Exclude its page from caching, or the form will expire.',
							'cabinetry-online-connect'
						) }
					</Shortcode>
					<Shortcode code="[cabinetry_portal_link]">
						{ __(
							'Button to the portal login page.',
							'cabinetry-online-connect'
						) }
					</Shortcode>
				</ul>
			</Section>

			{ confirming && (
				<Modal
					title={ __(
						'Remove the private API key?',
						'cabinetry-online-connect'
					) }
					onRequestClose={ () => setConfirming( false ) }
				>
					<p>
						{ __(
							'Registrations will be emailed to you until you save a key again.',
							'cabinetry-online-connect'
						) }
					</p>
					<div className="coc-actions">
						<Button
							variant="primary"
							isDestructive
							isBusy={ busy === 'remove' }
							onClick={ removeKey }
						>
							{ __( 'Remove key', 'cabinetry-online-connect' ) }
						</Button>
						<Button
							variant="tertiary"
							onClick={ () => setConfirming( false ) }
						>
							{ __( 'Cancel', 'cabinetry-online-connect' ) }
						</Button>
					</div>
				</Modal>
			) }
		</form>
	);
}

const container = document.getElementById( 'coc-settings' );
if ( container ) {
	createRoot( container ).render( <App initial={ window.cocSettings } /> );
}
