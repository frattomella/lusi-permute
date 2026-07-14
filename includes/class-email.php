<?php
namespace LusiPermute;

defined( 'ABSPATH' ) || exit;

class Email {
	private $filters_added = false;
	private $mail_error;

	public function send_admin( $request ) {
		$recipients = Notification_Settings::admin_recipients( $request );
		$subject = lusi_perm_replace_placeholders( lusi_perm_setting( 'email_admin_subject' ), $request );
		if ( ! $recipients ) {
			return $this->failure( 'recipient_missing', __( 'Nessun destinatario email valido configurato.', 'lusi-permute' ), '', $subject );
		}
		$url = admin_url( 'admin.php?page=lusi-permute-request&id=' . absint( $request['id'] ) );
		$whatsapp = WhatsApp::link( $request, 'admin' );
		$body = '<h2>' . esc_html__( 'Nuova richiesta di permuta', 'lusi-permute' ) . '</h2>';
		$body .= '<p>' . nl2br( esc_html( lusi_perm_replace_placeholders( lusi_perm_setting( 'email_admin_template' ), $request ) ) ) . '</p>';
		$body .= $this->summary( $request, true );
		$body .= '<p><a style="display:inline-block;padding:12px 18px;background:#1b5cff;color:#fff;text-decoration:none;border-radius:8px" href="' . esc_url( $url ) . '">' . esc_html__( 'Apri la richiesta', 'lusi-permute' ) . '</a></p>';
		if ( $whatsapp ) {
			$body .= '<p><a href="' . esc_url( $whatsapp ) . '">' . esc_html__( 'Apri WhatsApp verso il cliente', 'lusi-permute' ) . '</a></p>';
		}
		return $this->send_message( $recipients, $subject, $body, $this->headers( $request, true ), $this->attachments( $request ) );
	}

	public function send_customer( $request ) {
		$recipient = sanitize_email( $request['customer_email'] ?? '' );
		$subject = lusi_perm_replace_placeholders( lusi_perm_setting( 'email_customer_subject' ), $request );
		if ( ! is_email( $recipient ) ) {
			return $this->failure( 'recipient_invalid', __( 'Email cliente non valida.', 'lusi-permute' ), $recipient, $subject );
		}
		$body = '<h2>' . esc_html__( 'Abbiamo ricevuto la tua richiesta', 'lusi-permute' ) . '</h2>';
		$body .= '<p>' . nl2br( esc_html( lusi_perm_replace_placeholders( lusi_perm_setting( 'email_customer_template' ), $request ) ) ) . '</p>';
		$body .= $this->summary( $request, false );
		$body .= '<p>' . esc_html__( 'La valutazione sarà verificata dal concessionario, che ti contatterà ai recapiti indicati.', 'lusi-permute' ) . '</p>';
		$body .= '<p><strong>' . esc_html( lusi_perm_setting( 'dealer_name' ) ) . '</strong><br>' . esc_html( lusi_perm_setting( 'dealer_email' ) ) . '<br>' . esc_html( lusi_perm_setting( 'dealer_phone' ) ) . '</p>';
		$body .= '<p style="color:#64748b">' . esc_html( lusi_perm_setting( 'disclaimer' ) ) . '</p>';
		$attachment = $this->pdf_attachment( $request );
		return $this->send_message( array( $recipient ), $subject, $body, $this->headers( $request, false ), $attachment ? array( $attachment ) : array() );
	}

	public function send_test( $recipient ) {
		$recipient = sanitize_email( $recipient );
		$subject = __( 'Test notifiche Lusi Permute', 'lusi-permute' );
		if ( ! is_email( $recipient ) ) {
			$result = $this->failure( 'recipient_invalid', __( 'Indirizzo email di test non valido.', 'lusi-permute' ), $recipient, $subject );
			update_option( 'lusi_perm_email_test_result', array_merge( $result, array( 'date' => current_time( 'mysql' ) ) ), false );
			return $result;
		}
		$body = '<h2>' . esc_html__( 'Test notifiche Lusi Permute', 'lusi-permute' ) . '</h2><p>' . esc_html__( 'Se hai ricevuto questa email, WordPress ha elaborato correttamente la richiesta di invio.', 'lusi-permute' ) . '</p>';
		$result = $this->send_message( array( $recipient ), $subject, $body, $this->headers( array(), false ), array() );
		update_option( 'lusi_perm_email_test_result', array_merge( $result, array( 'date' => current_time( 'mysql' ) ) ), false );
		return $result;
	}

