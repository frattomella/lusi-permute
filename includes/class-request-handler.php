<?php
namespace LusiPermute;

defined( 'ABSPATH' ) || exit;

class Request_Handler {
	public function register() {
		add_action( 'wp_ajax_lusi_perm_submit', array( $this, 'submit' ) );
		add_action( 'wp_ajax_nopriv_lusi_perm_submit', array( $this, 'submit' ) );
	}

	public function submit() {
		$security = Security::verify_public_request();
		if ( is_wp_error( $security ) ) {
			wp_send_json_error( array( 'message' => $security->get_error_message() ), 403 );
		}
		try {
			$payload = isset( $_POST['payload'] ) ? json_decode( wp_unslash( $_POST['payload'] ), true ) : array();
			if ( ! is_array( $payload ) ) {
				throw new \InvalidArgumentException( __( 'I dati inviati non sono leggibili.', 'lusi-permute' ) );
			}
			$payload = Security::sanitize_deep( $payload );
			$this->validate( $payload );
			$fingerprint = hash( 'sha256', strtolower( $payload['email'] ) . '|' . preg_replace( '/\D/', '', $payload['phone'] ) . '|' . strtolower( $payload['brand'] . $payload['model'] ) );
			if ( get_transient( 'lusi_perm_duplicate_' . substr( $fingerprint, 0, 32 ) ) ) {
				throw new \InvalidArgumentException( __( 'Questa richiesta risulta già inviata. Controlla l’email di conferma o riprova più tardi.', 'lusi-permute' ) );
			}

			$request = Database::create_request( $this->main_data( $payload ), $this->meta_data( $payload ) );
			$uploads = Media_Handler::handle_files( $request );
			$request = Database::get_request( $request['id'] );
			if ( ! $request || empty( $request['request_code'] ) ) {
				throw new \RuntimeException( __( 'La richiesta non risulta salvata.', 'lusi-permute' ) );
			}
			set_transient( 'lusi_perm_duplicate_' . substr( $fingerprint, 0, 32 ), $request['id'], 10 * MINUTE_IN_SECONDS );
			try {
				( new Notifications() )->request_created( $request );
			} catch ( \Throwable $notification_error ) {
				Database::add_activity( $request['id'], 'notification_system_error', __( 'Errore interno durante la programmazione delle notifiche.', 'lusi-permute' ), array( 'error_code' => 'notification_exception' ), 0 );
				lusi_perm_log( 'error', 'Errore sistema notifiche', array( 'request_id' => $request['id'], 'error' => $notification_error->getMessage() ) );
			}
			wp_send_json_success(
				array(
					'message'       => lusi_perm_setting( 'success_text' ),
					'request_code'  => $request['request_code'],
					'date'          => wp_date( 'd/m/Y H:i' ),
					'vehicle'       => trim( $request['vehicle_brand'] . ' ' . $request['vehicle_model'] ),
					'contact'       => $request['preferred_contact'],
					'whatsapp_url'  => WhatsApp::link( $request, 'customer' ),
					'pdf_url'       => PDF_Generator::signed_url( $request ),
					'return_url'    => esc_url_raw( lusi_perm_setting( 'return_url', home_url( '/' ) ) ),
					'upload_errors' => $uploads['errors'],
				)
			);
		} catch ( \InvalidArgumentException $error ) {
			wp_send_json_error( array( 'message' => $error->getMessage() ), 422 );
		} catch ( \Throwable $error ) {
			lusi_perm_log( 'error', 'Invio richiesta non riuscito', array( 'error' => $error->getMessage() ) );
			wp_send_json_error( array( 'message' => __( 'Non è stato possibile completare l’invio. I dati inseriti non sono stati cancellati. Riprova tra poco.', 'lusi-permute' ) ), 500 );
		}
	}

