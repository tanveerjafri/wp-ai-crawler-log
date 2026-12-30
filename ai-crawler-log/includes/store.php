<?php
/**
 * The log table: create, write, read and clean up.
 *
 * @package AI_Crawler_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Table name.
 *
 * @return string
 */
function aicl_table() {
	global $wpdb;
	return $wpdb->prefix . 'aicl_hits';
}

/** Create or update the table. */
function aicl_install_table() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table   = aicl_table();
	$charset = $wpdb->get_charset_collate();
	dbDelta( "CREATE TABLE $table (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		hit_time datetime NOT NULL,
		kind varchar(10) NOT NULL,
		agent varchar(60) NOT NULL,
		path varchar(255) NOT NULL,
		status smallint(5) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY hit_time (hit_time),
		KEY agent (agent)
	) $charset;" );
	update_option( 'aicl_db_version', AICL_DB_VERSION, false );
}

/** Activation: table and daily clean-up. */
function aicl_activate() {
	aicl_install_table();
	add_option( 'aicl_settings', aicl_settings_defaults(), '', false );
	if ( ! wp_next_scheduled( 'aicl_cleanup' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'aicl_cleanup' );
	}
}

/**
 * Default settings.
 *
 * @return array
 */
function aicl_settings_defaults() {
	return array(
		'keep_days'      => 90,
		'log_referrals'  => 1,
		'skip_editors'   => 1,
	);
}

/**
 * One setting.
 *
 * @param string $key Setting.
 * @return mixed
 */
function aicl_setting( $key ) {
	$saved = get_option( 'aicl_settings', array() );
	$all   = wp_parse_args( is_array( $saved ) ? $saved : array(), aicl_settings_defaults() );
	return isset( $all[ $key ] ) ? $all[ $key ] : null;
}

/**
 * Save one hit.
 *
 * @param string $kind   crawler or referral.
 * @param string $agent  Crawler token or assistant name.
 * @param string $path   Request path.
 * @param int    $status HTTP status.
 */
function aicl_insert( $kind, $agent, $path, $status ) {
	global $wpdb;
	$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		aicl_table(),
		array(
			'hit_time' => current_time( 'mysql', true ),
			'kind'     => substr( $kind, 0, 10 ),
			'agent'    => substr( $agent, 0, 60 ),
			'path'     => substr( $path, 0, 255 ),
			'status'   => (int) $status,
		),
		array( '%s', '%s', '%s', '%s', '%d' )
	);
}

/**
 * Oldest time to include, in UTC, for a range of days.
 *
 * @param int $days Days.
 * @return string
 */
function aicl_since( $days ) {
	return gmdate( 'Y-m-d H:i:s', time() - max( 1, (int) $days ) * DAY_IN_SECONDS );
}

/**
 * Hits per agent.
 *
 * @param string $kind crawler or referral.
 * @param int    $days Days.
 * @return array[] agent, hits, last_seen, errors.
 */
function aicl_by_agent( $kind, $days ) {
	global $wpdb;
	$table = aicl_table();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	return $wpdb->get_results( $wpdb->prepare( "SELECT agent, COUNT(*) AS hits, MAX(hit_time) AS last_seen, SUM(CASE WHEN status >= 400 THEN 1 ELSE 0 END) AS errors FROM $table WHERE kind = %s AND hit_time >= %s GROUP BY agent ORDER BY hits DESC", $kind, aicl_since( $days ) ), ARRAY_A );
}

/**
 * Most visited paths.
 *
 * @param string $kind  crawler or referral.
 * @param int    $days  Days.
 * @param int    $limit Rows.
 * @return array[] path, hits, agents.
 */
function aicl_top_paths( $kind, $days, $limit = 20 ) {
	global $wpdb;
	$table = aicl_table();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT path, agent, COUNT(*) AS hits FROM $table WHERE kind = %s AND hit_time >= %s GROUP BY path, agent", $kind, aicl_since( $days ) ), ARRAY_A );
	$paths = array();
	foreach ( (array) $rows as $row ) {
		$p = $row['path'];
		if ( ! isset( $paths[ $p ] ) ) {
			$paths[ $p ] = array( 'path' => $p, 'hits' => 0, 'agents' => array() );
		}
		$paths[ $p ]['hits']                     += (int) $row['hits'];
		$paths[ $p ]['agents'][ $row['agent'] ] = (int) $row['hits'];
	}
	usort( $paths, function ( $a, $b ) {
		return $b['hits'] - $a['hits'];
	} );
	return array_slice( $paths, 0, $limit );
}

/**
 * Error responses served to AI crawlers.
 *
 * @param int $days  Days.
 * @param int $limit Rows.
 * @return array[] path, status, hits.
 */
function aicl_errors( $days, $limit = 20 ) {
	global $wpdb;
	$table = aicl_table();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	return $wpdb->get_results( $wpdb->prepare( "SELECT path, status, COUNT(*) AS hits FROM $table WHERE kind = 'crawler' AND status >= 400 AND hit_time >= %s GROUP BY path, status ORDER BY hits DESC LIMIT %d", aicl_since( $days ), $limit ), ARRAY_A );
}

/**
 * Latest hits.
 *
 * @param int    $limit Rows.
 * @param string $agent Only this agent, or empty for all.
 * @return array[]
 */
function aicl_recent( $limit = 50, $agent = '' ) {
	global $wpdb;
	$table = aicl_table();
	if ( '' !== $agent ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE agent = %s ORDER BY id DESC LIMIT %d", $agent, $limit ), ARRAY_A );
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table ORDER BY id DESC LIMIT %d", $limit ), ARRAY_A );
}

/**
 * All hits in a range, oldest first, for export.
 *
 * @param int $days Days.
 * @return array[]
 */
function aicl_export_rows( $days ) {
	global $wpdb;
	$table = aicl_table();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	return $wpdb->get_results( $wpdb->prepare( "SELECT hit_time, kind, agent, path, status FROM $table WHERE hit_time >= %s ORDER BY id ASC LIMIT 100000", aicl_since( $days ) ), ARRAY_A );
}

/**
 * Delete old hits, or all of them.
 *
 * @param int|null $keep_days Days to keep, or null to delete everything.
 */
function aicl_prune( $keep_days = null ) {
	global $wpdb;
	$table = aicl_table();
	if ( null === $keep_days ) {
		$wpdb->query( "DELETE FROM $table" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( $wpdb->prepare( "DELETE FROM $table WHERE hit_time < %s", aicl_since( $keep_days ) ) );
}

add_action( 'aicl_cleanup', function () {
	aicl_prune( max( 1, (int) aicl_setting( 'keep_days' ) ) );
} );