	private function send_message( $recipients, $subject, $body, $headers, $attachments ) {
		$this->mail_error = null;
		$this->add_filters();
		try {
			$accepted = wp_mail( $recipients, $subject, $this->wrap( $body ), $headers, $attachments );
		} catch ( \Throwable $error ) {
			$accepted = false;
			$this->mail_error = new \WP_Error( 'wp_mail_exception', $error->getMessage() );
		} finally {
			$this->remove_filters();
			foreach ( $attachments as $attachment ) {
				if ( $attachment && 0 === strpos( wp_normalize_path( $attachment ), wp_normalize_path( get_temp_dir() ) ) ) {
					wp_delete_file( $attachment );
				}
			}
		}
		$recipient_text = implode( ', ', (array) $recipients );
		if ( ! $accepted ) {
			$code = $this->mail_error ? $this->mail_error->get_error_code() : 'wp_mail_false';
			$message = $this->mail_error ? $this->mail_error->get_error_message() : __( 'wp_mail() ha restituito false.', 'lusi-permute' );
			$result = $this->failure( $code, $message, $recipient_text, $subject );
			update_option( 'lusi_perm_email_last_error', array( 'date' => current_time( 'mysql' ), 'code' => $code, 'message' => sanitize_text_field( $message ) ), false );
			return $result;
		}
		$result = array( 'success' => true, 'status' => 'processed', 'recipient' => $recipient_text, 'subject' => $subject, 'error_code' => '', 'error_message' => '' );
		update_option( 'lusi_perm_email_last_success', array( 'date' => current_time( 'mysql' ), 'recipient' => $recipient_text, 'subject' => $subject ), false );
		return $result;
	}

	public function on_mail_failed( $error ) {
		if ( is_wp_error( $error ) ) {
			$this->mail_error = $error;
			lusi_perm_log( 'error', 'wp_mail_failed', array( 'code' => $error->get_error_code(), 'message' => $error->get_error_message() ) );
		}
	}

	private function failure( $code, $message, $recipient, $subject ) {
		return array(
			'success'       => false,
			'status'        => 'error',
			'recipient'     => sanitize_text_field( $recipient ),
			'subject'       => sanitize_text_field( $subject ),
			'error_code'    => sanitize_key( $code ),
			'error_message' => sanitize_text_field( $message ),
		);
	}

	private function headers( $request, $admin_message ) {
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		if ( $admin_message ) {
			foreach ( Notification_Settings::cc() as $email ) {
				$headers[] = 'Cc: ' . $email;
			}
			foreach ( Notification_Settings::bcc() as $email ) {
				$headers[] = 'Bcc: ' . $email;
			}
		}
		$reply = $admin_message ? Notification_Settings::reply_to( $request ) : array();
		if ( ! $admin_message ) {
			$dealer = sanitize_email( lusi_perm_setting( 'dealer_email' ) );
			$reply = is_email( $dealer ) ? array( 'email' => $dealer, 'name' => sanitize_text_field( lusi_perm_setting( 'dealer_name' ) ) ) : array();
		}
		if ( ! empty( $reply['email'] ) ) {
			$headers[] = 'Reply-To: ' . ( $reply['name'] ? $reply['name'] . ' <' . $reply['email'] . '>' : $reply['email'] );
		}
		return $headers;
	}

	private function attachments( $request ) {
		$attachments = array();
		$pdf = $this->pdf_attachment( $request );
		if ( $pdf ) {
			$attachments[] = $pdf;
		}
		if ( lusi_perm_setting( 'email_attach_photos' ) ) {
			$limit = min( 4, max( 1, absint( lusi_perm_setting( 'email_max_photos', 4 ) ) ) );
			foreach ( Database::get_attachments( $request['id'] ) as $file ) {
				if ( count( $attachments ) >= $limit + ( $pdf ? 1 : 0 ) ) {
					break;
				}
				if ( 0 === strpos( $file['mime_type'], 'image/' ) && file_exists( $file['file_path'] ) ) {
					$attachments[] = $file['file_path'];
				}
			}
		}
		return $attachments;
	}