	private function validate( $p ) {
		$required = array(
			'name' => __( 'Inserisci il nome.', 'lusi-permute' ),
			'surname' => __( 'Inserisci il cognome.', 'lusi-permute' ),
			'phone' => __( 'Inserisci un numero di telefono per permettere al concessionario di contattarti.', 'lusi-permute' ),
			'email' => __( 'Inserisci un indirizzo email valido.', 'lusi-permute' ),
			'brand' => __( 'Inserisci la marca del veicolo.', 'lusi-permute' ),
			'model' => __( 'Inserisci il modello del veicolo.', 'lusi-permute' ),
			'year' => __( 'Inserisci l’anno di immatricolazione.', 'lusi-permute' ),
			'mileage' => __( 'Inserisci i chilometri del veicolo.', 'lusi-permute' ),
			'fuel_type' => __( 'Scegli l’alimentazione.', 'lusi-permute' ),
			'transmission' => __( 'Scegli il tipo di cambio.', 'lusi-permute' ),
			'request_type' => __( 'Scegli il tipo di richiesta.', 'lusi-permute' ),
		);
		foreach ( $required as $key => $message ) {
			if ( ! isset( $p[ $key ] ) || '' === trim( (string) $p[ $key ] ) ) {
				throw new \InvalidArgumentException( $message );
			}
		}
		if ( ! is_email( $p['email'] ) ) {
			throw new \InvalidArgumentException( $required['email'] );
		}
		if ( strlen( preg_replace( '/\D/', '', $p['phone'] ) ) < 7 ) {
			throw new \InvalidArgumentException( $required['phone'] );
		}
		if ( ! in_array( sanitize_key( $p['request_type'] ), array( 'trade', 'sell' ), true ) ) {
			throw new \InvalidArgumentException( $required['request_type'] );
		}
		$year = (int) $p['year'];
		if ( $year < 1900 || $year > (int) wp_date( 'Y' ) + 1 ) {
			throw new \InvalidArgumentException( __( 'Controlla l’anno di immatricolazione.', 'lusi-permute' ) );
		}
		if ( empty( $p['privacy'] ) ) {
			throw new \InvalidArgumentException( __( 'Il consenso privacy è necessario per gestire la richiesta.', 'lusi-permute' ) );
		}
		if ( 'required' === lusi_perm_setting( 'plate_mode' ) && empty( $p['license_plate'] ) ) {
			throw new \InvalidArgumentException( __( 'Inserisci la targa del veicolo.', 'lusi-permute' ) );
		}
		$config = get_option( 'lusi_perm_form_fields', array() );
		foreach ( $config as $key => $field ) {
			if ( 'required' === ( $field['mode'] ?? '' ) && empty( $p[ $key ] ) ) {
				throw new \InvalidArgumentException( sprintf( __( 'Completa il campo “%s”.', 'lusi-permute' ), sanitize_text_field( $field['label'] ?: $key ) ) );
			}
		}
	}

	private function main_data( $p ) {
		return array(
			'status'                 => isset( lusi_perm_statuses()[ lusi_perm_setting( 'initial_status', 'new' ) ] ) ? lusi_perm_setting( 'initial_status', 'new' ) : 'new',
			'customer_name'          => sanitize_text_field( $p['name'] ),
			'customer_surname'       => sanitize_text_field( $p['surname'] ),
			'customer_email'         => sanitize_email( $p['email'] ),
			'customer_phone'         => Security::clean_phone( $p['phone'] ),
			'preferred_contact'      => sanitize_key( $p['preferred_contact'] ?? 'phone' ),
			'vehicle_brand'          => sanitize_text_field( $p['brand'] ),
			'vehicle_model'          => sanitize_text_field( $p['model'] ),
			'registration_year'      => absint( $p['year'] ),
			'registration_month'     => empty( $p['month'] ) ? null : absint( $p['month'] ),
			'mileage'                => absint( str_replace( array( '.', ',' ), '', $p['mileage'] ) ),
			'fuel_type'              => sanitize_text_field( $p['fuel_type'] ),
			'transmission'           => sanitize_text_field( $p['transmission'] ),
			'license_plate'          => strtoupper( sanitize_text_field( $p['license_plate'] ?? '' ) ),
			'vehicle_condition'      => sanitize_text_field( $p['body_condition'] ?? '' ),
			'request_type'           => sanitize_key( $p['request_type'] ),
			'desired_value'          => empty( $p['desired_value'] ) ? null : (float) str_replace( ',', '.', $p['desired_value'] ),
			'interested_vehicle_id'  => sanitize_text_field( $p['interested_vehicle_id'] ?? '' ),
			'source_page'            => absint( $p['source_page'] ?? 0 ),
			'source_url'             => esc_url_raw( $p['source_url'] ?? '' ),
			'site_location'          => sanitize_text_field( $p['site_location'] ?? '' ),
			'privacy_accepted'       => 1,
			'marketing_accepted'     => empty( $p['marketing'] ) ? 0 : 1,
			'ip_hash'                => Security::ip_hash(),
			'user_agent'             => substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ), 0, 255 ),
			'locale'                 => determine_locale(),
		);
	}

	private function meta_data( $p ) {
		$main = array( 'name', 'surname', 'email', 'phone', 'preferred_contact', 'brand', 'model', 'year', 'month', 'mileage', 'fuel_type', 'transmission', 'license_plate', 'body_condition', 'request_type', 'desired_value', 'interested_vehicle_id', 'source_page', 'source_url', 'site_location', 'privacy', 'marketing' );
		return array_diff_key( $p, array_flip( $main ) );
	}
}
