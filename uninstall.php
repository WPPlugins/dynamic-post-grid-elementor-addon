<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Removes cached grid output and the plugin's housekeeping options.
 * Your Grid Shortcodes and saved presets are kept, so reinstalling gives them back.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// phpcs:ignore WordPress.DB.DirectDatabaseQuery
$wpdb->query( $wpdb->prepare(
	"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
	$wpdb->esc_like( '_transient_depg_grid_' ) . '%',
	$wpdb->esc_like( '_transient_timeout_depg_grid_' ) . '%'
) );

delete_option( 'depg_cache_keys' );
delete_option( 'depg_review_dismissed' );
