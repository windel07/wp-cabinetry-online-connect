<?php
/**
 * Shortcodes and front-end styles.
 *
 * @package CabinetryOnlineConnect
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'cabinetry_login', 'coc_login_shortcode' );
add_shortcode( 'cabinetry_register', 'coc_register_shortcode' );
add_shortcode( 'cabinetry_portal_link', 'coc_portal_link_shortcode' );

/**
 * Inline styles, returned once per request.
 *
 * @return string
 */
function coc_styles() {
	static $printed = false;
	if ( $printed ) {
		return '';
	}
	$printed = true;

	return '<style>
.coc-form{display:flex;flex-wrap:wrap;gap:16px;max-width:560px;font:inherit}
.coc-form p{flex:1 1 100%;margin:0}
.coc-form .coc-half{flex:1 1 calc(50% - 8px)}
.coc-form .coc-third{flex:1 1 calc(33.333% - 11px);min-width:130px}
.coc-form label{display:block;margin-bottom:4px}
.coc-form input:not([type=checkbox]),.coc-form select{box-sizing:border-box;width:100%;min-height:44px;padding:8px 12px;border:1px solid #767676;border-radius:4px;background:#fff;color:#1e1e1e;font:inherit}
.coc-form .coc-check label{display:flex;align-items:center;gap:8px;margin:0}
.coc-btn{display:inline-block;padding:12px 24px;border:0;border-radius:4px;background:var(--coc-accent,#1e1e1e);color:#fff;font:inherit;text-decoration:none;cursor:pointer}
.coc-btn:hover,.coc-btn:focus{color:#fff;opacity:.9}
.coc-btn:focus-visible{outline:2px solid var(--coc-accent,#1e1e1e);outline-offset:2px}
.coc-msg{max-width:560px;margin:0 0 16px;padding:12px 16px;border-left:4px solid #1a7f37;background:#eef8f0;color:#1e1e1e}
.coc-msg.is-error{border-color:#b32d2e;background:#fcf0f0}
.coc-hp{position:absolute!important;left:-9999px!important}
@media(max-width:480px){.coc-form .coc-half,.coc-form .coc-third{flex-basis:100%}}
</style>';
}

/**
 * Setup notice for administrators. Visitors see nothing.
 *
 * @param string $text Message.
 * @return string
 */
function coc_admin_notice( $text ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return '';
	}

	return coc_styles() . '<p class="coc-msg is-error">' . esc_html( $text ) . ' <a href="'
		. esc_url( admin_url( 'options-general.php?page=cabinetry-online-connect' ) ) . '">'
		. esc_html__( 'Open settings', 'cabinetry-online-connect' ) . '</a></p>';
}

/**
 * [cabinetry_portal_link]
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function coc_portal_link_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'text' => __( 'Login', 'cabinetry-online-connect' ),
			'path' => 'v2/login',
		),
		$atts,
		'cabinetry_portal_link'
	);
	$url  = coc_portal_url( $atts['path'] );
	if ( '' === $url ) {
		return coc_admin_notice( __( 'Cabinetry Online: set your portal subdomain to show this button.', 'cabinetry-online-connect' ) );
	}

	return coc_styles() . '<a class="coc-btn" href="' . esc_url( $url ) . '">' . esc_html( $atts['text'] ) . '</a>';
}

/**
 * [cabinetry_login]
 *
 * The form posts straight to the portal, so WordPress never sees the password.
 *
 * @return string
 */
function coc_login_shortcode() {
	$settings = coc_settings();
	if ( '' === $settings['subdomain'] ) {
		return coc_admin_notice( __( 'Cabinetry Online: set your portal subdomain to show the login form.', 'cabinetry-online-connect' ) );
	}

	// Second same-key guard: the private key may have changed since the settings were saved.
	$private = coc_api_key();
	$exposed = '' !== $private && hash_equals( $private, $settings['login_key'] );
	if ( '' === $settings['login_key'] || $exposed ) {
		return coc_portal_link_shortcode( array() );
	}

	ob_start();
	echo coc_styles(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static CSS.
	?>
<form class="coc-form" method="post" action="<?php echo esc_url( coc_portal_url( 'loginForm.php' ) ); ?>">
	<p><label for="coc-login-email"><?php esc_html_e( 'Email', 'cabinetry-online-connect' ); ?></label>
	<input id="coc-login-email" type="email" name="login_email" autocomplete="username" required></p>
	<p><label for="coc-login-password"><?php esc_html_e( 'Password', 'cabinetry-online-connect' ); ?></label>
	<input id="coc-login-password" type="password" name="login_password" autocomplete="current-password" required></p>
	<p class="coc-check"><label><input type="checkbox" name="keep_logged" value="1"> <?php esc_html_e( 'Remember me', 'cabinetry-online-connect' ); ?></label></p>
	<input type="hidden" name="submit_login" value="1">
	<input type="hidden" name="apikey" value="<?php echo esc_attr( $settings['login_key'] ); ?>">
	<p><button class="coc-btn" type="submit"><?php esc_html_e( 'Login', 'cabinetry-online-connect' ); ?></button></p>
	<p><a href="<?php echo esc_url( coc_portal_url( 'v2/reset-password' ) ); ?>"><?php esc_html_e( 'Forgot password?', 'cabinetry-online-connect' ); ?></a></p>
	<?php if ( '' !== $settings['register_url'] ) : ?>
	<p><?php esc_html_e( 'No account yet?', 'cabinetry-online-connect' ); ?> <a href="<?php echo esc_url( $settings['register_url'] ); ?>"><?php esc_html_e( 'Create one here', 'cabinetry-online-connect' ); ?></a></p>
	<?php endif; ?>
</form>
	<?php
	return ob_get_clean();
}

/**
 * [cabinetry_register]
 *
 * @return string
 */
function coc_register_shortcode() {
	$messages = array(
		'created'  => __( 'Your account has been created. Check your email for the next step.', 'cabinetry-online-connect' ),
		'received' => __( 'Thanks, we have received your details and will be in touch.', 'cabinetry-online-connect' ),
		'invalid'  => __( 'Please complete every field correctly.', 'cabinetry-online-connect' ),
		'expired'  => __( 'The form expired. Please try again.', 'cabinetry-online-connect' ),
		'limit'    => __( 'Too many attempts. Please try again in an hour.', 'cabinetry-online-connect' ),
		'failed'   => __( 'Sorry, we could not send your details. Please try again or call us.', 'cabinetry-online-connect' ),
	);
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display flag, checked against a fixed list.
	$status = isset( $_GET['coc'] ) && is_string( $_GET['coc'] ) ? sanitize_key( wp_unslash( $_GET['coc'] ) ) : '';
	$html   = coc_styles();

	if ( isset( $messages[ $status ] ) ) {
		$ok    = in_array( $status, array( 'created', 'received' ), true );
		$html .= '<div id="coc-register" class="coc-msg' . ( $ok ? '" role="status">' : ' is-error" role="alert">' ) . esc_html( $messages[ $status ] ) . '</div>';
		if ( $ok ) {
			return $html;
		}
	}

	$values = coc_read_form_values();
	$fields = array(
		'name'     => array( __( 'Full name', 'cabinetry-online-connect' ), 'text', 'name', '' ),
		'email'    => array( __( 'Email', 'cabinetry-online-connect' ), 'email', 'email', 'coc-half' ),
		'phone'    => array( __( 'Phone', 'cabinetry-online-connect' ), 'tel', 'tel', 'coc-half' ),
		'street'   => array( __( 'Street address', 'cabinetry-online-connect' ), 'text', 'address-line1', '' ),
		'suburb'   => array( __( 'Suburb', 'cabinetry-online-connect' ), 'text', 'address-level2', 'coc-third' ),
		'state'    => array( __( 'State', 'cabinetry-online-connect' ), 'select', 'address-level1', 'coc-third' ),
		'postcode' => array( __( 'Postcode', 'cabinetry-online-connect' ), 'text', 'postal-code', 'coc-third' ),
	);

	ob_start();
	?>
<form class="coc-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="coc_register">
	<?php
	wp_nonce_field( 'coc_register', 'coc_nonce' );
	foreach ( $fields as $name => list( $label, $type, $autocomplete, $class ) ) :
		$value = isset( $values[ $name ] ) ? $values[ $name ] : '';
		?>
	<p class="<?php echo esc_attr( $class ); ?>"><label for="coc-<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label>
		<?php if ( 'select' === $type ) : ?>
	<select id="coc-<?php echo esc_attr( $name ); ?>" name="coc_<?php echo esc_attr( $name ); ?>" autocomplete="<?php echo esc_attr( $autocomplete ); ?>" required>
		<option value=""><?php esc_html_e( 'Select', 'cabinetry-online-connect' ); ?></option>
			<?php foreach ( coc_states() as $state ) : ?>
		<option<?php selected( $value, $state ); ?>><?php echo esc_html( $state ); ?></option>
			<?php endforeach; ?>
	</select>
		<?php else : ?>
	<input id="coc-<?php echo esc_attr( $name ); ?>" type="<?php echo esc_attr( $type ); ?>" name="coc_<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" autocomplete="<?php echo esc_attr( $autocomplete ); ?>" maxlength="200"<?php echo 'postcode' === $name ? ' inputmode="numeric" pattern="[0-9]{4}"' : ''; ?> required>
		<?php endif; ?>
	</p>
	<?php endforeach; ?>
	<div class="coc-hp" aria-hidden="true"><label>Website <input type="text" name="coc_website" tabindex="-1" autocomplete="off"></label></div>
	<p><button class="coc-btn" type="submit"><?php esc_html_e( 'Create account', 'cabinetry-online-connect' ); ?></button></p>
</form>
	<?php
	return $html . ob_get_clean();
}
