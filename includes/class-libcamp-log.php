<?php
/**
 * Small log of recent sending errors, shown on the settings page.
 *
 * @package LiberationCampaign
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps the last 50 errors in a non-autoloaded option.
 */
class LibCamp_Log {

	const OPTION = 'libcamp_error_log';
	const MAX    = 50;

	/**
	 * Adds an entry.
	 *
	 * @param string $context Where it happened (mail, subscribe, ...).
	 * @param string $message What went wrong. Never includes the API key.
	 */
	public static function add( $context, $message ) {
		$log = self::all();
		array_unshift(
			$log,
			array(
				'time'    => time(),
				'context' => sanitize_key( $context ),
				'message' => wp_strip_all_tags( (string) $message ),
			)
		);
		update_option( self::OPTION, array_slice( $log, 0, self::MAX ), false );
	}

	/**
	 * All entries, newest first.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function all() {
		$log = get_option( self::OPTION, array() );
		return is_array( $log ) ? $log : array();
	}

	/**
	 * Empties the log.
	 */
	public static function clear() {
		delete_option( self::OPTION );
	}
}
