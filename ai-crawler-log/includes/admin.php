<?php
/**
 * Tools > AI Crawler Log, the dashboard widget, settings and export.
 *
 * @package AI_Crawler_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', function () {
	add_management_page( __( 'AI Crawler Log', 'ai-crawler-log' ), __( 'AI Crawler Log', 'ai-crawler-log' ), 'manage_options', 'ai-crawler-log', 'aicl_render_page' );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'tools_page_ai-crawler-log' === $hook || 'index.php' === $hook ) {
		wp_enqueue_style( 'aicl-admin', AICL_URL . 'assets/admin.css', array(), AICL_VERSION );
	}
} );

/**
 * Selected range in days.
 *
 * @return int
 */
function aicl_current_days() {
	$days = isset( $_GET['days'] ) ? absint( $_GET['days'] ) : 30; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return in_array( $days, array( 1, 7, 30, 90, 365 ), true ) ? $days : 30;
}

/**
 * A path as a link to the page on this site.
 *
 * @param string $path Path.
 * @return string HTML.
 */
function aicl_path_link( $path ) {
	return '<a href="' . esc_url( home_url( $path ) ) . '" target="_blank" rel="noopener"><code>' . esc_html( $path ) . '</code></a>';
}

/**
 * Local time for a UTC database time.
 *
 * @param string $utc Time.
 * @return string
 */
function aicl_local_time( $utc ) {
	return esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $utc . ' UTC' ) ) );
}

// Save settings, export CSV and clear the log.
add_action( 'admin_post_aicl_settings', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'ai-crawler-log' ) );
	}
	check_admin_referer( 'aicl_settings' );
	update_option( 'aicl_settings', array(
		'keep_days'     => max( 1, min( 3650, absint( $_POST['keep_days'] ?? 90 ) ) ),
		'log_referrals' => empty( $_POST['log_referrals'] ) ? 0 : 1,
		'skip_editors'  => empty( $_POST['skip_editors'] ) ? 0 : 1,
	), false );
	wp_safe_redirect( add_query_arg( array( 'page' => 'ai-crawler-log', 'saved' => 1 ), admin_url( 'tools.php' ) ) );
	exit;
} );

add_action( 'admin_post_aicl_clear', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'ai-crawler-log' ) );
	}
	check_admin_referer( 'aicl_clear' );
	aicl_prune();
	wp_safe_redirect( add_query_arg( array( 'page' => 'ai-crawler-log', 'cleared' => 1 ), admin_url( 'tools.php' ) ) );
	exit;
} );

add_action( 'admin_post_aicl_export', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'ai-crawler-log' ) );
	}
	check_admin_referer( 'aicl_export' );
	$days = aicl_current_days();
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="ai-crawler-log-' . gmdate( 'Y-m-d' ) . '.csv"' );
	$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	fputcsv( $out, array( 'time_utc', 'kind', 'agent', 'path', 'status' ) );
	foreach ( aicl_export_rows( $days ) as $row ) {
		// Cells that start with = + - @ could run as formulas in a spreadsheet.
		$row = array_map( function ( $cell ) {
			return preg_match( '/^[=+\-@]/', (string) $cell ) ? "'" . $cell : $cell;
		}, $row );
		fputcsv( $out, $row );
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	exit;
} );

