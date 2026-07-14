<?php
namespace LusiPermute;

defined( 'ABSPATH' ) || exit;

class WhatsApp {
	public static function link( $request, $audience = 'customer' ) {
		if ( 'off' === Notification_Settings::whatsapp_mode() ) {
			return '';
		}
		if ( 'admin' === $audience ) {
			$number = Notification_Settings::valid_phone( $request['customer_phone'] ?? '' );
			$template = lusi_perm_setting( 'whatsapp_admin_text' );
		} else {
			$number = Notification_Settings::dealer_whatsapp_number();
			$template = lusi_perm_setting( 'whatsapp_customer_text' );
		}
		if ( ! $number ) {
			return '';
		}
		$message = lusi_perm_replace_placeholders( $template, $request );
		return 'https://wa.me/' . $number . '?text=' . rawurlencode( $message );
	}

	public static function dealer_api_message( $request ) {
		if ( 'api' !== Notification_Settings::whatsapp_mode() ) {
			return self::failure( 'api_not_enabled', __( 'WhatsApp Business API non è attiva.', 'lusi-permute' ) );
		}
		$endpoint = esc_url_raw( lusi_perm_setting( 'whatsapp_api_endpoint' ) );
		$provider = sanitize_key( lusi_perm_setting( 'whatsapp_api_provider' ) );
		$phone_id = sanitize_text_field( lusi_perm_setting( 'whatsapp_phone_id' ) );
		if ( ! $endpoint && 'meta' === $provider && $phone_id ) {
			$endpoint = 'https://graph.facebook.com/v23.0/' . rawurlencode( $phone_id ) . '/messages';
		}
		$token = trim( (string) lusi_perm_setting( 'whatsapp_api_token' ) );
		$recipient = Notification_Settings::valid_phone( lusi_perm_setting( 'whatsapp_api_recipient', lusi_perm_setting( 'whatsapp_number' ) ) );
		$template = sanitize_text_field( lusi_perm_setting( 'whatsapp_api_template' ) );
		$language = sanitize_text_field( lusi_perm_setting( 'whatsapp_api_language', 'it' ) );
		if ( ! $endpoint || ! $token || ! $recipient || ! $template ) {
			return self::failure( 'api_not_configured', __( 'Endpoint, token, destinatario o template WhatsApp mancanti.', 'lusi-permute' ), $recipient );
		}

		if ( 'meta' === $provider ) {
			$body = array(
				'messaging_product' => 'whatsapp',
				'to'                => $recipient,
				'type'              => 'template',
				'template'          => array(
					'name'     => $template,
					'language' => array( 'code' => $language ),
					'components' => array(
						array(
							'type'       => 'body',
							'parameters' => array_map(
								function( $value ) { return array( 'type' => 'text', 'text' => (string) $value ); },
								array( $request['request_code'], trim( $request['customer_name'] . ' ' . $request['customer_surname'] ), $request['customer_phone'], trim( $request['vehicle_brand'] . ' ' . $request['vehicle_model'] ), admin_url( 'admin.php?page=lusi-permute-request&id=' . absint( $request['id'] ) ) )
							)
						),
					),
				),
			);
		} else {
			$body = array(
				'from'      => sanitize_text_field( lusi_perm_setting( 'whatsapp_phone_id' ) ),
				'to'        => $recipient,
				'template'  => $template,
				'language'  => $language,
				'message'   => lusi_perm_replace_placeholders( lusi_perm_setting( 'whatsapp_dealer_text' ), $request ),
				'variables' => array(
					'request_code'  => $request['request_code'],
					'customer_name' => trim( $request['customer_name'] . ' ' . $request['customer_surname'] ),
					'customer_phone'=> $request['customer_phone'],
					'vehicle'       => trim( $request['vehicle_brand'] . ' ' . $request['vehicle_model'] ),
					'request_url'   => admin_url( 'admin.php?page=lusi-permute-request&id=' . absint( $request['id'] ) ),
				),
			);
		}

		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => min( 30, max( 5, absint( lusi_perm_setting( 'whatsapp_api_timeout', 15 ) ) ) ),
				'headers' => array( 'Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( $body ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return self::failure( $response->get_error_code(), $response->get_error_message(), $recipient );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code < 200 || $code >= 300 ) {
			$message = is_array( $data ) ? ( $data['error']['message'] ?? $data['message'] ?? '' ) : '';
			if ( 429 === $code ) {
				$message = $message ?: __( 'Limite richieste del provider raggiunto.', 'lusi-permute' );
			}
			return self::failure( 'http_' . $code, $message ?: sprintf( __( 'Il provider WhatsApp ha risposto con HTTP %d.', 'lusi-permute' ), $code ), $recipient, $code );
		}
		$message_id = '';
		if ( is_array( $data ) ) {
			$message_id = sanitize_text_field( $data['messages'][0]['id'] ?? $data['message_id'] ?? $data['id'] ?? '' );
		}
		return array( 'success' => true, 'status' => 'processed', 'recipient' => $recipient, 'http_code' => $code, 'provider_message_id' => $message_id, 'error_code' => '', 'error_message' => '' );
	}

	public static function test_link() {
		$number = Notification_Settings::dealer_whatsapp_number();
		return $number ? 'https://wa.me/' . $number . '?text=' . rawurlencode( __( 'Test collegamento WhatsApp Lusi Permute', 'lusi-permute' ) ) : '';
	}

	private static function failure( $code, $message, $recipient = '', $http_code = 0 ) {
		return array( 'success' => false, 'status' => 'error', 'recipient' => $recipient, 'http_code' => $http_code, 'provider_message_id' => '', 'error_code' => sanitize_key( $code ), 'error_message' => sanitize_text_field( $message ) );
	}
}
