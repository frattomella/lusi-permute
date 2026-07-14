<?php
namespace LusiPermute;

defined( 'ABSPATH' ) || exit;

class Database {
	const SCHEMA_VERSION = '1.1.0';

	public static function tables() {
		global $wpdb;
		return array(
			'requests'    => $wpdb->prefix . 'lusi_perm_requests',
			'meta'        => $wpdb->prefix . 'lusi_perm_request_meta',
			'attachments' => $wpdb->prefix . 'lusi_perm_attachments',
			'notes'       => $wpdb->prefix . 'lusi_perm_notes',
			'activities'  => $wpdb->prefix . 'lusi_perm_activities',
			'notifications' => $wpdb->prefix . 'lusi_perm_notifications',
		);
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$t = self::tables();
		$sql = array();
		$sql[] = "CREATE TABLE {$t['requests']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			request_code varchar(32) NOT NULL,
			status varchar(40) NOT NULL DEFAULT 'new',
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			customer_name varchar(100) NOT NULL,
			customer_surname varchar(100) NOT NULL,
			customer_email varchar(190) NOT NULL,
			customer_phone varchar(50) NOT NULL,
			preferred_contact varchar(30) NOT NULL DEFAULT 'phone',
			vehicle_brand varchar(100) NOT NULL,
			vehicle_model varchar(100) NOT NULL,
			registration_year smallint(4) unsigned NOT NULL,
			registration_month tinyint(2) unsigned DEFAULT NULL,
			mileage int(10) unsigned NOT NULL DEFAULT 0,
			fuel_type varchar(60) NOT NULL,
			transmission varchar(60) NOT NULL,
			license_plate varchar(30) DEFAULT NULL,
			vehicle_condition varchar(80) DEFAULT NULL,
			request_type varchar(30) NOT NULL,
			desired_value decimal(12,2) DEFAULT NULL,
			interested_vehicle_id varchar(100) DEFAULT NULL,
			source_page bigint(20) unsigned DEFAULT NULL,
			source_url text DEFAULT NULL,
			site_location varchar(100) DEFAULT NULL,
			assigned_user_id bigint(20) unsigned DEFAULT NULL,
			privacy_accepted tinyint(1) NOT NULL DEFAULT 0,
			marketing_accepted tinyint(1) NOT NULL DEFAULT 0,
			keep_data tinyint(1) NOT NULL DEFAULT 0,
			is_demo tinyint(1) NOT NULL DEFAULT 0,
			ip_hash char(64) DEFAULT NULL,
			user_agent varchar(255) DEFAULT NULL,
			locale varchar(20) DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY request_code (request_code),
			KEY status (status),
			KEY created_at (created_at),
			KEY customer_email (customer_email),
			KEY vehicle_brand (vehicle_brand),
			KEY assigned_user_id (assigned_user_id)
		) $charset;";
		$sql[] = "CREATE TABLE {$t['meta']} (
			meta_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			request_id bigint(20) unsigned NOT NULL,
			meta_key varchar(191) NOT NULL,
			meta_value longtext DEFAULT NULL,
			PRIMARY KEY  (meta_id),
			KEY request_id (request_id),
			KEY meta_key (meta_key)
		) $charset;";
		$sql[] = "CREATE TABLE {$t['attachments']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			request_id bigint(20) unsigned NOT NULL,
			attachment_id bigint(20) unsigned DEFAULT NULL,
			file_type varchar(40) NOT NULL DEFAULT 'photo',
			slot varchar(80) DEFAULT NULL,
			file_name varchar(255) NOT NULL,
			file_path text NOT NULL,
			file_url text NOT NULL,
			mime_type varchar(100) NOT NULL,
			file_size bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY request_id (request_id)
		) $charset;";
		$sql[] = "CREATE TABLE {$t['notes']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			request_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL,
			note longtext NOT NULL,
			priority varchar(20) NOT NULL DEFAULT 'normal',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY request_id (request_id)
		) $charset;";
		$sql[] = "CREATE TABLE {$t['activities']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			request_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned DEFAULT NULL,
			action varchar(80) NOT NULL,
			description text NOT NULL,
			context longtext DEFAULT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY request_id (request_id),
			KEY action (action)
		) $charset;";
		$sql[] = "CREATE TABLE {$t['notifications']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			request_id bigint(20) unsigned NOT NULL,
			notification_key char(64) NOT NULL,
			notification_type varchar(60) NOT NULL,
			channel varchar(20) NOT NULL,
			recipient varchar(255) NOT NULL DEFAULT '',
			subject text DEFAULT NULL,
			status varchar(30) NOT NULL DEFAULT 'pending',
			attempts smallint(5) unsigned NOT NULL DEFAULT 0,
			last_attempt_at datetime DEFAULT NULL,
			sent_at datetime DEFAULT NULL,
			next_retry_at datetime DEFAULT NULL,
			error_code varchar(100) DEFAULT NULL,
			error_message text DEFAULT NULL,
			provider_message_id varchar(191) DEFAULT NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY notification_key (notification_key),
			KEY request_id (request_id),
			KEY status (status),
			KEY next_retry_at (next_retry_at)
		) $charset;";

		foreach ( $sql as $statement ) {
			dbDelta( $statement );
		}
		update_option( 'lusi_perm_db_version', self::SCHEMA_VERSION );
	}

	public static function next_code() {
		global $wpdb;
		$t = self::tables();
		$year = wp_date( 'Y' );
		$prefix = 'LP-' . $year . '-';
		$last = $wpdb->get_var( $wpdb->prepare( "SELECT request_code FROM {$t['requests']} WHERE request_code LIKE %s ORDER BY id DESC LIMIT 1", $wpdb->esc_like( $prefix ) . '%' ) );
		$sequence = $last ? (int) substr( $last, -6 ) + 1 : 1;
		return $prefix . str_pad( (string) $sequence, 6, '0', STR_PAD_LEFT );
	}

	public static function create_request( $data, $meta = array() ) {
		global $wpdb;
		$t = self::tables();
		$data['request_code'] = self::next_code();
		$data['created_at'] = current_time( 'mysql' );
		$data['updated_at'] = current_time( 'mysql' );
		$result = $wpdb->insert( $t['requests'], $data );
		if ( false === $result ) {
			throw new \RuntimeException( __( 'Impossibile salvare la richiesta.', 'lusi-permute' ) );
		}
		$id = (int) $wpdb->insert_id;
		foreach ( $meta as $key => $value ) {
			self::update_meta( $id, $key, $value );
		}
		self::add_activity( $id, 'request_received', __( 'Richiesta ricevuta.', 'lusi-permute' ) );
		return self::get_request( $id );
	}

	public static function get_request( $id ) {
		global $wpdb;
		$t = self::tables();
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t['requests']} WHERE id = %d", $id ), ARRAY_A );
		if ( ! $row ) {
			return null;
		}
		$row['meta'] = self::get_meta( $id );
		return $row;
	}

	public static function get_request_by_code( $code ) {
		global $wpdb;
		$t = self::tables();
		$id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t['requests']} WHERE request_code = %s", $code ) );
		return $id ? self::get_request( (int) $id ) : null;
	}

	public static function get_meta( $request_id ) {
		global $wpdb;
		$t = self::tables();
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT meta_key, meta_value FROM {$t['meta']} WHERE request_id = %d", $request_id ), ARRAY_A );
		$meta = array();
		foreach ( $rows as $row ) {
			$value = maybe_unserialize( $row['meta_value'] );
			$meta[ $row['meta_key'] ] = $value;
		}
		return $meta;
	}

	public static function update_meta( $request_id, $key, $value ) {
		global $wpdb;
		$t = self::tables();
		$key = sanitize_key( $key );
		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT meta_id FROM {$t['meta']} WHERE request_id = %d AND meta_key = %s LIMIT 1", $request_id, $key ) );
		$serialized = maybe_serialize( $value );
		if ( $exists ) {
			return $wpdb->update( $t['meta'], array( 'meta_value' => $serialized ), array( 'meta_id' => $exists ) );
		}
		return $wpdb->insert( $t['meta'], array( 'request_id' => $request_id, 'meta_key' => $key, 'meta_value' => $serialized ) );
	}

	public static function update_request( $id, $data, $activity = '' ) {
		global $wpdb;
		$t = self::tables();
		$data['updated_at'] = current_time( 'mysql' );
		$result = $wpdb->update( $t['requests'], $data, array( 'id' => $id ) );
		if ( $activity && false !== $result ) {
			self::add_activity( $id, 'request_updated', $activity );
		}
		return $result;
	}

	public static function add_activity( $request_id, $action, $description, $context = array(), $user_id = null ) {
		global $wpdb;
		$t = self::tables();
		return $wpdb->insert(
			$t['activities'],
			array(
				'request_id' => $request_id,
				'user_id' => null === $user_id ? get_current_user_id() : $user_id,
				'action' => sanitize_key( $action ),
				'description' => sanitize_text_field( $description ),
				'context' => wp_json_encode( $context ),
				'created_at' => current_time( 'mysql' ),
			)
		);
	}

	public static function get_attachments( $request_id ) {
		global $wpdb;
		$t = self::tables();
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t['attachments']} WHERE request_id = %d ORDER BY id ASC", $request_id ), ARRAY_A );
	}

	public static function get_notes( $request_id ) {
		global $wpdb;
		$t = self::tables();
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t['notes']} WHERE request_id = %d ORDER BY created_at DESC", $request_id ), ARRAY_A );
	}

	public static function get_activities( $request_id ) {
		global $wpdb;
		$t = self::tables();
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t['activities']} WHERE request_id = %d ORDER BY created_at DESC", $request_id ), ARRAY_A );
	}

	public static function ensure_notification( $request_id, $type, $channel, $recipient = '', $subject = '' ) {
		global $wpdb;
		$t = self::tables();
		$key = hash( 'sha256', absint( $request_id ) . '|' . sanitize_key( $type ) . '|' . strtolower( trim( (string) $recipient ) ) );
		$id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t['notifications']} WHERE notification_key = %s", $key ) );
		if ( $id ) {
			return self::get_notification( (int) $id );
		}
		$now = current_time( 'mysql' );
		$wpdb->insert(
			$t['notifications'],
			array(
				'request_id'       => absint( $request_id ),
				'notification_key' => $key,
				'notification_type'=> sanitize_key( $type ),
				'channel'          => sanitize_key( $channel ),
				'recipient'        => sanitize_text_field( $recipient ),
				'subject'          => sanitize_text_field( $subject ),
				'status'           => 'pending',
				'created_at'       => $now,
				'updated_at'       => $now,
			)
		);
		return self::get_notification( (int) $wpdb->insert_id );
	}

	public static function get_notification( $id ) {
		global $wpdb;
		$t = self::tables();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t['notifications']} WHERE id = %d", $id ), ARRAY_A );
	}

	public static function get_notifications( $request_id ) {
		global $wpdb;
		$t = self::tables();
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t['notifications']} WHERE request_id = %d ORDER BY id ASC", $request_id ), ARRAY_A );
	}

	public static function update_notification( $id, $data ) {
		global $wpdb;
		$t = self::tables();
		$data['updated_at'] = current_time( 'mysql' );
		return $wpdb->update( $t['notifications'], $data, array( 'id' => absint( $id ) ) );
	}

	public static function failed_notifications_count() {
		global $wpdb;
		$t = self::tables();
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t['notifications']} WHERE status IN ('error','retry_scheduled','to_verify')" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function next_notification_retry() {
		global $wpdb;
		$t = self::tables();
		return $wpdb->get_var( "SELECT MIN(next_retry_at) FROM {$t['notifications']} WHERE next_retry_at IS NOT NULL AND status = 'retry_scheduled'" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function count( $where = '1=1' ) {
		global $wpdb;
		$t = self::tables();
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t['requests']} WHERE {$where}" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}
}
