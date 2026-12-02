<?php
/**
 * Uninstall. Data is removed only if "Delete all data on uninstall" is on.
 *
 * @package Wemisc\LMS
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wemisc_settings = get_option( 'wemisc_settings', array() );
if ( empty( $wemisc_settings['delete_data'] ) ) {
	return;
}

global $wpdb;

// Posts (courses, lessons) and their meta.
$wemisc_ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('wemisc_course','wemisc_lesson')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
foreach ( $wemisc_ids as $wemisc_id ) {
	wp_delete_post( (int) $wemisc_id, true );
}

// Terms.
foreach ( array( 'wemisc_category', 'wemisc_level' ) as $wemisc_tax ) {
	$wemisc_terms = $wpdb->get_col( $wpdb->prepare( "SELECT term_id FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", $wemisc_tax ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( $wemisc_terms as $wemisc_term ) {
		$wpdb->delete( $wpdb->term_taxonomy, array( 'term_id' => (int) $wemisc_term, 'taxonomy' => $wemisc_tax ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( $wpdb->termmeta, array( 'term_id' => (int) $wemisc_term ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( $wpdb->terms, array( 'term_id' => (int) $wemisc_term ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}

// Tables.
foreach ( array( 'sections', 'enrolments', 'progress', 'notes' ) as $wemisc_table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wemisc_{$wemisc_table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.SchemaChange,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

// Options, transients and capabilities.
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'wemisc\_%' OR option_name LIKE '\_transient\_wemisc\_%' OR option_name LIKE '\_transient\_timeout\_wemisc\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
foreach ( wp_roles()->role_objects as $wemisc_role ) {
	foreach ( array( 'wemisc_manage_courses', 'wemisc_manage_students', 'wemisc_view_reports', 'wemisc_manage_settings' ) as $wemisc_cap ) {
		$wemisc_role->remove_cap( $wemisc_cap );
	}
}
