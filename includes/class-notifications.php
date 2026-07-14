<?php
namespace LusiPermute;

defined( 'ABSPATH' ) || exit;

class Notifications {
	const MAX_ATTEMPTS = 4;

	public function register() {
		add_action( 'lusi_perm_retry_notification', array( $this, 'retry' ), 10, 1 );
	}

	public function request_created( $request ) {
		if ( empty( $request['id'] ) ) {
			return array();
		}
		Database::add_activity( $request['id'], 'request_committed', __( 'Richiesta e allegati salvati; avvio notifiche.', 'lusi-permute' ), array(), 0 );
		$results = array();

		$admin_recipients = Notification_Settings::admin_recipients( $request );
		$admin_subject = lusi_perm_replace_placeholders( lusi_perm_setting( 'email_admin_subject' ), $request );
		$admin = Database::ensure_notification( $request['id'], 'admin_email', 'email', implode( ', ', $admin_recipients ), $admin_subject );
		if ( Notification_Settings::admin_email_enabled() ) {
			$results['admin_email'] = $this->process( $admin['id'] );
		} else {
			$this->mark_not_planned( $admin, __( 'Notifica email concessionario disattivata.', 'lusi-permute' ) );
		}

		$customer = Database::ensure_notification( $request['id'], 'customer_email', 'email', $request['customer_email'], lusi_perm_replace_placeholders( lusi_perm_setting( 'email_customer_subject' ), $request ) );
		if ( Notification_Settings::customer_email_enabled() ) {
			$results['customer_email'] = $this->process( $customer['id'] );
		} else {
			$this->mark_not_planned( $customer, __( 'Conferma email cliente disattivata.', 'lusi-permute' ) );
		}

		$dealer_number = Notification_Settings::dealer_whatsapp_number();
		$dealer_whatsapp = Database::ensure_notification( $request['id'], 'dealer_whatsapp', 'whatsapp', $dealer_number );
		$customer_whatsapp = Database::ensure_notification( $request['id'], 'customer_whatsapp', 'whatsapp', Notification_Settings::valid_phone( $request['customer_phone'] ) );
		$mode = Notification_Settings::whatsapp_mode();
		$allowed_types = array_filter( array_map( 'sanitize_key', preg_split( '/[,;\s]+/', (string) lusi_perm_setting( 'whatsapp_dealer_types' ), -1, PREG_SPLIT_NO_EMPTY ) ) );
		$type_allowed = ! $allowed_types || in_array( $request['request_type'], $allowed_types, true );
		if ( 'api' === $mode && lusi_perm_setting( 'whatsapp_dealer_enabled', 1 ) && lusi_perm_setting( 'whatsapp_dealer_auto', 1 ) && $type_allowed ) {
			$results['dealer_whatsapp'] = $this->process( $dealer_whatsapp['id'] );
			$this->mark_link( $customer_whatsapp, WhatsApp::link( $request, 'admin' ) );
		} elseif ( 'link' === $mode && lusi_perm_setting( 'whatsapp_dealer_enabled', 1 ) && $type_allowed ) {
			$this->mark_link( $dealer_whatsapp, WhatsApp::link( $request, 'customer' ) );
			$this->mark_link( $customer_whatsapp, WhatsApp::link( $request, 'admin' ) );
		} elseif ( 'off' !== $mode ) {
			$this->mark_not_planned( $dealer_whatsapp, __( 'Notifica WhatsApp concessionario non prevista per questa configurazione o tipologia.', 'lusi-permute' ) );
			$this->mark_link( $customer_whatsapp, WhatsApp::link( $request, 'admin' ) );
		} else {
			$this->mark_not_planned( $dealer_whatsapp, __( 'WhatsApp disattivato.', 'lusi-permute' ) );
			$this->mark_not_planned( $customer_whatsapp, __( 'WhatsApp disattivato.', 'lusi-permute' ) );
		}
		return $results;
	}

	public function process( $notification_id, $manual = false ) {
		$notification = Database::get_notification( $notification_id );
		if ( ! $notification ) {
			return array( 'success' => false, 'error_message' => __( 'Notifica non trovata.', 'lusi-permute' ) );
		}
		if ( 'processed' === $notification['status'] && ! $manual ) {
			return array( 'success' => true, 'status' => 'processed', 'duplicate_prevented' => true );
		}
		$request = Database::get_request( $notification['request_id'] );
		if ( ! $request ) {
			return $this->record_result( $notification, array( 'success' => false, 'error_code' => 'request_missing', 'error_message' => __( 'Richiesta non trovata.', 'lusi-permute' ) ) );
		}
		Database::add_activity( $request['id'], $notification['notification_type'] . '_attempt', $manual ? __( 'Reinvio manuale notifica avviato.', 'lusi-permute' ) : __( 'Tentativo notifica automatico avviato.', 'lusi-permute' ), array( 'notification_id' => $notification['id'], 'channel' => $notification['channel'] ), $manual ? get_current_user_id() : 0 );
		if ( 'admin_email' === $notification['notification_type'] ) {
			$result = ( new Email() )->send_admin( $request );
		} elseif ( 'customer_email' === $notification['notification_type'] ) {
			$result = ( new Email() )->send_customer( $request );
		} elseif ( 'dealer_whatsapp' === $notification['notification_type'] && 'api' === Notification_Settings::whatsapp_mode() ) {
			$result = WhatsApp::dealer_api_message( $request );
		} else {
			$result = array( 'success' => false, 'error_code' => 'not_sendable', 'error_message' => __( 'Questa notifica richiede un’apertura manuale.', 'lusi-permute' ) );
		}
		return $this->record_result( $notification, $result );
	}

