<?php
namespace LusiPermute;

defined( 'ABSPATH' ) || exit;

class Security {
	const NONCE_ACTION = 'lusi_perm_submit';

	public static function verify_public_request() {
		if ( ! check_ajax_referer( self::NONCE_ACTION, 'nonce', false ) ) {
			return new \WP_Error( 'invalid_nonce', __( 'La sessione è scaduta. Ricarica la pagina e riprova.', 'lusi-permute' ) );
		}
		if ( ! empty( $_POST['website'] ) ) {
			return new \WP_Error( 'spam', __( 'Invio non accettato.', 'lusi-permute' ) );
		}
		$started = isset( $_POST['form_started'] ) ? absint( $_POST['form_started'] ) : 0;
		if ( $started && time() - $started < 3 ) {
			return new \WP_Error( 'too_fast', __( 'Attendi qualche secondo prima di inviare.', 'lusi-permute' ) );
		}
		$key = 'lusi_perm_rate_' . substr( self::ip_hash(), 0, 24 );
		$count = (int) get_transient( $key );
		if ( $count >= 5 ) {
			return new \WP_Error( 'rate_limit', __( 'Hai effettuato troppi tentativi. Riprova tra qualche minuto.', 'lusi-permute' ) );
		}
		set_transient( $key, $count + 1, 15 * MINUTE_IN_SECONDS );
		return true;
	}

	public static function ip_hash() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) );
	}

	public static function clean_phone( $phone ) {
		return preg_replace( '/[^0-9+() .-]/', '', sanitize_text_field( $phone ) );
	}

	public static function sanitize_deep( $value ) {
		if ( is_array( $value ) ) {
			return array_map( array( __CLASS__, 'sanitize_deep' ), $value );
		}
		return sanitize_textarea_field( wp_unslash( $value ) );
	}
}

