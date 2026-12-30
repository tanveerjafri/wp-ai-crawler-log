<?php
/**
 * Spot AI crawlers and AI referrals on each request, and log them when the response is done.
 *
 * @package AI_Crawler_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What to log for this request, or null.
 *
 * @return array|null kind, agent, path.
 */
function aicl_classify_request() {
	if ( is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) || empty( $_SERVER['REQUEST_URI'] ) ) {
		return null;
	}
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
	if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
		return null;
	}
	$path = (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ); // Query strings are never stored.
	$path = '' === $path ? '/' : $path;

	$ua    = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	$agent = aicl_match_crawler( $ua );
	if ( '' !== $agent ) {
		return array( 'crawler', $agent, $path );
	}

	if ( ! aicl_setting( 'log_referrals' ) ) {
		return null;
	}
	if ( aicl_setting( 'skip_editors' ) && is_user_logged_in() && current_user_can( 'edit_posts' ) ) {
		return null;
	}
	$referer = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
	$utm     = isset( $_GET['utm_source'] ) ? sanitize_text_field( wp_unslash( $_GET['utm_source'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$from    = aicl_match_referrer( $referer, $utm );
	if ( '' !== $from && 0 !== strpos( $path, '/wp-json/' ) ) {
		return array( 'referral', $from, $path );
	}
	return null;
}

add_action( 'init', function () {
	$hit = aicl_classify_request();
	if ( ! $hit ) {
		return;
	}
	$hit = apply_filters( 'aicl_hit', $hit );
	if ( ! $hit ) {
		return;
	}
	// Log at the very end, once the status code is known, even when another plugin calls exit.
	register_shutdown_function( function () use ( $hit ) {
		$status = http_response_code();
		aicl_insert( $hit[0], $hit[1], $hit[2], $status ? $status : 200 );
	} );
}, 0 );
