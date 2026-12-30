<?php
/**
 * Remove the log table, settings and scheduled clean-up.
 *
 * @package AI_Crawler_Log
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}aicl_hits" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
delete_option( 'aicl_settings' );
delete_option( 'aicl_db_version' );
wp_clear_scheduled_hook( 'aicl_cleanup' );