/** Print the log page. */
function aicl_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$days      = aicl_current_days();
	$crawlers  = aicl_by_agent( 'crawler', $days );
	$referrals = aicl_by_agent( 'referral', $days );
	$known     = aicl_crawlers();
	$total     = array_sum( wp_list_pluck( $crawlers, 'hits' ) );
	$errors    = array_sum( wp_list_pluck( $crawlers, 'errors' ) );
	$visits    = array_sum( wp_list_pluck( $referrals, 'hits' ) );
	$base      = admin_url( 'tools.php?page=ai-crawler-log' );
	?>
	<div class="wrap aicl-wrap">
		<h1><?php esc_html_e( 'AI Crawler Log', 'ai-crawler-log' ); ?></h1>
		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'ai-crawler-log' ); ?></p></div>
		<?php elseif ( isset( $_GET['cleared'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'The log is empty now.', 'ai-crawler-log' ); ?></p></div>
		<?php endif; ?>

		<p class="aicl-range">
			<?php
			$ranges = array( 1 => __( '24 hours', 'ai-crawler-log' ), 7 => __( '7 days', 'ai-crawler-log' ), 30 => __( '30 days', 'ai-crawler-log' ), 90 => __( '90 days', 'ai-crawler-log' ), 365 => __( '12 months', 'ai-crawler-log' ) );
			foreach ( $ranges as $value => $label ) {
				printf( '<a class="button%s" href="%s">%s</a> ', $value === $days ? ' button-primary' : '', esc_url( add_query_arg( 'days', $value, $base ) ), esc_html( $label ) );
			}
			?>
			<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=aicl_export&days=' . $days ), 'aicl_export' ) ); ?>"><?php esc_html_e( 'Export CSV', 'ai-crawler-log' ); ?></a>
		</p>

		<div class="aicl-cards">
			<div class="aicl-card"><span class="aicl-num"><?php echo esc_html( number_format_i18n( $total ) ); ?></span><?php esc_html_e( 'pages read by AI crawlers', 'ai-crawler-log' ); ?></div>
			<div class="aicl-card"><span class="aicl-num"><?php echo esc_html( number_format_i18n( count( $crawlers ) ) ); ?></span><?php esc_html_e( 'different AI crawlers', 'ai-crawler-log' ); ?></div>
			<div class="aicl-card<?php echo $errors ? ' aicl-bad' : ''; ?>"><span class="aicl-num"><?php echo esc_html( number_format_i18n( $errors ) ); ?></span><?php esc_html_e( 'errors served to them', 'ai-crawler-log' ); ?></div>
			<div class="aicl-card"><span class="aicl-num"><?php echo esc_html( number_format_i18n( $visits ) ); ?></span><?php esc_html_e( 'visitors from AI assistants', 'ai-crawler-log' ); ?></div>
		</div>

		<?php if ( ! $total && ! $visits ) : ?>
			<div class="notice notice-info inline"><p><?php esc_html_e( 'Nothing logged in this period yet. AI crawlers visit on their own schedule, so give it a few days. If your site uses a page cache, cached pages are served without WordPress and are not logged; see the readme.', 'ai-crawler-log' ); ?></p></div>
		<?php endif; ?>

		<h2><?php esc_html_e( 'AI crawlers', 'ai-crawler-log' ); ?></h2>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Crawler', 'ai-crawler-log' ); ?></th><th><?php esc_html_e( 'Company', 'ai-crawler-log' ); ?></th><th><?php esc_html_e( 'Used for', 'ai-crawler-log' ); ?></th><th><?php esc_html_e( 'Pages read', 'ai-crawler-log' ); ?></th><th><?php esc_html_e( 'Errors', 'ai-crawler-log' ); ?></th><th><?php esc_html_e( 'Last seen', 'ai-crawler-log' ); ?></th></tr></thead>
			<tbody>
			<?php if ( ! $crawlers ) : ?>
				<tr><td colspan="6"><?php esc_html_e( 'No AI crawler visits in this period.', 'ai-crawler-log' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $crawlers as $row ) : $info = isset( $known[ $row['agent'] ] ) ? $known[ $row['agent'] ] : array( '', '' ); ?>
				<tr>
					<td><a href="<?php echo esc_url( add_query_arg( array( 'days' => $days, 'agent' => $row['agent'] ), $base ) . '#recent' ); ?>"><code><?php echo esc_html( $row['agent'] ); ?></code></a></td>
					<td><?php echo esc_html( $info[0] ); ?></td>
					<td><?php echo esc_html( aicl_purpose_label( $info[1] ) ); ?></td>
					<td><?php echo esc_html( number_format_i18n( $row['hits'] ) ); ?></td>
					<td><?php echo esc_html( number_format_i18n( $row['errors'] ) ); ?></td>
					<td><?php echo aicl_local_time( $row['last_seen'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<div class="aicl-cols">
			<div>
				<h2><?php esc_html_e( 'Pages AI crawlers read most', 'ai-crawler-log' ); ?></h2>
				<?php aicl_paths_table( aicl_top_paths( 'crawler', $days ), __( 'No pages yet.', 'ai-crawler-log' ) ); ?>
			</div>
			<div>
				<h2><?php esc_html_e( 'Pages visitors from AI assistants land on', 'ai-crawler-log' ); ?></h2>
				<?php aicl_paths_table( aicl_top_paths( 'referral', $days ), aicl_setting( 'log_referrals' ) ? __( 'No visitors from AI assistants yet.', 'ai-crawler-log' ) : __( 'Visitor logging is switched off below.', 'ai-crawler-log' ) ); ?>
			</div>
		</div>

		<?php $errs = aicl_errors( $days ); ?>
		<?php if ( $errs ) : ?>
			<h2><?php esc_html_e( 'Errors served to AI crawlers', 'ai-crawler-log' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Pages that answered AI crawlers with an error. Fix or redirect these so AI assistants do not drop them or link to broken pages.', 'ai-crawler-log' ); ?></p>
			<table class="widefat striped">
				<thead><tr><th><?php esc_html_e( 'Page', 'ai-crawler-log' ); ?></th><th><?php esc_html_e( 'Status', 'ai-crawler-log' ); ?></th><th><?php esc_html_e( 'Times', 'ai-crawler-log' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $errs as $row ) : ?>
					<tr><td><?php echo aicl_path_link( $row['path'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td><td><?php echo esc_html( $row['status'] ); ?></td><td><?php echo esc_html( number_format_i18n( $row['hits'] ) ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<?php
		$agent  = isset( $_GET['agent'] ) ? sanitize_text_field( wp_unslash( $_GET['agent'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$recent = aicl_recent( 50, $agent );
		?>
		<h2 id="recent">
			<?php
			/* translators: %s: crawler name. */
			echo esc_html( '' !== $agent ? sprintf( __( 'Latest visits from %s', 'ai-crawler-log' ), $agent ) : __( 'Latest visits', 'ai-crawler-log' ) );
			?>
			<?php if ( '' !== $agent ) : ?><a class="page-title-action" href="<?php echo esc_url( add_query_arg( 'days', $days, $base ) . '#recent' ); ?>"><?php esc_html_e( 'Show all', 'ai-crawler-log' ); ?></a><?php endif; ?>
		</h2>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Time', 'ai-crawler-log' ); ?></th><th><?php esc_html_e( 'Who', 'ai-crawler-log' ); ?></th><th><?php esc_html_e( 'Page', 'ai-crawler-log' ); ?></th><th><?php esc_html_e( 'Status', 'ai-crawler-log' ); ?></th></tr></thead>
			<tbody>
			<?php if ( ! $recent ) : ?>
				<tr><td colspan="4"><?php esc_html_e( 'Nothing logged yet.', 'ai-crawler-log' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $recent as $row ) : ?>
				<tr>
					<td><?php echo aicl_local_time( $row['hit_time'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
					<td><?php echo esc_html( 'referral' === $row['kind'] ? sprintf( /* translators: %s: assistant name. */ __( 'Visitor from %s', 'ai-crawler-log' ), $row['agent'] ) : $row['agent'] ); ?></td>
					<td><?php echo aicl_path_link( $row['path'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
					<td><?php echo esc_html( $row['status'] ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<h2><?php esc_html_e( 'Settings', 'ai-crawler-log' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="aicl_settings">
			<?php wp_nonce_field( 'aicl_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><label for="aicl-keep"><?php esc_html_e( 'Keep visits for', 'ai-crawler-log' ); ?></label></th><td><input type="number" min="1" max="3650" id="aicl-keep" name="keep_days" value="<?php echo esc_attr( aicl_setting( 'keep_days' ) ); ?>" class="small-text"> <?php esc_html_e( 'days', 'ai-crawler-log' ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Visitors', 'ai-crawler-log' ); ?></th><td>
					<label><input type="checkbox" name="log_referrals" value="1" <?php checked( aicl_setting( 'log_referrals' ) ); ?>> <?php esc_html_e( 'Count visitors who arrive from ChatGPT, Perplexity, Claude, Gemini and other AI assistants', 'ai-crawler-log' ); ?></label><br>
					<label><input type="checkbox" name="skip_editors" value="1" <?php checked( aicl_setting( 'skip_editors' ) ); ?>> <?php esc_html_e( 'Leave out signed-in editors and admins', 'ai-crawler-log' ); ?></label>
					<p class="description"><?php esc_html_e( 'Only the page, the time, the status and the assistant or crawler name are stored. No IP addresses, user agents or query strings.', 'ai-crawler-log' ); ?></p>
				</td></tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Delete every logged visit?', 'ai-crawler-log' ) ); ?>');">
			<input type="hidden" name="action" value="aicl_clear">
			<?php wp_nonce_field( 'aicl_clear' ); ?>
			<?php submit_button( __( 'Delete the whole log', 'ai-crawler-log' ), 'delete', 'submit', false ); ?>
		</form>
	</div>
	<?php
}

/**
 * Table of paths with who visited them.
 *
 * @param array[] $rows  Rows from aicl_top_paths().
 * @param string  $empty Text when there are none.
 */
function aicl_paths_table( $rows, $empty ) {
	echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Page', 'ai-crawler-log' ) . '</th><th>' . esc_html__( 'Visits', 'ai-crawler-log' ) . '</th><th>' . esc_html__( 'From', 'ai-crawler-log' ) . '</th></tr></thead><tbody>';
	if ( ! $rows ) {
		echo '<tr><td colspan="3">' . esc_html( $empty ) . '</td></tr>';
	}
	foreach ( $rows as $row ) {
		arsort( $row['agents'] );
		$who = array();
		foreach ( array_slice( $row['agents'], 0, 4, true ) as $name => $hits ) {
			$who[] = esc_html( $name ) . ' <span class="aicl-muted">' . esc_html( number_format_i18n( $hits ) ) . '</span>';
		}
		echo '<tr><td>' . aicl_path_link( $row['path'] ) . '</td><td>' . esc_html( number_format_i18n( $row['hits'] ) ) . '</td><td>' . implode( ', ', $who ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	}
	echo '</tbody></table>';
}

add_action( 'wp_dashboard_setup', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	wp_add_dashboard_widget( 'aicl_widget', __( 'AI crawlers this week', 'ai-crawler-log' ), function () {
		$crawlers  = aicl_by_agent( 'crawler', 7 );
		$referrals = aicl_by_agent( 'referral', 7 );
		if ( ! $crawlers && ! $referrals ) {
			echo '<p>' . esc_html__( 'No AI crawler visits in the last 7 days.', 'ai-crawler-log' ) . '</p>';
		} else {
			echo '<ul class="aicl-widget">';
			foreach ( array_slice( $crawlers, 0, 5 ) as $row ) {
				echo '<li><code>' . esc_html( $row['agent'] ) . '</code> <strong>' . esc_html( number_format_i18n( $row['hits'] ) ) . '</strong></li>';
			}
			$visits = array_sum( wp_list_pluck( $referrals, 'hits' ) );
			/* translators: %s: number of visitors. */
			echo '<li>' . esc_html( sprintf( _n( '%s visitor from AI assistants', '%s visitors from AI assistants', $visits, 'ai-crawler-log' ), number_format_i18n( $visits ) ) ) . '</li>';
			echo '</ul>';
		}
		echo '<p><a href="' . esc_url( admin_url( 'tools.php?page=ai-crawler-log&days=7' ) ) . '">' . esc_html__( 'See the full log', 'ai-crawler-log' ) . '</a></p>';
	} );
} );
