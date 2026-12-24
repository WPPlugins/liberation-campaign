<?php
/**
 * WooCommerce checkout opt-in.
 *
 * @package LiberationCampaign
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds a "subscribe" checkbox to checkout (classic and block checkout) and adds
 * customers who tick it to the chosen list.
 */
class LibCamp_WooCommerce {

	const FIELD_ID = 'liberation-campaign/subscribe';
	const META_KEY = '_libcamp_subscribe';

	/**
	 * Registers hooks once WooCommerce is loaded.
	 */
	public static function init() {
		add_action( 'woocommerce_init', array( __CLASS__, 'setup' ) );
	}

	/**
	 * Whether the opt-in is turned on and usable.
	 *
	 * @return bool
	 */
	private static function enabled() {
		return LibCamp_Options::get( 'woo_optin' ) && LibCamp_Options::is_connected() && '' !== LibCamp_Options::get( 'woo_list' );
	}

	/**
	 * Hooks checkout.
	 */
	public static function setup() {
		if ( ! self::enabled() ) {
			return;
		}

		// Classic checkout.
		add_action( 'woocommerce_review_order_before_submit', array( __CLASS__, 'classic_field' ) );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'classic_save' ), 10, 2 );

		// Block checkout (WooCommerce 8.9+).
		if ( function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			woocommerce_register_additional_checkout_field(
				array(
					'id'       => self::FIELD_ID,
					'label'    => LibCamp_Options::woo_label(),
					'location' => 'order',
					'type'     => 'checkbox',
				)
			);
		}

		// Subscribe once the order is paid or on hold, so abandoned checkouts are not added.
		add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'maybe_subscribe' ) );
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'maybe_subscribe' ) );
		add_action( 'woocommerce_order_status_on-hold', array( __CLASS__, 'maybe_subscribe' ) );
	}

	/**
	 * Classic checkout checkbox.
	 */
	public static function classic_field() {
		$checked = (bool) LibCamp_Options::get( 'woo_default' );
		echo '<p class="form-row libcamp-optin"><label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox">';
		echo '<input type="checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" name="libcamp_subscribe" value="1" ' . checked( $checked, true, false ) . ' /> ';
		echo '<span>' . esc_html( LibCamp_Options::woo_label() ) . '</span>';
		echo '</label></p>';
	}

	/**
	 * Saves the classic checkbox on the order. WooCommerce has already verified the checkout nonce.
	 *
	 * @param WC_Order            $order Order.
	 * @param array<string,mixed> $data  Posted checkout data.
	 */
	public static function classic_save( $order, $data ) {
		unset( $data );
		if ( ! empty( $_POST['libcamp_subscribe'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checkout nonce checked by WooCommerce.
			$order->update_meta_data( self::META_KEY, 'yes' );
		}
	}

	/**
	 * Adds the customer to the list if they opted in.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function maybe_subscribe( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || 'done' === $order->get_meta( '_libcamp_subscribed' ) ) {
			return;
		}

		$opted_in = 'yes' === $order->get_meta( self::META_KEY );
		if ( ! $opted_in && class_exists( '\Automattic\WooCommerce\Blocks\Package' ) ) {
			try {
				$fields   = \Automattic\WooCommerce\Blocks\Package::container()->get( \Automattic\WooCommerce\Blocks\Domain\Services\CheckoutFields::class );
				$opted_in = (bool) $fields->get_field_from_object( self::FIELD_ID, $order, 'other' );
			} catch ( \Throwable $e ) {
				$opted_in = false;
			}
		}
		if ( ! $opted_in ) {
			return;
		}

		$result = LibCamp_Api::subscribe(
			(string) LibCamp_Options::get( 'woo_list' ),
			$order->get_billing_email(),
			array(
				'FNAME' => $order->get_billing_first_name(),
				'LNAME' => $order->get_billing_last_name(),
			)
		);

		if ( is_wp_error( $result ) ) {
			LibCamp_Log::add( 'checkout', $result->get_error_message() );
			return;
		}
		$order->update_meta_data( '_libcamp_subscribed', 'done' );
		$order->save();
	}
}
