<?php
/**
 * Runs when the plugin is deleted.
 *
 * Change history and settings are kept unless an administrator turned on
 * "Remove all data when deleting the plugin" (option sitetwine_remove_data = '1').
 *
 * @package Sitetwine
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Cleans one site.
 */
function sitetwine_uninstall_site(): void {
	global $wpdb;

	foreach ( array( 'sitetwine_prune_history', 'sitetwine_weekly_email', 'sitetwine_oauth_cleanup' ) as $hook ) {
		wp_clear_scheduled_hook( $hook );
	}

	// Sign-in tokens are credentials: always remove them, even when history is kept.
	foreach ( array( 'oauth_clients', 'oauth_tokens', 'oauth_codes' ) as $table ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Our own tables.
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'sitetwine_' . $table ) );
	}
	delete_option( 'sitetwine_oauth_db_version' );

	// Cached data (transients such as the OAuth client cache and the health check) goes too.
	foreach ( array( '_transient_sitetwine_', '_transient_timeout_sitetwine_' ) as $prefix ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time cleanup.
		$cached = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( $prefix ) . '%' ) );
		foreach ( $cached as $option ) {
			delete_option( $option );
		}
	}

	if ( '1' !== (string) get_option( 'sitetwine_remove_data', '0' ) ) {
		return;
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time cleanup.
	$tables = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . 'sitetwine_' ) . '%' ) );
	foreach ( $tables as $table ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Our own tables, names read from SHOW TABLES.
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) );
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time cleanup.
	$options = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'sitetwine_' ) . '%' ) );
	foreach ( $options as $option ) {
		delete_option( $option );
	}
	delete_metadata( 'user', 0, 'sitetwine_dismissed_todos', '', true );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $sitetwine_site_id ) {
		switch_to_blog( (int) $sitetwine_site_id );
		sitetwine_uninstall_site();
		restore_current_blog();
	}
} else {
	sitetwine_uninstall_site();
}
