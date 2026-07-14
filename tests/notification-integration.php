<?php
/**
 * Lightweight integration checks. Run with WP_TEST_ROOT pointing to a WordPress test install.
 */

$root = isset( $argv[1] ) ? rtrim( $argv[1], '/\\' ) : getenv( 'WP_TEST_ROOT' );
if ( ! $root || ! file_exists( $root . '/wp-load.php' ) ) {
	fwrite( STDERR, "Set WP_TEST_ROOT to a WordPress installation.\n" );
	exit( 2 );
}

require $root . '/wp-load.php';

use LusiPermute\Database;
use LusiPermute\Notification_Settings;
use LusiPermute\Notifications;
use LusiPermute\WhatsApp;

$assertions = 0;
$created = array();
$original = get_option( 'lusi_perm_settings', array() );
$original_plugins = get_option( 'active_plugins', array() );

function lp_test_assert( $condition, $message ) {
	global $assertions;
	$assertions++;
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

function lp_test_request( $suffix ) {
	global $created;
	$request = Database::create_request(
		array(
			'status'               => 'new',
			'customer_name'        => 'Mario',
			'customer_surname'     => 'Rossi ' . $suffix,
			'customer_email'       => 'cliente+' . strtolower( $suffix ) . '@example.com',
			'customer_phone'       => '+39 333 123 4567',
			'preferred_contact'    => 'email',
			'vehicle_brand'        => 'Fiat',
			'vehicle_model'        => '500',
			'registration_year'    => 2020,
			'mileage'              => 42000,
			'fuel_type'            => 'Benzina',
			'transmission'         => 'Manuale',
			'license_plate'        => 'AB123CD',
			'request_type'         => 'trade',
			'privacy_accepted'     => 1,
			'marketing_accepted'   => 0,
			'locale'               => 'it_IT',
		),
		array()
	);
	$created[] = $request['id'];
	return $request;
}

try {
	lp_test_assert( '1.1.0' === get_option( 'lusi_perm_db_version' ), 'Database migration did not run.' );
	global $wpdb;
	$tables = Database::tables();
	lp_test_assert( $tables['notifications'] === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tables['notifications'] ) ), 'Notifications table missing.' );

	$settings = wp_parse_args(
		array(
			'email_enabled'          => 1,
			'email_recipient'        => 'dealer@example.com',
			'email_additional'       => 'sales@example.com; invalid-address, office@example.org',
			'email_admin_fallback'   => 0,
			'email_customer_copy'    => 1,
			'email_attach_pdf'       => 0,
			'email_attach_photos'    => 0,
			'whatsapp_enabled'       => 1,
			'whatsapp_mode'          => 'link',
			'whatsapp_number'        => '+39 333-123 4567',
			'notification_retries'   => 1,
		),
		lusi_perm_default_settings()
	);
	update_option( 'lusi_perm_settings', $settings );
	$recipients = Notification_Settings::admin_recipients();
	lp_test_assert( 3 === count( $recipients ), 'Multiple recipient validation failed.' );
	lp_test_assert( '393331234567' === Notification_Settings::valid_phone( '+39 333-123 4567' ), 'Phone normalization failed.' );
	lp_test_assert( '' === Notification_Settings::valid_phone( '12-3' ), 'Invalid phone accepted.' );
	lp_test_assert( '' === Notification_Settings::smtp_plugin(), 'Unexpected SMTP plugin detected.' );
	update_option( 'active_plugins', array_merge( $original_plugins, array( 'wp-mail-smtp/wp_mail_smtp.php' ) ) );
	lp_test_assert( 'WP Mail SMTP' === Notification_Settings::smtp_plugin(), 'SMTP plugin detection failed.' );
	update_option( 'active_plugins', $original_plugins );

	$success_filter = function() { return true; };
	add_filter( 'pre_wp_mail', $success_filter );
	$request = lp_test_request( 'SUCCESS' );
	( new Notifications() )->request_created( $request );
	remove_filter( 'pre_wp_mail', $success_filter );
	$notifications = Database::get_notifications( $request['id'] );
	$statuses = wp_list_pluck( $notifications, 'status', 'notification_type' );
	lp_test_assert( 'processed' === $statuses['admin_email'], 'Admin email was not processed.' );
	lp_test_assert( 'processed' === $statuses['customer_email'], 'Customer email was not processed.' );
	lp_test_assert( 'link_available' === $statuses['dealer_whatsapp'], 'Dealer WhatsApp link was not recorded.' );
	lp_test_assert( 'link_available' === $statuses['customer_whatsapp'], 'Customer WhatsApp link was not recorded.' );
	$link = WhatsApp::link( $request, 'customer' );
	lp_test_assert( false !== strpos( $link, 'https://wa.me/393331234567?text=' ), 'WhatsApp link malformed.' );
	lp_test_assert( false !== strpos( rawurldecode( $link ), $request['request_code'] ), 'WhatsApp placeholders not replaced.' );

	$admin_record = null;
	foreach ( $notifications as $notification ) {
		if ( 'admin_email' === $notification['notification_type'] ) {
			$admin_record = $notification;
		}
	}
	$duplicate = ( new Notifications() )->process( $admin_record['id'] );
	lp_test_assert( ! empty( $duplicate['duplicate_prevented'] ), 'Duplicate notification was not prevented.' );
	$invalid_customer = $request;
	$invalid_customer['customer_email'] = 'invalid-address';
	$invalid_customer_result = ( new LusiPermute\Email() )->send_customer( $invalid_customer );
	lp_test_assert( 'recipient_invalid' === $invalid_customer_result['error_code'], 'Invalid customer email was not rejected.' );

	$failure_filter = function() {
		do_action( 'wp_mail_failed', new WP_Error( 'smtp_test_failure', 'SMTP test failure' ) );
		return false;
	};
	add_filter( 'pre_wp_mail', $failure_filter );
	$failed_request = lp_test_request( 'FAILURE' );
	( new Notifications() )->request_created( $failed_request );
	remove_filter( 'pre_wp_mail', $failure_filter );
	$failed_records = Database::get_notifications( $failed_request['id'] );
	foreach ( $failed_records as $record ) {
		if ( 'admin_email' === $record['notification_type'] ) {
			lp_test_assert( 'retry_scheduled' === $record['status'], 'Failed email retry was not scheduled.' );
			lp_test_assert( 'smtp_test_failure' === $record['error_code'], 'wp_mail_failed error was not captured.' );
			lp_test_assert( 1 === (int) $record['attempts'], 'Attempt count is incorrect.' );
			lp_test_assert( (bool) wp_next_scheduled( 'lusi_perm_retry_notification', array( (int) $record['id'] ) ), 'WP-Cron event missing.' );
			wp_clear_scheduled_hook( 'lusi_perm_retry_notification', array( (int) $record['id'] ) );
		}
	}
	lp_test_assert( (bool) Database::get_request( $failed_request['id'] ), 'Request was lost after email failure.' );

	$settings['email_recipient'] = '';
	$settings['email_additional'] = 'invalid';
	$settings['email_admin_fallback'] = 0;
	$settings['email_customer_copy'] = 0;
	update_option( 'lusi_perm_settings', $settings );
	$missing_request = lp_test_request( 'MISSING' );
	( new Notifications() )->request_created( $missing_request );
	foreach ( Database::get_notifications( $missing_request['id'] ) as $record ) {
		if ( 'admin_email' === $record['notification_type'] ) {
			lp_test_assert( 'recipient_missing' === $record['error_code'], 'Missing recipient was not diagnosed.' );
		}
	}

	$settings['email_recipient'] = 'dealer@example.com';
	$settings['email_additional'] = '';
	$settings['email_customer_copy'] = 0;
	$settings['whatsapp_mode'] = 'api';
	$settings['whatsapp_api_token'] = '';
	$settings['whatsapp_api_endpoint'] = '';
	$settings['whatsapp_api_template'] = '';
	update_option( 'lusi_perm_settings', $settings );
	$api_request = lp_test_request( 'API' );
	add_filter( 'pre_wp_mail', $success_filter );
	( new Notifications() )->request_created( $api_request );
	remove_filter( 'pre_wp_mail', $success_filter );
	foreach ( Database::get_notifications( $api_request['id'] ) as $record ) {
		if ( 'dealer_whatsapp' === $record['notification_type'] ) {
			lp_test_assert( 'api_not_configured' === $record['error_code'], 'Incomplete API configuration not detected.' );
		}
	}
	lp_test_assert( (bool) Database::get_request( $api_request['id'] ), 'Request was lost after WhatsApp failure.' );

	$settings['whatsapp_api_token'] = 'test-token-not-logged';
	$settings['whatsapp_api_endpoint'] = 'https://provider.example.invalid/messages';
	$settings['whatsapp_api_recipient'] = '+39 333 123 4567';
	$settings['whatsapp_api_template'] = 'new_request';
	update_option( 'lusi_perm_settings', $settings );
	$timeout_filter = function() { return new WP_Error( 'http_request_failed', 'Connection timed out' ); };
	add_filter( 'pre_http_request', $timeout_filter );
	$timeout_result = WhatsApp::dealer_api_message( $api_request );
	remove_filter( 'pre_http_request', $timeout_filter );
	lp_test_assert( 'http_request_failed' === $timeout_result['error_code'], 'WhatsApp timeout was not handled.' );
	$unauthorized_filter = function() { return array( 'headers' => array(), 'body' => wp_json_encode( array( 'error' => array( 'message' => 'Invalid token' ) ) ), 'response' => array( 'code' => 401, 'message' => 'Unauthorized' ), 'cookies' => array(), 'filename' => null ); };
	add_filter( 'pre_http_request', $unauthorized_filter );
	$unauthorized_result = WhatsApp::dealer_api_message( $api_request );
	remove_filter( 'pre_http_request', $unauthorized_filter );
	lp_test_assert( 'http_401' === $unauthorized_result['error_code'], 'WhatsApp HTTP error was not handled.' );
	$valid_api_filter = function() { return array( 'headers' => array(), 'body' => wp_json_encode( array( 'message_id' => 'provider-message-1' ) ), 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null ); };
	add_filter( 'pre_http_request', $valid_api_filter );
	$valid_api_result = WhatsApp::dealer_api_message( $api_request );
	remove_filter( 'pre_http_request', $valid_api_filter );
	lp_test_assert( ! empty( $valid_api_result['success'] ) && 'provider-message-1' === $valid_api_result['provider_message_id'], 'Valid WhatsApp API response was not handled.' );

	update_option( 'lusi_perm_settings', $settings );
	add_filter( 'pre_wp_mail', $success_filter );
	$resend = ( new Notifications() )->resend( $request['id'], 'admin_email' );
	remove_filter( 'pre_wp_mail', $success_filter );
	lp_test_assert( ! empty( $resend['admin_email']['success'] ), 'Manual resend failed.' );

	echo wp_json_encode( array( 'ok' => true, 'assertions' => $assertions, 'created_requests' => count( $created ) ), JSON_PRETTY_PRINT ) . PHP_EOL;
} catch ( Throwable $error ) {
	fwrite( STDERR, $error->getMessage() . "\n" );
	exit( 1 );
} finally {
	update_option( 'lusi_perm_settings', $original );
	update_option( 'active_plugins', $original_plugins );
	foreach ( $created as $request_id ) {
		LusiPermute\Plugin::instance()->delete_request_data( $request_id );
	}
}
