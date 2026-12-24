<?php
/**
 * Settings screen.
 *
 * @package LiberationCampaign
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings > Liberation Campaign.
 */
class LibCamp_Admin {

	const PAGE = 'liberation-campaign';

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_post_libcamp_test_email', array( __CLASS__, 'test_email' ) );
		add_action( 'admin_post_libcamp_clear_log', array( __CLASS__, 'clear_log' ) );
		add_action( 'update_option_' . LibCamp_Options::OPTION, array( __CLASS__, 'flush_lists' ) );
	}

	/**
	 * Adds the menu entry.
	 */
	public static function menu() {
		add_options_page(
			__( 'Liberation Campaign', 'liberation-campaign' ),
			__( 'Liberation Campaign', 'liberation-campaign' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'page' )
		);
	}

	/**
	 * Registers the setting.
	 */
	public static function register() {
		register_setting(
			'libcamp',
			LibCamp_Options::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'LibCamp_Options', 'sanitize' ),
				'default'           => LibCamp_Options::defaults(),
			)
		);
	}

	/**
	 * Clears the cached list names after the settings change.
	 */
	public static function flush_lists() {
		delete_transient( 'libcamp_lists' );
	}

	/**
	 * The account's lists, cached for five minutes.
	 *
	 * @return array<string,string>|WP_Error
	 */
	private static function lists() {
		$lists = get_transient( 'libcamp_lists' );
		if ( is_array( $lists ) ) {
			return $lists;
		}
		$lists = LibCamp_Api::get_lists();
		if ( ! is_wp_error( $lists ) ) {
			set_transient( 'libcamp_lists', $lists, 5 * MINUTE_IN_SECONDS );
		}
		return $lists;
	}

	/**
	 * Renders a list picker (or a text box when the lists can't be loaded).
	 *
	 * @param string                        $field   Option key.
	 * @param string                        $current Current UID.
	 * @param array<string,string>|WP_Error $lists   Lists.
	 */
	private static function list_select( $field, $current, $lists ) {
		$name = LibCamp_Options::OPTION . '[' . $field . ']';
		if ( is_wp_error( $lists ) || ! $lists ) {
			printf(
				'<input type="text" class="regular-text" name="%1$s" value="%2$s" placeholder="%3$s" />',
				esc_attr( $name ),
				esc_attr( $current ),
				esc_attr__( 'List UID', 'liberation-campaign' )
			);
			return;
		}
		echo '<select name="' . esc_attr( $name ) . '">';
		echo '<option value="">' . esc_html__( '— Choose a list —', 'liberation-campaign' ) . '</option>';
		foreach ( $lists as $uid => $label ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $uid ), selected( $current, $uid, false ), esc_html( $label . ' (' . $uid . ')' ) );
		}
		echo '</select>';
	}

	/**
	 * Renders a checkbox.
	 *
	 * @param string $field Option key.
	 * @param mixed  $value Current value.
	 * @param string $label Label.
	 */
	private static function checkbox( $field, $value, $label ) {
		printf(
			'<label><input type="checkbox" name="%1$s" value="1" %2$s /> %3$s</label>',
			esc_attr( LibCamp_Options::OPTION . '[' . $field . ']' ),
			checked( (bool) $value, true, false ),
			esc_html( $label )
		);
	}

	/**
	 * Settings page.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o         = LibCamp_Options::all();
		$opt       = LibCamp_Options::OPTION;
		$connected = LibCamp_Options::is_connected();
		$lists     = $connected ? self::lists() : new WP_Error( 'libcamp_no_key', '' );
		$notice    = isset( $_GET['libcamp_notice'] ) ? sanitize_key( wp_unslash( $_GET['libcamp_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Liberation Campaign', 'liberation-campaign' ); ?></h1>

			<?php if ( 'test_sent' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Test email accepted. It should arrive within a couple of minutes.', 'liberation-campaign' ); ?></p></div>
			<?php elseif ( 'test_failed' === $notice ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'The test email failed. See Recent errors below.', 'liberation-campaign' ); ?></p></div>
			<?php endif; ?>

			<?php if ( $connected && is_wp_error( $lists ) ) : ?>
				<div class="notice notice-error"><p>
					<?php
					/* translators: %s: error message. */
					echo esc_html( sprintf( __( 'Could not connect to Liberation Campaign: %s', 'liberation-campaign' ), $lists->get_error_message() ) );
					?>
				</p></div>
			<?php elseif ( $connected ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Connected to Liberation Campaign.', 'liberation-campaign' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'libcamp' ); ?>

				<h2><?php esc_html_e( 'Connection', 'liberation-campaign' ); ?></h2>
				<p><?php esc_html_e( 'Create an API key in your Liberation Campaign account under API Keys and paste it here.', 'liberation-campaign' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="libcamp-api-key"><?php esc_html_e( 'API key', 'liberation-campaign' ); ?></label></th>
						<td>
							<input type="password" id="libcamp-api-key" class="regular-text" name="<?php echo esc_attr( $opt ); ?>[api_key]" value="" autocomplete="new-password" placeholder="<?php echo $connected ? esc_attr__( 'Saved. Leave blank to keep it.', 'liberation-campaign' ) : ''; ?>" />
							<?php if ( $connected ) : ?>
								<p><?php self::checkbox( 'api_key_clear', 0, __( 'Remove the saved key', 'liberation-campaign' ) ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="libcamp-api-url"><?php esc_html_e( 'API URL', 'liberation-campaign' ); ?></label></th>
						<td>
							<input type="url" id="libcamp-api-url" class="regular-text" name="<?php echo esc_attr( $opt ); ?>[api_url]" value="<?php echo esc_attr( $o['api_url'] ); ?>" />
							<p class="description"><?php esc_html_e( 'Leave as is unless support asks you to change it.', 'liberation-campaign' ); ?></p>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Site emails', 'liberation-campaign' ); ?></h2>
				<p><?php esc_html_e( 'Send the emails your site creates (order confirmations, password resets, contact forms) through Liberation Campaign. Turn off any other SMTP or email-sending plugin, including the "send all site emails" option in newsletter plugins.', 'liberation-campaign' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Send site emails', 'liberation-campaign' ); ?></th>
						<td><?php self::checkbox( 'mailer_enabled', $o['mailer_enabled'], __( 'Send all site emails through Liberation Campaign', 'liberation-campaign' ) ); ?></td>
					</tr>
					<tr>
						<th scope="row"><label for="libcamp-from-email"><?php esc_html_e( 'From email', 'liberation-campaign' ); ?></label></th>
						<td>
							<input type="email" id="libcamp-from-email" class="regular-text" name="<?php echo esc_attr( $opt ); ?>[from_email]" value="<?php echo esc_attr( $o['from_email'] ); ?>" />
							<p class="description"><?php esc_html_e( 'An address at the domain set up for your Campaign account, e.g. orders@yourdomain.com.', 'liberation-campaign' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="libcamp-from-name"><?php esc_html_e( 'From name', 'liberation-campaign' ); ?></label></th>
						<td><input type="text" id="libcamp-from-name" class="regular-text" name="<?php echo esc_attr( $opt ); ?>[from_name]" value="<?php echo esc_attr( $o['from_name'] ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Options', 'liberation-campaign' ); ?></th>
						<td>
							<?php self::checkbox( 'force_from', $o['force_from'], __( 'Always use this From email and name (recommended)', 'liberation-campaign' ) ); ?><br />
							<?php self::checkbox( 'fallback', $o['fallback'], __( 'If Liberation Campaign can\'t be reached, send with the site\'s default mail method', 'liberation-campaign' ) ); ?>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Signup forms', 'liberation-campaign' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Default list', 'liberation-campaign' ); ?></th>
						<td>
							<?php self::list_select( 'default_list', $o['default_list'], $lists ); ?>
							<p class="description">
								<?php esc_html_e( 'Add the "Liberation Campaign Signup Form" block, or this shortcode:', 'liberation-campaign' ); ?>
								<code>[liberation_campaign_form]</code>
								<?php esc_html_e( 'Options: list="LIST_UID" name="no" button="Join" title="Our newsletter".', 'liberation-campaign' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'WooCommerce checkout', 'liberation-campaign' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Checkout opt-in', 'liberation-campaign' ); ?></th>
						<td>
							<?php self::checkbox( 'woo_optin', $o['woo_optin'], __( 'Show a subscribe checkbox at checkout', 'liberation-campaign' ) ); ?>
							<?php if ( ! class_exists( 'WooCommerce' ) ) : ?>
								<p class="description"><?php esc_html_e( 'WooCommerce is not active on this site.', 'liberation-campaign' ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Add customers to', 'liberation-campaign' ); ?></th>
						<td><?php self::list_select( 'woo_list', $o['woo_list'], $lists ); ?></td>
					</tr>
					<tr>
						<th scope="row"><label for="libcamp-woo-label"><?php esc_html_e( 'Checkbox text', 'liberation-campaign' ); ?></label></th>
						<td><input type="text" id="libcamp-woo-label" class="regular-text" name="<?php echo esc_attr( $opt ); ?>[woo_label]" value="<?php echo esc_attr( $o['woo_label'] ); ?>" placeholder="<?php echo esc_attr( LibCamp_Options::woo_label() ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Default', 'liberation-campaign' ); ?></th>
						<td>
							<?php self::checkbox( 'woo_default', $o['woo_default'], __( 'Tick the box by default (classic checkout only; check local consent rules first)', 'liberation-campaign' ) ); ?>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>

			<?php if ( $connected && $o['mailer_enabled'] ) : ?>
				<h2><?php esc_html_e( 'Send a test email', 'liberation-campaign' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="libcamp_test_email" />
					<?php wp_nonce_field( 'libcamp_test_email' ); ?>
					<input type="email" name="libcamp_to" class="regular-text" required value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>" />
					<?php submit_button( __( 'Send test', 'liberation-campaign' ), 'secondary', 'submit', false ); ?>
				</form>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Recent errors', 'liberation-campaign' ); ?></h2>
			<?php self::log_table(); ?>
		</div>
		<?php
	}

	/**
	 * Recent errors table.
	 */
	private static function log_table() {
		$log = LibCamp_Log::all();
		if ( ! $log ) {
			echo '<p>' . esc_html__( 'No errors.', 'liberation-campaign' ) . '</p>';
			return;
		}
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Time', 'liberation-campaign' ) . '</th><th>' . esc_html__( 'Where', 'liberation-campaign' ) . '</th><th>' . esc_html__( 'Error', 'liberation-campaign' ) . '</th></tr></thead><tbody>';
		foreach ( $log as $row ) {
			printf(
				'<tr><td>%1$s</td><td>%2$s</td><td>%3$s</td></tr>',
				esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $row['time'] ) ),
				esc_html( (string) $row['context'] ),
				esc_html( (string) $row['message'] )
			);
		}
		echo '</tbody></table>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="libcamp_clear_log" />';
		wp_nonce_field( 'libcamp_clear_log' );
		submit_button( __( 'Clear errors', 'liberation-campaign' ), 'secondary', 'submit', false );
		echo '</form>';
	}

	/**
	 * Sends a test email through wp_mail().
	 */
	public static function test_email() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'liberation-campaign' ) );
		}
		check_admin_referer( 'libcamp_test_email' );
		$to = isset( $_POST['libcamp_to'] ) ? sanitize_email( wp_unslash( $_POST['libcamp_to'] ) ) : '';
		$ok = is_email( $to ) && wp_mail(
			$to,
			__( 'Liberation Campaign test email', 'liberation-campaign' ),
			__( 'This test email was sent from your website through Liberation Campaign. If you can read this, your site emails are working.', 'liberation-campaign' )
		);
		wp_safe_redirect( add_query_arg( 'libcamp_notice', $ok ? 'test_sent' : 'test_failed', admin_url( 'options-general.php?page=' . self::PAGE ) ) );
		exit;
	}

	/**
	 * Clears the error log.
	 */
	public static function clear_log() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'liberation-campaign' ) );
		}
		check_admin_referer( 'libcamp_clear_log' );
		LibCamp_Log::clear();
		wp_safe_redirect( admin_url( 'options-general.php?page=' . self::PAGE ) );
		exit;
	}
}
