<?php
/**
 * Plugin Name:       AI Crawler Log
 * Plugin URI:        https://github.com/tanveerjafri/wp-ai-crawler-log
 * Description:       See which pages ChatGPT, Claude, Perplexity and other AI crawlers read, which errors they get, and how many visitors arrive from AI assistants. No IP addresses stored, no external requests.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Tanveer Jafri
 * Author URI:        https://tanveerjafri.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ai-crawler-log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AICL_VERSION', '1.0.0' );
define( 'AICL_DB_VERSION', '1' );
define( 'AICL_FILE', __FILE__ );
define( 'AICL_DIR', plugin_dir_path( __FILE__ ) );
define( 'AICL_URL', plugin_dir_url( __FILE__ ) );

require_once AICL_DIR . 'includes/agents.php';
require_once AICL_DIR . 'includes/store.php';
require_once AICL_DIR . 'includes/logger.php';
require_once AICL_DIR . 'includes/admin.php';

register_activation_hook( __FILE__, 'aicl_activate' );
register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'aicl_cleanup' );
} );

add_action( 'plugins_loaded', function () {
	if ( get_option( 'aicl_db_version' ) !== AICL_DB_VERSION ) {
		aicl_install_table();
	}
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'tools.php?page=ai-crawler-log' ) ) . '">' . esc_html__( 'View log', 'ai-crawler-log' ) . '</a>' );
	return $links;
} );
