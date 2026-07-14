<?php
/** Install, seed and verify packaged plugin upgrades in an isolated WordPress prefix. */

$mode = $argv[1] ?? '';
$root = isset( $argv[2] ) ? rtrim( $argv[2], '/\\' ) : '';
$expected_version = $argv[3] ?? '';
$expected_db = $argv[4] ?? '';
$expect_seed = ! empty( $argv[5] );
if ( ! in_array( $mode, array( 'install', 'seed', 'verify' ), true ) || ! file_exists( $root . '/wp-load.php' ) ) {
	fwrite( STDERR, "Usage: php wp-package-smoke.php <install|seed|verify> <wp-root> [plugin-version] [db-version] [expect-seed]\n" );
	exit( 2 );
}

$_SERVER['HTTP_HOST'] = '127.0.0.1';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
if ( 'install' === $mode ) {
	define( 'WP_INSTALLING', true );
}
require $root . '/wp-load.php';

try {
	if ( 'install' === $mode ) {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		if ( ! is_blog_installed() ) {
			wp_install( 'Lusi Permute Package Test', 'package-admin', 'package@example.invalid', true, '', 'PackageTest!2026' );
		}
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$result = activate_plugin( 'lusi-permute/lusi-permute.php' );
		if ( is_wp_error( $result ) ) {
			throw new RuntimeException( $result->get_error_message() );
		}
	}

	if ( 'seed' === $mode ) {
		$settings = lusi_perm_get_settings();
		$settings['dealer_name'] = 'DEALER-MIGRATION-MARKER';
		update_option( 'lusi_perm_settings', $settings );
		$request = LusiPermute\Database::create_request(
			array(
				'status' => 'new', 'customer_name' => 'Migration', 'customer_surname' => 'Test',
				'customer_email' => 'migration-marker@example.com', 'customer_phone' => '+39 333 000 0000',
				'preferred_contact' => 'email', 'vehicle_brand' => 'Fiat', 'vehicle_model' => 'Panda',
				'registration_year' => 2019, 'mileage' => 60000, 'fuel_type' => 'Benzina',
				'transmission' => 'Manuale', 'request_type' => 'trade', 'privacy_accepted' => 1,
			),
			array( 'migration_marker' => 'keep' )
		);
		if ( empty( $request['id'] ) ) {
			throw new RuntimeException( 'Unable to seed migration request.' );
		}
	}

	if ( $expected_version && ( ! defined( 'LUSI_PERMUTE_VERSION' ) || LUSI_PERMUTE_VERSION !== $expected_version ) ) {
		throw new RuntimeException( 'Unexpected plugin version.' );
	}
	if ( $expected_db && get_option( 'lusi_perm_db_version' ) !== $expected_db ) {
		throw new RuntimeException( 'Unexpected database version.' );
	}
	global $wpdb;
	$notifications_table = $wpdb->prefix . 'lusi_perm_notifications';
	$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $notifications_table ) ) === $notifications_table;
	if ( '1.1.0' === $expected_db && ! $table_exists ) {
		throw new RuntimeException( 'Notification table missing after install/update.' );
	}
	if ( $expect_seed ) {
		$request = LusiPermute\Database::get_request_by_code( $wpdb->get_var( $wpdb->prepare( "SELECT request_code FROM {$wpdb->prefix}lusi_perm_requests WHERE customer_email = %s", 'migration-marker@example.com' ) ) );
		if ( ! $request || 'keep' !== ( $request['meta']['migration_marker'] ?? '' ) || 'DEALER-MIGRATION-MARKER' !== lusi_perm_setting( 'dealer_name' ) ) {
			throw new RuntimeException( 'Existing request, metadata or settings were not preserved.' );
		}
	}
	echo wp_json_encode( array( 'ok' => true, 'mode' => $mode, 'version' => defined( 'LUSI_PERMUTE_VERSION' ) ? LUSI_PERMUTE_VERSION : '', 'db_version' => get_option( 'lusi_perm_db_version' ), 'notification_table' => $table_exists, 'seed_preserved' => $expect_seed ) ) . PHP_EOL;
} catch ( Throwable $error ) {
	fwrite( STDERR, $error->getMessage() . PHP_EOL );
	exit( 1 );
}
