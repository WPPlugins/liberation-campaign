<?php
/**
 * Signup forms: shortcode and block.
 *
 * @package LiberationCampaign
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders signup forms and handles their submissions.
 */
class LibCamp_Forms {

	/** Counts forms on the page so each gets a unique anchor. */
	private static $instance = 0;

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_shortcode( 'liberation_campaign_form', array( __CLASS__, 'shortcode' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_style' ) );
		add_action( 'admin_post_nopriv_libcamp_subscribe', array( __CLASS__, 'handle_submit' ) );
		add_action( 'admin_post_libcamp_subscribe', array( __CLASS__, 'handle_submit' ) );
	}

	/**
	 * Registers the front-end stylesheet.
	 */
	public static function register_style() {
		wp_register_style( 'libcamp-form', LIBCAMP_URL . 'assets/form.css', array(), LIBCAMP_VERSION );
	}

	/**
	 * Registers the signup form block (rendered on the server).
	 */
	public static function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		register_block_type(
			LIBCAMP_DIR . 'blocks/signup-form',
			array(
				'render_callback' => array( __CLASS__, 'render_block' ),
			)
		);
	}

	/**
	 * Block render callback.
	 *
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string
	 */
	public static function render_block( $attributes ) {
		return self::render(
			array(
				'list'   => isset( $attributes['list'] ) ? (string) $attributes['list'] : '',
				'name'   => ! empty( $attributes['showName'] ) ? 'yes' : 'no',
				'button' => isset( $attributes['buttonText'] ) ? (string) $attributes['buttonText'] : '',
				'title'  => isset( $attributes['title'] ) ? (string) $attributes['title'] : '',
			)
		);
	}

