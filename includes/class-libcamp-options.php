<?php
/**
 * Plugin options.
 *
 * @package LiberationCampaign
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and sanitizes the plugin's single options array.
 */
class LibCamp_Options {

	const OPTION = 'libcamp_settings';

	/**
	 * Default values.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'api_url'          => LIBCAMP_DEFAULT_API_URL,
			'api_key'          => '',
			'mailer_enabled'   => 0,
			'from_email'       => '',
			'from_name'        => '',
			'force_from'       => 1,
			'fallback'         => 1,
			'default_list'     => '',
			'woo_optin'        => 0,
			'woo_list'         => '',
			'woo_label'        => '',
			'woo_default'      => 0,
		);
	}

	/**
	 * All options merged with defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array_merge( self::defaults(), $saved );
	}

	/**
	 * One option.
	 *
	 * @param string $key Option key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Checkout checkbox text, with a translated default.
	 *
	 * @return string
	 */
	public static function woo_label() {
		$label = (string) self::get( 'woo_label' );
		return '' !== $label ? $label : __( 'Email me news and special offers', 'liberation-campaign' );
	}

	/**
	 * Whether an API key has been entered.
	 *
	 * @return bool
	 */
	public static function is_connected() {
		return '' !== (string) self::get( 'api_key' );
	}

	/**
	 * Sanitize callback for register_setting().
	 *
	 * @param mixed $input Raw input.
	 * @return array<string,mixed>
	 */
	public static function sanitize( $input ) {
		$old   = self::all();
		$input = is_array( $input ) ? $input : array();
		$out   = self::defaults();

		$api_url = isset( $input['api_url'] ) ? esc_url_raw( trim( (string) $input['api_url'] ), array( 'https' ) ) : '';
		$out['api_url'] = $api_url ? untrailingslashit( $api_url ) : LIBCAMP_DEFAULT_API_URL;

		// Keep the stored key when the field is left blank (the field is never pre-filled).
		$key            = isset( $input['api_key'] ) ? sanitize_text_field( (string) $input['api_key'] ) : '';
		$out['api_key'] = '' !== $key ? $key : (string) $old['api_key'];
		if ( ! empty( $input['api_key_clear'] ) ) {
			$out['api_key'] = '';
		}

		foreach ( array( 'mailer_enabled', 'force_from', 'fallback', 'woo_optin', 'woo_default' ) as $flag ) {
			$out[ $flag ] = empty( $input[ $flag ] ) ? 0 : 1;
		}

		$out['from_email']   = isset( $input['from_email'] ) ? sanitize_email( (string) $input['from_email'] ) : '';
		$out['from_name']    = isset( $input['from_name'] ) ? sanitize_text_field( (string) $input['from_name'] ) : '';
		$out['default_list'] = isset( $input['default_list'] ) ? self::sanitize_uid( $input['default_list'] ) : '';
		$out['woo_list']     = isset( $input['woo_list'] ) ? self::sanitize_uid( $input['woo_list'] ) : '';
		$out['woo_label']    = isset( $input['woo_label'] ) ? sanitize_text_field( (string) $input['woo_label'] ) : $out['woo_label'];

		return $out;
	}

	/**
	 * List UIDs are short alphanumeric strings.
	 *
	 * @param mixed $uid Raw value.
	 * @return string
	 */
	public static function sanitize_uid( $uid ) {
		return substr( preg_replace( '/[^a-zA-Z0-9]/', '', (string) $uid ), 0, 40 );
	}
}
