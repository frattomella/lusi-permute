<?php
/**
 * Lusi Permute uninstall handler. Data is retained unless explicitly configured otherwise.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$settings = get_option( 'lusi_perm_settings', array() );
$mode = isset( $settings['uninstall_mode'] ) ? $settings['uninstall_mode'] : 'keep';

if ( 'keep' === $mode ) {
	return;
}

delete_option( 'lusi_perm_settings' );
delete_option( 'lusi_perm_statuses' );
delete_option( 'lusi_perm_db_version' );
delete_option( 'lusi_perm_update_last_check' );
delete_option( 'lusi_perm_update_error' );
delete_transient( 'lusi_perm_github_release' );

if ( 'delete_all' === $mode ) {
	global $wpdb;
	$attachments_table = $wpdb->prefix . 'lusi_perm_attachments';
	$attachment_ids = $wpdb->get_col( "SELECT attachment_id FROM {$attachments_table} WHERE attachment_id > 0" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	foreach ( $attachment_ids as $attachment_id ) {
		wp_delete_attachment( (int) $attachment_id, true );
	}
	foreach ( array( 'lusi_perm_request_meta', 'lusi_perm_attachments', 'lusi_perm_notes', 'lusi_perm_activities', 'lusi_perm_notifications', 'lusi_perm_requests' ) as $suffix ) {
		$table = $wpdb->prefix . $suffix;
		$wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}
	foreach ( array( 'lusi_perm_manager', 'lusi_perm_sales', 'lusi_perm_operator', 'lusi_perm_viewer' ) as $role ) {
		remove_role( $role );
	}
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		foreach ( array( 'manage_lusi_permutes', 'view_lusi_permutes', 'edit_lusi_permutes', 'delete_lusi_permutes', 'export_lusi_permutes', 'manage_lusi_permutes_settings', 'view_lusi_permutes_evaluation', 'view_lusi_permutes_notes' ) as $cap ) {
			$admin->remove_cap( $cap );
		}
	}
}
