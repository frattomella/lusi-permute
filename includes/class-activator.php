<?php
namespace LusiPermute;

defined( 'ABSPATH' ) || exit;

class Activator {
	public static function activate() {
		Database::install();
		if ( ! get_option( 'lusi_perm_settings' ) ) {
			add_option( 'lusi_perm_settings', lusi_perm_default_settings() );
		}
		self::add_roles();
		if ( ! wp_next_scheduled( 'lusi_perm_daily_cleanup' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'lusi_perm_daily_cleanup' );
		}
		flush_rewrite_rules();
	}

	public static function capabilities() {
		return array(
			'manage_lusi_permutes',
			'view_lusi_permutes',
			'edit_lusi_permutes',
			'delete_lusi_permutes',
			'export_lusi_permutes',
			'manage_lusi_permutes_settings',
			'view_lusi_permutes_evaluation',
			'view_lusi_permutes_notes',
		);
	}

	private static function add_roles() {
		$all = array_fill_keys( self::capabilities(), true );
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( self::capabilities() as $cap ) {
				$admin->add_cap( $cap );
			}
		}
		add_role( 'lusi_perm_manager', __( 'Responsabile concessionario', 'lusi-permute' ), array_merge( array( 'read' => true ), $all ) );
		add_role( 'lusi_perm_sales', __( 'Venditore', 'lusi-permute' ), array( 'read' => true, 'view_lusi_permutes' => true, 'edit_lusi_permutes' => true, 'view_lusi_permutes_evaluation' => true, 'view_lusi_permutes_notes' => true ) );
		add_role( 'lusi_perm_operator', __( 'Operatore permute', 'lusi-permute' ), array( 'read' => true, 'view_lusi_permutes' => true, 'edit_lusi_permutes' => true, 'view_lusi_permutes_notes' => true ) );
		add_role( 'lusi_perm_viewer', __( 'Lettore permute', 'lusi-permute' ), array( 'read' => true, 'view_lusi_permutes' => true ) );
	}
}