	/**
	 * [liberation_campaign_form list="LIST_UID" name="yes" button="Subscribe" title="Join our newsletter"]
	 *
	 * @param array<string,string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'list'   => '',
				'name'   => 'yes',
				'button' => '',
				'title'  => '',
			),
			$atts,
			'liberation_campaign_form'
		);
		return self::render( $atts );
	}

	/**
	 * Form HTML.
	 *
	 * @param array<string,string> $atts Options.
	 * @return string
	 */
	public static function render( $atts ) {
		$list = LibCamp_Options::sanitize_uid( '' !== $atts['list'] ? $atts['list'] : LibCamp_Options::get( 'default_list' ) );
		if ( '' === $list || ! LibCamp_Options::is_connected() ) {
			if ( current_user_can( 'manage_options' ) ) {
				return '<p class="libcamp-notice">' . esc_html__( 'Liberation Campaign: connect your account and choose a list in Settings > Liberation Campaign to show this form.', 'liberation-campaign' ) . '</p>';
			}
			return '';
		}

		wp_enqueue_style( 'libcamp-form' );

		++self::$instance;
		$id        = 'libcamp-form-' . self::$instance;
		$show_name = 'no' !== strtolower( $atts['name'] );
		$button    = '' !== $atts['button'] ? $atts['button'] : __( 'Subscribe', 'liberation-campaign' );

		// Result message after the redirect back to this page.
		$status  = isset( $_GET['libcamp'] ) ? sanitize_key( wp_unslash( $_GET['libcamp'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$form_id = isset( $_GET['libcamp_form'] ) ? sanitize_key( wp_unslash( $_GET['libcamp_form'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.

		ob_start();
		?>
		<div class="libcamp-form-wrap" id="<?php echo esc_attr( $id ); ?>">
			<?php if ( '' !== $atts['title'] ) : ?>
				<h3 class="libcamp-form-title"><?php echo esc_html( $atts['title'] ); ?></h3>
			<?php endif; ?>
			<?php if ( $form_id === $id && 'subscribed' === $status ) : ?>
				<p class="libcamp-message libcamp-success" role="status"><?php esc_html_e( 'Thanks for subscribing! Please check your inbox to confirm, if asked.', 'liberation-campaign' ); ?></p>
			<?php elseif ( $form_id === $id && 'invalid' === $status ) : ?>
				<p class="libcamp-message libcamp-error" role="alert"><?php esc_html_e( 'Please enter a valid email address.', 'liberation-campaign' ); ?></p>
			<?php elseif ( $form_id === $id && 'error' === $status ) : ?>
				<p class="libcamp-message libcamp-error" role="alert"><?php esc_html_e( 'Sorry, something went wrong. Please try again later.', 'liberation-campaign' ); ?></p>
			<?php endif; ?>
			<form class="libcamp-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="libcamp_subscribe" />
				<input type="hidden" name="libcamp_list" value="<?php echo esc_attr( $list ); ?>" />
				<input type="hidden" name="libcamp_sig" value="<?php echo esc_attr( self::sign( $list ) ); ?>" />
				<input type="hidden" name="libcamp_form" value="<?php echo esc_attr( $id ); ?>" />
				<?php wp_nonce_field( 'libcamp_subscribe', 'libcamp_nonce' ); ?>
				<p class="libcamp-hp" aria-hidden="true">
					<label><?php esc_html_e( 'Leave this field empty', 'liberation-campaign' ); ?> <input type="text" name="libcamp_website" value="" tabindex="-1" autocomplete="off" /></label>
				</p>
				<?php if ( $show_name ) : ?>
					<p class="libcamp-field">
						<label for="<?php echo esc_attr( $id ); ?>-fname"><?php esc_html_e( 'First name', 'liberation-campaign' ); ?></label>
						<input type="text" id="<?php echo esc_attr( $id ); ?>-fname" name="libcamp_fname" autocomplete="given-name" />
					</p>
				<?php endif; ?>
				<p class="libcamp-field">
					<label for="<?php echo esc_attr( $id ); ?>-email"><?php esc_html_e( 'Email address', 'liberation-campaign' ); ?></label>
					<input type="email" id="<?php echo esc_attr( $id ); ?>-email" name="libcamp_email" required autocomplete="email" />
				</p>
				<p class="libcamp-submit">
					<button type="submit"><?php echo esc_html( $button ); ?></button>
				</p>
			</form>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Handles a form submission and redirects back.
	 */
	public static function handle_submit() {
		$back = wp_get_referer();
		$back = $back ? $back : home_url( '/' );
		$form = isset( $_POST['libcamp_form'] ) ? sanitize_key( wp_unslash( $_POST['libcamp_form'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified below.

		$redirect = function ( $status ) use ( $back, $form ) {
			$url = remove_query_arg( array( 'libcamp', 'libcamp_form' ), $back );
			$url = add_query_arg(
				array(
					'libcamp'      => $status,
					'libcamp_form' => $form,
				),
				$url
			);
			wp_safe_redirect( $url . '#' . $form );
			exit;
		};

		// Bots fill the hidden field; pretend it worked.
		if ( ! empty( $_POST['libcamp_website'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Honeypot check before nonce.
			$redirect( 'subscribed' );
		}

		/**
		 * Whether to require a valid nonce. Sites with long full-page caching can turn this off;
		 * the signed list UID and the honeypot still apply.
		 *
		 * @param bool $verify Default true.
		 */
		if ( apply_filters( 'libcamp_verify_form_nonce', true ) ) {
			$nonce = isset( $_POST['libcamp_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['libcamp_nonce'] ) ) : '';
			if ( ! wp_verify_nonce( $nonce, 'libcamp_subscribe' ) ) {
				$redirect( 'error' );
			}
		}

		$list = isset( $_POST['libcamp_list'] ) ? LibCamp_Options::sanitize_uid( sanitize_text_field( wp_unslash( $_POST['libcamp_list'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$sig  = isset( $_POST['libcamp_sig'] ) ? sanitize_text_field( wp_unslash( $_POST['libcamp_sig'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( '' === $list || ! hash_equals( self::sign( $list ), $sig ) ) {
			$redirect( 'error' );
		}

		$email = isset( $_POST['libcamp_email'] ) ? sanitize_email( wp_unslash( $_POST['libcamp_email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! is_email( $email ) ) {
			$redirect( 'invalid' );
		}

		$fields = array();
		if ( ! empty( $_POST['libcamp_fname'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$fields['FNAME'] = sanitize_text_field( wp_unslash( $_POST['libcamp_fname'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}

		$result = LibCamp_Api::subscribe( $list, $email, $fields );
		if ( is_wp_error( $result ) ) {
			LibCamp_Log::add( 'subscribe', $result->get_error_message() );
			$redirect( 'error' );
		}
		$redirect( 'subscribed' );
	}

	/**
	 * Signs a list UID so visitors can only subscribe to lists the site itself shows.
	 *
	 * @param string $list List UID.
	 * @return string
	 */
	private static function sign( $list ) {
		return substr( wp_hash( 'libcamp_list|' . $list ), 0, 20 );
	}
}
