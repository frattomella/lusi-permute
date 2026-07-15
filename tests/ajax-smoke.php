<?php
/** End-to-end AJAX smoke test against a local WordPress installation. */

if ( ! function_exists( 'curl_init' ) ) {
	fwrite( STDERR, "PHP cURL extension is required.\n" );
	exit( 2 );
}

$base = rtrim( $argv[1] ?? '', '/' );
$wordpress = rtrim( $argv[2] ?? '', '/\\' );
if ( ! $base || ! file_exists( $wordpress . '/wp-admin/images/wordpress-logo.png' ) ) {
	fwrite( STDERR, "Usage: php ajax-smoke.php <base-url> <wordpress-path>\n" );
	exit( 2 );
}

function lp_ajax_curl( $url, $post = null ) {
	$curl = curl_init( $url );
	curl_setopt_array( $curl, array( CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30 ) );
	if ( null !== $post ) {
		curl_setopt( $curl, CURLOPT_POST, true );
		curl_setopt( $curl, CURLOPT_POSTFIELDS, $post );
	}
	$response = curl_exec( $curl );
	$status = curl_getinfo( $curl, CURLINFO_RESPONSE_CODE );
	$error = curl_error( $curl );
	curl_close( $curl );
	if ( false === $response ) {
		throw new RuntimeException( $error );
	}
	return array( $status, $response );
}

try {
	list( $status, $home ) = lp_ajax_curl( $base . '/' );
	if ( 200 !== $status || ! preg_match( '/"nonce":"([^"]+)"/', $home, $match ) ) {
		throw new RuntimeException( 'Public nonce not found.' );
	}
	$stamp = gmdate( 'His' );
	$payload = array(
		'name' => 'Cliente', 'surname' => 'AJAX ' . $stamp, 'phone' => '+39 333 555 0202',
		'email' => 'ajax-' . $stamp . '@example.com', 'preferred_contact' => 'email',
		'brand' => 'Fiat', 'model' => 'Panda', 'year' => '2020', 'mileage' => '55000',
		'fuel_type' => 'Benzina', 'transmission' => 'Manuale', 'license_plate' => 'AJ123AX',
		'body_condition' => 'good', 'request_type' => 'trade', 'privacy' => true, 'marketing' => false,
		'source_url' => $base . '/',
	);
	$invalid_payload = $payload;
	$invalid_payload['request_type'] = 'valuation';
	list( $invalid_status, $invalid_response ) = lp_ajax_curl(
		$base . '/wp-admin/admin-ajax.php',
		array(
			'action' => 'lusi_perm_submit',
			'nonce' => $match[1],
			'payload' => json_encode( $invalid_payload ),
		)
	);
	$invalid_json_start = strpos( $invalid_response, '{' );
	$invalid_data = json_decode( false === $invalid_json_start ? $invalid_response : substr( $invalid_response, $invalid_json_start ), true );
	if ( 422 !== $invalid_status || ! empty( $invalid_data['success'] ) ) {
		throw new RuntimeException( 'Removed valuation request type was accepted.' );
	}
	$post = array(
		'action' => 'lusi_perm_submit',
		'nonce' => $match[1],
		'payload' => json_encode( $payload ),
		'photos[0]' => new CURLFile( $wordpress . '/wp-admin/images/wordpress-logo.png', 'image/png', 'vehicle-front.png' ),
		'photo_slots[0]' => 'front',
	);
	list( $status, $response ) = lp_ajax_curl( $base . '/wp-admin/admin-ajax.php', $post );
	$json_start = strpos( $response, '{' );
	$data = json_decode( false === $json_start ? $response : substr( $response, $json_start ), true );
	if ( 200 !== $status || empty( $data['success'] ) || empty( $data['data']['request_code'] ) ) {
		throw new RuntimeException( 'AJAX request failed: ' . strip_tags( $response ) );
	}
	echo json_encode( array( 'ok' => true, 'status' => $status, 'rejected_status' => $invalid_status, 'request_code' => $data['data']['request_code'], 'upload_errors' => $data['data']['upload_errors'] ), JSON_PRETTY_PRINT ) . PHP_EOL;
} catch ( Throwable $error ) {
	fwrite( STDERR, $error->getMessage() . PHP_EOL );
	exit( 1 );
}
