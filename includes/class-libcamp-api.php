<?php
/**
 * Liberation Campaign API client.
 *
 * @package LiberationCampaign
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Thin wrapper around the Campaign REST API (API key sent in the X-Api-Key header).
 */
class LibCamp_Api {

	/**
	 * Sends a request.
	 *
	 * @param string              $method HTTP method.
	 * @param string              $path   Path relative to the API URL, e.g. "lists".
	 * @param array<string,mixed> $body   Form fields (POST/PUT) or query args (GET).
	 * @return array<string,mixed>|WP_Error Decoded JSON body on success.
	 */
	public static function request( $method, $path, $body = array() ) {
		$key = (string) LibCamp_Options::get( 'api_key' );
		if ( '' === $key ) {
			return new WP_Error( 'libcamp_no_key', __( 'No Liberation Campaign API key is set.', 'liberation-campaign' ) );
		}

		$url  = trailingslashit( (string) LibCamp_Options::get( 'api_url' ) ) . ltrim( $path, '/' );
		$args = array(
			'method'  => strtoupper( $method ),
			'timeout' => 15,
			'headers' => array(
				'X-Api-Key' => $key,
				'Accept'    => 'application/json',
			),
		);

		if ( 'GET' === $args['method'] ) {
			if ( $body ) {
				$url = add_query_arg( $body, $url );
			}
		} else {
			$args['body'] = $body;
		}

		/**
		 * Filters the HTTP arguments for a Campaign API request.
		 *
		 * @param array  $args HTTP arguments.
		 * @param string $url  Request URL.
		 */
		$args = apply_filters( 'libcamp_api_request_args', $args, $url );

		$response = wp_remote_request( $url, $args );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $data ) ) {
			/* translators: %d: HTTP status code. */
			return new WP_Error( 'libcamp_bad_response', sprintf( __( 'Unexpected response from Liberation Campaign (HTTP %d).', 'liberation-campaign' ), $code ) );
		}

		if ( isset( $data['status'] ) && 'success' !== $data['status'] ) {
			$message = isset( $data['error'] ) ? self::error_text( $data['error'] ) : __( 'Unknown error.', 'liberation-campaign' );
			return new WP_Error( 'libcamp_api_error', $message, array( 'status' => $code ) );
		}

		if ( $code >= 400 ) {
			/* translators: %d: HTTP status code. */
			return new WP_Error( 'libcamp_http_error', sprintf( __( 'Liberation Campaign returned HTTP %d.', 'liberation-campaign' ), $code ) );
		}

		return $data;
	}

	/**
	 * The API returns either a string or a field => message array.
	 *
	 * @param mixed $error Error payload.
	 * @return string
	 */
	private static function error_text( $error ) {
		if ( is_array( $error ) ) {
			$parts = array();
			array_walk_recursive(
				$error,
				function ( $value ) use ( &$parts ) {
					$parts[] = (string) $value;
				}
			);
			return implode( ' ', $parts );
		}
		return (string) $error;
	}

	/**
	 * Queues one transactional email.
	 *
	 * @param array<string,mixed> $email Fields: to_name, to_email, from_name, from_email, reply_to_name, reply_to_email, subject, body, plain_text, attachments.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function send_transactional( $email ) {
		$email['send_at'] = gmdate( 'Y-m-d H:i:s' );

		// The API expects the HTML body and the plain-text version base64-encoded.
		foreach ( array( 'body', 'plain_text' ) as $field ) {
			if ( isset( $email[ $field ] ) && '' !== $email[ $field ] ) {
				$email[ $field ] = base64_encode( (string) $email[ $field ] ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Required by the Campaign API.
			}
		}

		$email = array_filter(
			$email,
			function ( $value ) {
				return '' !== $value && null !== $value && array() !== $value;
			}
		);
		return self::request( 'POST', 'transactional-emails', array( 'email' => $email ) );
	}

	/**
	 * The account's lists, for the settings screen.
	 *
	 * @return array<string,string>|WP_Error list_uid => name.
	 */
	public static function get_lists() {
		$data = self::request(
			'GET',
			'lists',
			array(
				'page'     => 1,
				'per_page' => 50,
			)
		);
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$lists   = array();
		$records = isset( $data['data']['records'] ) && is_array( $data['data']['records'] ) ? $data['data']['records'] : array();
		foreach ( $records as $record ) {
			if ( isset( $record['general']['list_uid'], $record['general']['name'] ) ) {
				$lists[ (string) $record['general']['list_uid'] ] = (string) $record['general']['name'];
			}
		}
		return $lists;
	}

	/**
	 * Adds a subscriber to a list. An address already on the list counts as success.
	 *
	 * @param string              $list_uid List UID.
	 * @param string              $email    Email address.
	 * @param array<string,string> $fields  Extra list fields, e.g. FNAME, LNAME.
	 * @return true|WP_Error
	 */
	public static function subscribe( $list_uid, $email, $fields = array() ) {
		$list_uid = LibCamp_Options::sanitize_uid( $list_uid );
		if ( '' === $list_uid ) {
			return new WP_Error( 'libcamp_no_list', __( 'No list is selected.', 'liberation-campaign' ) );
		}
		$body = array_merge( array_filter( $fields, 'strlen' ), array( 'EMAIL' => $email ) );

		$result = self::request( 'POST', 'lists/' . rawurlencode( $list_uid ) . '/subscribers', $body );
		if ( is_wp_error( $result ) && false !== stripos( $result->get_error_message(), 'already exists' ) ) {
			return true;
		}
		return is_wp_error( $result ) ? $result : true;
	}
}
