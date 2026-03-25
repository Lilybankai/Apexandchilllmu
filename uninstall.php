<?php
/**
 * Plugin uninstall handler.
 *
 * Runs when the plugin is deleted via wp-admin.
 * Removes all stored options. Does NOT run on deactivation.
 *
 * @package ac-simgrid-lmu
 */

// Bail if not called by WordPress uninstall machinery.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Remove plugin options.
delete_option( 'ac_simgrid_token' );
delete_option( 'ac_simgrid_default_championship' );
delete_option( 'ac_simgrid_fallback' );

// Remove TTL overrides.
$ttl_types = [ 'championship', 'rounds', 'race', 'entrylist', 'registrations', 'registration', 'team', 'user' ];
foreach ( $ttl_types as $type ) {
	delete_option( 'ac_simgrid_ttl_' . $type );
}

// Remove all ac_lmu_* transients.
global $wpdb;

$rows = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options}
		 WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_ac_lmu_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_ac_lmu_' ) . '%'
	)
);

foreach ( $rows as $option_name ) {
	$key = preg_replace( '/^_transient_(timeout_)?/', '', $option_name );
	delete_transient( $key );
}
