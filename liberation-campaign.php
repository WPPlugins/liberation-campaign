<?php
/**
 * Plugin Name:       Liberation Campaign
 * Plugin URI:        https://liberationtek.com/email-marketing-platform/
 * Description:       Connects your site to Liberation Campaign: sends your site's emails (WooCommerce orders, password resets, contact forms) through your Campaign account and adds signup forms and a checkout opt-in for your mailing lists.
 * Version:           1.0.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Liberation Technology Services
 * Author URI:        https://liberationtek.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       liberation-campaign
 *
 * @package LiberationCampaign
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LIBCAMP_VERSION', '1.0.1' );
define( 'LIBCAMP_FILE', __FILE__ );
define( 'LIBCAMP_DIR', plugin_dir_path( __FILE__ ) );
define( 'LIBCAMP_URL', plugin_dir_url( __FILE__ ) );
define( 'LIBCAMP_DEFAULT_API_URL', 'https://liberationtekcampaign.com/api' );

require_once LIBCAMP_DIR . 'includes/class-libcamp-options.php';
require_once LIBCAMP_DIR . 'includes/class-libcamp-log.php';
require_once LIBCAMP_DIR . 'includes/class-libcamp-api.php';
require_once LIBCAMP_DIR . 'includes/class-libcamp-mailer.php';
require_once LIBCAMP_DIR . 'includes/class-libcamp-forms.php';
require_once LIBCAMP_DIR . 'includes/class-libcamp-woocommerce.php';
require_once LIBCAMP_DIR . 'includes/class-libcamp-admin.php';

LibCamp_Mailer::init();
LibCamp_Forms::init();
LibCamp_WooCommerce::init();

if ( is_admin() ) {
	LibCamp_Admin::init();
}

/**
 * Adds a Settings link on the Plugins screen.
 *
 * @param string[] $links Existing action links.
 * @return string[]
 */
function libcamp_action_links( $links ) {
	$url = admin_url( 'options-general.php?page=liberation-campaign' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'liberation-campaign' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'libcamp_action_links' );
