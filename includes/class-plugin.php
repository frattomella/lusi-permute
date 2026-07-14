<?php
namespace LusiPermute;

defined( 'ABSPATH' ) || exit;

class Plugin {
	private static $instance;
	private $ran = false;

	public static function instance() {
		if ( ! self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function run() {
		if ( $this->ran ) {
			return $this;
		}
		$this->ran = true;
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'plugins_loaded', array( $this, 'maybe_upgrade' ), 5 );
		add_action( 'lusi_perm_daily_cleanup', array( $this, 'retention_cleanup' ) );
		add_action( 'admin_post_lusi_perm_pdf', array( 'LusiPermute\\PDF_Generator', 'download' ) );
		add_action( 'admin_post_nopriv_lusi_perm_pdf', array( 'LusiPermute\\PDF_Generator', 'download' ) );
		( new Request_Handler() )->register();
		( new Notifications() )->register();
		( new Frontend() )->register();
		( new Admin() )->register();
		( new Updater() )->register();
		( new Privacy() )->register();
		return $this;
	}

	public function load_textdomain() {
		load_plugin_textdomain( 'lusi-permute', false, dirname( LUSI_PERMUTE_BASENAME ) . '/languages' );
	}

	public function maybe_upgrade() {
		if ( Database::SCHEMA_VERSION !== get_option( 'lusi_perm_db_version' ) ) {
			Database::install();
		}
		$saved = get_option( 'lusi_perm_settings', array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$merged = wp_parse_args( $saved, lusi_perm_default_settings() );
		if ( $merged !== $saved ) {
			update_option( 'lusi_perm_settings', $merged );
		}
	}

	public function retention_cleanup() {
		if ( ! lusi_perm_setting( 'delete_after_retention' ) ) {
			return;
		}
		$months = max( 1, absint( lusi_perm_setting( 'retention_months', 24 ) ) );
		$before = gmdate( 'Y-m-d H:i:s', strtotime( '-' . $months . ' months' ) );
		global $wpdb;
		$t = Database::tables();
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$t['requests']} WHERE keep_data = 0 AND created_at < %s LIMIT 100", $before ) );
		foreach ( $ids as $id ) {
			$this->delete_request_data( (int) $id );
		}
		if ( $ids ) {
			lusi_perm_log( 'info', 'Pulizia retention completata', array( 'deleted' => count( $ids ) ) );
		}
	}

	public function delete_request_data( $id ) {
		global $wpdb;
		$t = Database::tables();
		foreach ( Database::get_attachments( $id ) as $attachment ) {
			if ( ! empty( $attachment['attachment_id'] ) ) {
				wp_delete_attachment( (int) $attachment['attachment_id'], true );
			} elseif ( ! empty( $attachment['file_path'] ) && file_exists( $attachment['file_path'] ) ) {
				wp_delete_file( $attachment['file_path'] );
			}
		}
		$wpdb->delete( $t['attachments'], array( 'request_id' => $id ) );
		$wpdb->delete( $t['meta'], array( 'request_id' => $id ) );
		$wpdb->delete( $t['notes'], array( 'request_id' => $id ) );
		$wpdb->delete( $t['activities'], array( 'request_id' => $id ) );
		$wpdb->delete( $t['notifications'], array( 'request_id' => $id ) );
		$wpdb->delete( $t['requests'], array( 'id' => $id ) );
	}
}
