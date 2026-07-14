<?php
namespace LusiPermute;

defined( 'ABSPATH' ) || exit;

class Email {
	private $filters_added = false;

	public function send_notifications( $request ) {
		if ( ! lusi_perm_setting( 'email_enabled' ) ) {
			return array( 'admin' => false, 'customer' => false );
		}
		$this->add_filters();
		$admin = $this->send_admin( $request );
		$customer = lusi_perm_setting( 'email_customer_copy' ) ? $this->send_customer( $request ) : false;
		$this->remove_filters();
		return compact( 'admin', 'customer' );
	}

	public function send_test( $recipient ) {
		$this->add_filters();
		$result = wp_mail( $recipient, __( 'Test email Lusi Permute', 'lusi-permute' ), $this->wrap( '<h2>' . esc_html__( 'Configurazione email funzionante', 'lusi-permute' ) . '</h2><p>' . esc_html__( 'Questa email conferma che WordPress ha accettato la richiesta di invio.', 'lusi-permute' ) . '</p>' ), array( 'Content-Type: text/html; charset=UTF-8' ) );
		$this->remove_filters();
		return $result;
	}

	private function send_admin( $r ) {
		$recipients = array_filter( array_merge( array( lusi_perm_setting( 'email_recipient' ) ), preg_split( '/[,;]/', (string) lusi_perm_setting( 'email_additional' ) ) ) );
		if ( ! empty( $r['meta']['notification_recipient'] ) && is_email( $r['meta']['notification_recipient'] ) ) { $recipients[] = sanitize_email( $r['meta']['notification_recipient'] ); }
		$recipients = array_values( array_unique( $recipients ) );
		$subject = lusi_perm_replace_placeholders( lusi_perm_setting( 'email_admin_subject' ), $r );
		$url = admin_url( 'admin.php?page=lusi-permute-request&id=' . absint( $r['id'] ) );
		$body = '<h2>' . esc_html__( 'Nuova richiesta di permuta', 'lusi-permute' ) . '</h2><p>' . esc_html( lusi_perm_replace_placeholders( lusi_perm_setting( 'email_admin_template' ), $r ) ) . '</p>' . $this->summary( $r ) . '<p><a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Apri la pratica', 'lusi-permute' ) . '</a></p>';
		$headers = $this->extra_headers();
		$temporary_pdf = $this->pdf_attachment( $r );
		$attachments = $temporary_pdf ? array( $temporary_pdf ) : array();
		if ( lusi_perm_setting( 'email_attach_photos' ) ) {
			$limit = min( 8, max( 1, absint( lusi_perm_setting( 'email_max_photos', 4 ) ) ) );
			foreach ( Database::get_attachments( $r['id'] ) as $file ) { if ( count( $attachments ) >= $limit + ( $temporary_pdf ? 1 : 0 ) ) { break; } if ( 0 === strpos( $file['mime_type'], 'image/' ) && file_exists( $file['file_path'] ) ) { $attachments[] = $file['file_path']; } }
		}
		$result = wp_mail( $recipients, $subject, $this->wrap( $body ), $headers, $attachments );
		if ( $temporary_pdf ) { wp_delete_file( $temporary_pdf ); }
		Database::add_activity( $r['id'], $result ? 'email_sent' : 'email_error', $result ? __( 'Notifica email amministratore inviata.', 'lusi-permute' ) : __( 'Invio email amministratore non riuscito.', 'lusi-permute' ) );
		return $result;
	}

	private function send_customer( $r ) {
		$subject = lusi_perm_replace_placeholders( lusi_perm_setting( 'email_customer_subject' ), $r );
		$body = '<h2>' . esc_html__( 'Abbiamo ricevuto la tua richiesta', 'lusi-permute' ) . '</h2><p>' . esc_html( lusi_perm_replace_placeholders( lusi_perm_setting( 'email_customer_template' ), $r ) ) . '</p>' . $this->summary( $r ) . '<p style="color:#64748b">' . esc_html( lusi_perm_setting( 'disclaimer' ) ) . '</p>';
		$attachment = $this->pdf_attachment( $r );
		$result = wp_mail( sanitize_email( $r['customer_email'] ), $subject, $this->wrap( $body ), array( 'Content-Type: text/html; charset=UTF-8' ), $attachment ? array( $attachment ) : array() );
		if ( $attachment ) { wp_delete_file( $attachment ); }
		return $result;
	}

	private function pdf_attachment( $request ) {
		if ( ! lusi_perm_setting( 'email_attach_pdf' ) ) { return ''; }
		$file = wp_tempnam( strtolower( $request['request_code'] ) . '.pdf' );
		if ( ! $file || false === file_put_contents( $file, PDF_Generator::generate( $request, false ) ) ) { return ''; }
		return $file;
	}

	private function summary( $r ) {
		$rows = array(
			__( 'Numero richiesta', 'lusi-permute' ) => $r['request_code'],
			__( 'Cliente', 'lusi-permute' ) => trim( $r['customer_name'] . ' ' . $r['customer_surname'] ),
			__( 'Veicolo', 'lusi-permute' ) => trim( $r['vehicle_brand'] . ' ' . $r['vehicle_model'] ),
			__( 'Anno', 'lusi-permute' ) => $r['registration_year'],
			__( 'Chilometri', 'lusi-permute' ) => number_format_i18n( (int) $r['mileage'] ) . ' km',
			__( 'Tipo richiesta', 'lusi-permute' ) => lusi_perm_format_request_type( $r['request_type'] ),
		);
		$html = '<table role="presentation" style="width:100%;border-collapse:collapse">';
		foreach ( $rows as $label => $value ) {
			$html .= '<tr><th style="padding:8px;text-align:left;border-bottom:1px solid #e5e7eb">' . esc_html( $label ) . '</th><td style="padding:8px;border-bottom:1px solid #e5e7eb">' . esc_html( $value ) . '</td></tr>';
		}
		return $html . '</table>';
	}

	private function wrap( $body ) {
		return '<!doctype html><html><body style="margin:0;background:#f1f5f9;font:16px Arial,sans-serif;color:#172033"><div style="max-width:640px;margin:24px auto;background:#fff;padding:32px;border-radius:16px">' . $body . '</div></body></html>';
	}

	private function extra_headers() {
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		foreach ( array( 'email_cc' => 'Cc', 'email_bcc' => 'Bcc', 'email_reply_to' => 'Reply-To' ) as $key => $name ) {
			$value = sanitize_text_field( lusi_perm_setting( $key ) );
			if ( $value ) {
				$headers[] = $name . ': ' . $value;
			}
		}
		return $headers;
	}

	private function add_filters() {
		if ( $this->filters_added ) {
			return;
		}
		add_filter( 'wp_mail_from', array( $this, 'from_address' ) );
		add_filter( 'wp_mail_from_name', array( $this, 'from_name' ) );
		$this->filters_added = true;
	}

	private function remove_filters() {
		remove_filter( 'wp_mail_from', array( $this, 'from_address' ) );
		remove_filter( 'wp_mail_from_name', array( $this, 'from_name' ) );
		$this->filters_added = false;
	}

	public function from_address( $default ) {
		$address = sanitize_email( lusi_perm_setting( 'email_from_address' ) );
		return $address ?: $default;
	}

	public function from_name( $default ) {
		$name = sanitize_text_field( lusi_perm_setting( 'email_from_name' ) );
		return $name ?: $default;
	}
}