	private function pdf_attachment( $request ) {
		if ( ! lusi_perm_setting( 'email_attach_pdf' ) ) {
			return '';
		}
		$file = wp_tempnam( strtolower( $request['request_code'] ) . '.pdf' );
		if ( ! $file || false === file_put_contents( $file, PDF_Generator::generate( $request, false ) ) ) {
			return '';
		}
		return $file;
	}

	private function summary( $request, $admin ) {
		$rows = array(
			__( 'Codice richiesta', 'lusi-permute' ) => $request['request_code'],
			__( 'Data e ora', 'lusi-permute' )       => mysql2date( 'd/m/Y H:i', $request['created_at'] ),
			__( 'Cliente', 'lusi-permute' )          => trim( $request['customer_name'] . ' ' . $request['customer_surname'] ),
			__( 'Telefono', 'lusi-permute' )         => $request['customer_phone'],
			__( 'Email', 'lusi-permute' )            => $request['customer_email'],
			__( 'Contatto preferito', 'lusi-permute' ) => $request['preferred_contact'],
			__( 'Veicolo', 'lusi-permute' )          => trim( $request['vehicle_brand'] . ' ' . $request['vehicle_model'] ),
			__( 'Anno', 'lusi-permute' )             => $request['registration_year'],
			__( 'Chilometraggio', 'lusi-permute' )   => number_format_i18n( (int) $request['mileage'] ) . ' km',
			__( 'Targa', 'lusi-permute' )            => $request['license_plate'] ?: '—',
			__( 'Tipo richiesta', 'lusi-permute' )   => lusi_perm_format_request_type( $request['request_type'] ),
		);
		if ( $admin ) {
			$rows[ __( 'Valore desiderato', 'lusi-permute' ) ] = $request['desired_value'] ? number_format_i18n( $request['desired_value'], 2 ) . ' €' : '—';
			$rows[ __( 'Veicolo di interesse', 'lusi-permute' ) ] = $request['interested_vehicle_id'] ?: '—';
			$rows[ __( 'Foto e documenti', 'lusi-permute' ) ] = count( Database::get_attachments( $request['id'] ) );
		}
		$html = '<table role="presentation" style="width:100%;border-collapse:collapse">';
		foreach ( $rows as $label => $value ) {
			$html .= '<tr><th style="padding:8px;text-align:left;border-bottom:1px solid #e5e7eb">' . esc_html( $label ) . '</th><td style="padding:8px;border-bottom:1px solid #e5e7eb">' . esc_html( $value ) . '</td></tr>';
		}
		return $html . '</table>';
	}

	private function wrap( $body ) {
		return '<!doctype html><html><body style="margin:0;background:#f1f5f9;font:16px Arial,sans-serif;color:#172033"><div style="max-width:640px;margin:24px auto;background:#fff;padding:32px;border-radius:16px">' . $body . '</div></body></html>';
	}

	private function add_filters() {
		if ( $this->filters_added ) {
			return;
		}
		add_filter( 'wp_mail_from', array( $this, 'from_address' ) );
		add_filter( 'wp_mail_from_name', array( $this, 'from_name' ) );
		add_action( 'wp_mail_failed', array( $this, 'on_mail_failed' ) );
		$this->filters_added = true;
	}

	private function remove_filters() {
		remove_filter( 'wp_mail_from', array( $this, 'from_address' ) );
		remove_filter( 'wp_mail_from_name', array( $this, 'from_name' ) );
		remove_action( 'wp_mail_failed', array( $this, 'on_mail_failed' ) );
		$this->filters_added = false;
	}

	public function from_address( $default ) {
		$address = Notification_Settings::from_email();
		return is_email( $address ) ? $address : $default;
	}

	public function from_name( $default ) {
		$name = Notification_Settings::from_name();
		return $name ?: $default;
	}
}