	public function retry( $notification_id ) {
		$notification = Database::get_notification( absint( $notification_id ) );
		if ( ! $notification || 'retry_scheduled' !== $notification['status'] ) {
			return;
		}
		$this->process( $notification['id'] );
	}

	public function resend( $request_id, $type ) {
		$allowed = array( 'admin_email', 'customer_email', 'dealer_whatsapp' );
		$notifications = Database::get_notifications( $request_id );
		$results = array();
		foreach ( $notifications as $notification ) {
			if ( 'all' !== $type && $type !== $notification['notification_type'] ) {
				continue;
			}
			if ( ! in_array( $notification['notification_type'], $allowed, true ) ) {
				continue;
			}
			if ( 'dealer_whatsapp' === $notification['notification_type'] && 'api' !== Notification_Settings::whatsapp_mode() ) {
				continue;
			}
			Database::update_notification( $notification['id'], array( 'status' => 'pending', 'next_retry_at' => null, 'error_code' => null, 'error_message' => null ) );
			$results[ $notification['notification_type'] ] = $this->process( $notification['id'], true );
		}
		Database::add_activity( $request_id, 'notification_manual_resend', __( 'Reinvio manuale eseguito.', 'lusi-permute' ), array( 'type' => $type ), get_current_user_id() );
		return $results;
	}

	private function record_result( $notification, $result ) {
		$attempts = (int) $notification['attempts'] + 1;
		$success = ! empty( $result['success'] );
		$data = array(
			'attempts'           => $attempts,
			'last_attempt_at'    => current_time( 'mysql' ),
			'recipient'          => sanitize_text_field( $result['recipient'] ?? $notification['recipient'] ),
			'subject'            => sanitize_text_field( $result['subject'] ?? $notification['subject'] ),
			'provider_message_id'=> sanitize_text_field( $result['provider_message_id'] ?? '' ),
			'error_code'         => $success ? null : sanitize_key( $result['error_code'] ?? 'unknown_error' ),
			'error_message'      => $success ? null : sanitize_text_field( $result['error_message'] ?? __( 'Errore di invio non specificato.', 'lusi-permute' ) ),
			'next_retry_at'      => null,
		);
		if ( $success ) {
			$data['status'] = 'processed';
			$data['sent_at'] = current_time( 'mysql' );
		} else {
			$data['status'] = 'error';
			if ( lusi_perm_setting( 'notification_retries', 1 ) && $attempts < self::MAX_ATTEMPTS ) {
				$delays = array( 1 => 5 * MINUTE_IN_SECONDS, 2 => 30 * MINUTE_IN_SECONDS, 3 => 2 * HOUR_IN_SECONDS );
				$delay = $delays[ $attempts ];
				$data['status'] = 'retry_scheduled';
				$data['next_retry_at'] = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) + $delay );
				if ( ! wp_next_scheduled( 'lusi_perm_retry_notification', array( (int) $notification['id'] ) ) ) {
					wp_schedule_single_event( time() + $delay, 'lusi_perm_retry_notification', array( (int) $notification['id'] ) );
				}
			} elseif ( $attempts >= self::MAX_ATTEMPTS ) {
				$data['status'] = 'to_verify';
			}
		}
		Database::update_notification( $notification['id'], $data );
		$description = $success ? __( 'Notifica elaborata da WordPress/provider.', 'lusi-permute' ) : __( 'Notifica fallita; esito registrato.', 'lusi-permute' );
		Database::add_activity( $notification['request_id'], $notification['notification_type'] . ( $success ? '_processed' : '_failed' ), $description, array( 'notification_id' => $notification['id'], 'status' => $data['status'], 'error_code' => $data['error_code'] ), 0 );
		if ( 'whatsapp' === $notification['channel'] ) {
			update_option( 'lusi_perm_whatsapp_last_result', array( 'date' => current_time( 'mysql' ), 'success' => $success, 'status' => $data['status'], 'http_code' => absint( $result['http_code'] ?? 0 ), 'error' => $data['error_message'] ), false );
		}
		return array_merge( $result, array( 'status' => $data['status'], 'attempts' => $attempts ) );
	}

	private function mark_link( $notification, $url ) {
		if ( $url ) {
			Database::update_notification( $notification['id'], array( 'status' => 'link_available', 'error_code' => null, 'error_message' => null ) );
			Database::add_activity( $notification['request_id'], $notification['notification_type'] . '_link', __( 'Link WhatsApp generato; nessun messaggio automatico inviato.', 'lusi-permute' ), array(), 0 );
		} else {
			Database::update_notification( $notification['id'], array( 'status' => 'error', 'error_code' => 'invalid_phone', 'error_message' => __( 'Numero WhatsApp mancante o non valido.', 'lusi-permute' ) ) );
		}
	}

	private function mark_not_planned( $notification, $reason ) {
		Database::update_notification( $notification['id'], array( 'status' => 'not_planned', 'error_code' => null, 'error_message' => sanitize_text_field( $reason ) ) );
	}
}
