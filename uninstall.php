<?php
/**
 * Removes the plugin's options when it is deleted.
 *
 * @package LiberationCampaign
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'libcamp_settings' );
delete_option( 'libcamp_error_log' );
delete_transient( 'libcamp_lists' );
