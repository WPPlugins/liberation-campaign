<?php
/**
 * Sends the site's emails (wp_mail) through Liberation Campaign.
 *
 * @package LiberationCampaign
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hooks pre_wp_mail and hands each message to the transactional email API.
 */
class LibCamp_Mailer {

	/** Total attachment size the plugin will send, in bytes. */
	const MAX_ATTACHMENT_BYTES = 10485760;

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_filter( 'pre_wp_mail', array( __CLASS__, 'pre_wp_mail' ), 10, 2 );
	}

	/**
	 * Short-circuits wp_mail() when sending through Campaign is turned on.
	 *
	 * @param null|bool           $return Short-circuit value from earlier filters.
	 * @param array<string,mixed> $atts   wp_mail() arguments: to, subject, message, headers, attachments.
	 * @return null|bool Null lets WordPress send normally.
	 */
	public static function pre_wp_mail( $return, $atts ) {
		if ( null !== $return || ! LibCamp_Options::get( 'mailer_enabled' ) || ! LibCamp_Options::is_connected() ) {
			return $return;
		}

		/**
		 * Lets a site skip Campaign for a particular message.
		 *
		 * @param bool  $use  Whether to send this message through Campaign.
		 * @param array $atts wp_mail() arguments.
		 */
		if ( ! apply_filters( 'libcamp_use_for_message', true, $atts ) ) {
			return $return;
		}

		$result = self::send( $atts );

		if ( true === $result ) {
			do_action( 'wp_mail_succeeded', $atts ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook.
			return true;
		}

		$error = is_wp_error( $result ) ? $result : new WP_Error( 'libcamp_send_failed', __( 'Sending through Liberation Campaign failed.', 'liberation-campaign' ) );
		$data  = $error->get_error_data();
		$all_failed = is_array( $data ) && ! empty( $data['all_failed'] );

		LibCamp_Log::add( 'mail', sprintf( '%s (%s)', $error->get_error_message(), self::subject_for_log( $atts ) ) );

		if ( $all_failed && LibCamp_Options::get( 'fallback' ) ) {
			LibCamp_Log::add( 'mail', __( 'Sent with the site\'s default mail method instead.', 'liberation-campaign' ) );
			return null;
		}

		$mail_data = $atts;
		$mail_data['phpmailer_exception_code'] = 0;
		do_action( 'wp_mail_failed', new WP_Error( 'wp_mail_failed', $error->get_error_message(), $mail_data ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook.
		return false;
	}

	/**
	 * Builds and sends one API request per recipient.
	 *
	 * @param array<string,mixed> $atts wp_mail() arguments.
	 * @return true|WP_Error
	 */
	public static function send( $atts ) {
		$headers = self::parse_headers( isset( $atts['headers'] ) ? $atts['headers'] : array() );

		$recipients = array_merge(
			self::parse_addresses( isset( $atts['to'] ) ? $atts['to'] : array() ),
			$headers['cc'],
			$headers['bcc']
		);
		if ( ! $recipients ) {
			return new WP_Error( 'libcamp_no_recipient', __( 'The message has no valid recipient.', 'liberation-campaign' ), array( 'all_failed' => true ) );
		}

		// Sender: forced setting, then the From header, then the WordPress filters (WooCommerce sets these).
		$from_email = $headers['from_email'];
		$from_name  = $headers['from_name'];
		if ( '' === $from_email ) {
			$from_email = apply_filters( 'wp_mail_from', self::default_from_email() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook.
		}
		if ( '' === $from_name ) {
			$from_name = apply_filters( 'wp_mail_from_name', 'WordPress' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook.
		}
		if ( LibCamp_Options::get( 'force_from' ) ) {
			if ( LibCamp_Options::get( 'from_email' ) ) {
				$from_email = LibCamp_Options::get( 'from_email' );
			}
			if ( LibCamp_Options::get( 'from_name' ) ) {
				$from_name = LibCamp_Options::get( 'from_name' );
			}
		}

		$content_type = '' !== $headers['content_type'] ? $headers['content_type'] : apply_filters( 'wp_mail_content_type', 'text/plain' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook.
		$message      = isset( $atts['message'] ) ? (string) $atts['message'] : '';

		if ( false !== stripos( $content_type, 'text/html' ) ) {
			$body       = $message;
			$plain_text = '';
		} else {
			$body       = '<html><body>' . nl2br( make_clickable( esc_html( $message ) ) ) . '</body></html>';
			$plain_text = $message;
		}

		$attachments = self::attachments( isset( $atts['attachments'] ) ? $atts['attachments'] : array() );
		if ( is_wp_error( $attachments ) ) {
			$attachments->add_data( array( 'all_failed' => true ) );
			return $attachments;
		}

		$base = array(
			'from_name'      => wp_specialchars_decode( (string) $from_name, ENT_QUOTES ),
			'from_email'     => (string) $from_email,
			'reply_to_name'  => $headers['reply_to_name'],
			'reply_to_email' => $headers['reply_to_email'],
			'subject'        => wp_specialchars_decode( isset( $atts['subject'] ) ? (string) $atts['subject'] : '', ENT_QUOTES ),
			'body'           => $body,
			'plain_text'     => $plain_text,
			'attachments'    => $attachments,
		);

		$failed = array();
		foreach ( $recipients as $recipient ) {
			$email = array_merge(
				$base,
				array(
					'to_name'  => '' !== $recipient['name'] ? $recipient['name'] : $recipient['email'],
					'to_email' => $recipient['email'],
				)
			);

			/**
			 * Filters the fields sent to the transactional email API for one recipient.
			 *
			 * @param array $email Fields.
			 * @param array $atts  wp_mail() arguments.
			 */
			$email  = apply_filters( 'libcamp_transactional_email', $email, $atts );
			$result = LibCamp_Api::send_transactional( $email );
			if ( is_wp_error( $result ) ) {
				$failed[] = $recipient['email'] . ': ' . $result->get_error_message();
			}
		}

		if ( ! $failed ) {
			return true;
		}

		return new WP_Error(
			'libcamp_send_failed',
			implode( '; ', $failed ),
			array( 'all_failed' => count( $failed ) === count( $recipients ) )
		);
	}

	/**
	 * Parses wp_mail() headers.
	 *
	 * @param string|string[] $headers Raw headers.
	 * @return array<string,mixed>
	 */
	public static function parse_headers( $headers ) {
		$out = array(
			'from_email'     => '',
			'from_name'      => '',
			'reply_to_email' => '',
			'reply_to_name'  => '',
			'content_type'   => '',
			'cc'             => array(),
			'bcc'            => array(),
		);

		if ( ! is_array( $headers ) ) {
			$headers = explode( "\n", str_replace( "\r\n", "\n", (string) $headers ) );
		}

		foreach ( $headers as $header ) {
			if ( false === strpos( (string) $header, ':' ) ) {
				continue;
			}
			list( $name, $value ) = explode( ':', (string) $header, 2 );
			$name  = strtolower( trim( $name ) );
			$value = trim( $value );

			switch ( $name ) {
				case 'from':
					$from = self::parse_addresses( $value );
					if ( $from ) {
						$out['from_email'] = $from[0]['email'];
						$out['from_name']  = $from[0]['name'];
					}
					break;
				case 'reply-to':
					$reply = self::parse_addresses( $value );
					if ( $reply ) {
						$out['reply_to_email'] = $reply[0]['email'];
						$out['reply_to_name']  = $reply[0]['name'];
					}
					break;
				case 'content-type':
					$parts               = explode( ';', $value );
					$out['content_type'] = strtolower( trim( $parts[0] ) );
					break;
				case 'cc':
					$out['cc'] = array_merge( $out['cc'], self::parse_addresses( $value ) );
					break;
				case 'bcc':
					$out['bcc'] = array_merge( $out['bcc'], self::parse_addresses( $value ) );
					break;
			}
		}
		return $out;
	}

	/**
	 * Parses "Name <email>, email2" style lists.
	 *
	 * @param string|string[] $list Addresses.
	 * @return array<int,array<string,string>>
	 */
	public static function parse_addresses( $list ) {
		if ( ! is_array( $list ) ) {
			$list = explode( ',', (string) $list );
		}
		$out = array();
		foreach ( $list as $item ) {
			$item = trim( (string) $item );
			if ( '' === $item ) {
				continue;
			}
			$name  = '';
			$email = $item;
			if ( preg_match( '/^(.*)<(.+)>\s*$/', $item, $m ) ) {
				$name  = trim( trim( $m[1] ), '"\'' );
				$email = trim( $m[2] );
			}
			$email = sanitize_email( $email );
			if ( is_email( $email ) ) {
				$out[] = array(
					'name'  => $name,
					'email' => $email,
				);
			}
		}
		return $out;
	}

	/**
	 * Encodes attachments for the API.
	 *
	 * @param string|string[] $attachments File paths (keys may be file names).
	 * @return array<int,array<string,string>>|WP_Error
	 */
	private static function attachments( $attachments ) {
		if ( ! is_array( $attachments ) ) {
			$attachments = explode( "\n", str_replace( "\r\n", "\n", (string) $attachments ) );
		}
		$out   = array();
		$total = 0;
		foreach ( $attachments as $key => $path ) {
			$path = trim( (string) $path );
			if ( '' === $path ) {
				continue;
			}
			if ( ! is_readable( $path ) || ! is_file( $path ) ) {
				/* translators: %s: file name. */
				return new WP_Error( 'libcamp_attachment', sprintf( __( 'Attachment %s could not be read.', 'liberation-campaign' ), basename( $path ) ) );
			}
			$total += (int) filesize( $path );
			if ( $total > self::MAX_ATTACHMENT_BYTES ) {
				return new WP_Error( 'libcamp_attachment', __( 'Attachments are larger than 10 MB.', 'liberation-campaign' ) );
			}
			$name = is_string( $key ) && '' !== $key ? $key : basename( $path );
			$type = wp_check_filetype( $name );
			$data = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file attached by WordPress.
			$out[] = array(
				'name' => $name,
				'type' => ! empty( $type['type'] ) ? $type['type'] : 'application/octet-stream',
				'data' => base64_encode( (string) $data ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- The API expects base64 file content.
			);
		}
		return $out;
	}

	/**
	 * Same default sender WordPress core uses.
	 *
	 * @return string
	 */
	private static function default_from_email() {
		$host = wp_parse_url( network_home_url(), PHP_URL_HOST );
		$host = is_string( $host ) ? preg_replace( '/^www\./', '', $host ) : 'localhost';
		return 'wordpress@' . $host;
	}

	/**
	 * Subject for the error log.
	 *
	 * @param array<string,mixed> $atts wp_mail() arguments.
	 * @return string
	 */
	private static function subject_for_log( $atts ) {
		$subject = isset( $atts['subject'] ) ? (string) $atts['subject'] : '';
		/* translators: %s: email subject. */
		return sprintf( __( 'subject: %s', 'liberation-campaign' ), wp_html_excerpt( $subject, 80, '...' ) );
	}
}
