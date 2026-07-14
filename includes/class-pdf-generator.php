<?php
namespace LusiPermute;

defined( 'ABSPATH' ) || exit;

class PDF_Generator {
	public static function signed_url( $request ) {
		$signature = hash_hmac( 'sha256', $request['request_code'], wp_salt( 'auth' ) );
		return add_query_arg(
			array( 'action' => 'lusi_perm_pdf', 'code' => rawurlencode( $request['request_code'] ), 'signature' => $signature ),
			admin_url( 'admin-post.php' )
		);
	}

	public static function download() {
		$code = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
		$signature = isset( $_GET['signature'] ) ? sanitize_text_field( wp_unslash( $_GET['signature'] ) ) : '';
		$valid_public = $code && hash_equals( hash_hmac( 'sha256', $code, wp_salt( 'auth' ) ), $signature );
		if ( ! $valid_public && ! current_user_can( 'view_lusi_permutes' ) ) {
			wp_die( esc_html__( 'Link non valido o scaduto.', 'lusi-permute' ), 403 );
		}
		$request = Database::get_request_by_code( $code );
		if ( ! $request ) {
			wp_die( esc_html__( 'Richiesta non trovata.', 'lusi-permute' ), 404 );
		}
		$pdf = self::generate( $request, current_user_can( 'view_lusi_permutes_evaluation' ) );
		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( strtolower( $code ) ) . '.pdf"' );
		header( 'Content-Length: ' . strlen( $pdf ) );
		echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	public static function generate( $r, $include_internal = false ) {
		$meta = $r['meta'] ?? array();
		$lines = array(
			'LUSI PERMUTE - RICEVUTA RICHIESTA',
			'',
			'Numero richiesta: ' . $r['request_code'],
			'Data: ' . mysql2date( 'd/m/Y H:i', $r['created_at'] ),
			'',
			'CLIENTE',
			'Nome: ' . $r['customer_name'] . ' ' . $r['customer_surname'],
			'Email: ' . $r['customer_email'],
			'Telefono: ' . $r['customer_phone'],
			'Contatto preferito: ' . $r['preferred_contact'],
			'',
			'VEICOLO',
			'Marca e modello: ' . $r['vehicle_brand'] . ' ' . $r['vehicle_model'],
			'Anno: ' . $r['registration_year'],
			'Chilometri: ' . number_format_i18n( (int) $r['mileage'] ) . ' km',
			'Alimentazione: ' . $r['fuel_type'],
			'Cambio: ' . $r['transmission'],
			'Condizioni carrozzeria: ' . ( $meta['body_condition'] ?? '-' ),
			'Condizioni interni: ' . ( $meta['interior_condition'] ?? '-' ),
			'',
			'RICHIESTA COMMERCIALE',
			'Tipo: ' . lusi_perm_format_request_type( $r['request_type'] ),
			'Valore desiderato: ' . ( $r['desired_value'] ? number_format_i18n( (float) $r['desired_value'], 2 ) . ' EUR' : '-' ),
			'Veicolo di interesse: ' . ( $r['interested_vehicle_id'] ?: '-' ),
			'',
			'Foto e documenti allegati: ' . count( Database::get_attachments( $r['id'] ) ),
			'',
			'DICHIARAZIONE',
			lusi_perm_setting( 'disclaimer' ),
		);
		if ( $include_internal ) {
			$lines[] = '';
			$lines[] = 'VALUTAZIONE INTERNA';
			$lines[] = 'Valore di ritiro: ' . ( $meta['trade_in_value'] ?? '-' );
			$lines[] = 'Valore rivendita: ' . ( $meta['resale_value'] ?? '-' );
			$lines[] = 'Margine previsto: ' . ( $meta['expected_margin'] ?? '-' );
		}
		return self::build_pdf( $lines );
	}

	private static function build_pdf( $lines ) {
		$content = "BT\n/F1 12 Tf\n50 790 Td\n16 TL\n";
		foreach ( array_slice( $lines, 0, 47 ) as $line ) {
			$encoded = function_exists( 'iconv' ) ? iconv( 'UTF-8', 'Windows-1252//TRANSLIT', (string) $line ) : (string) $line;
			$encoded = str_replace( array( '\\', '(', ')', "\r", "\n" ), array( '\\\\', '\\(', '\\)', '', ' ' ), $encoded );
			$content .= '(' . $encoded . ") Tj\nT*\n";
		}
		$content .= 'ET';
		$objects = array(
			'<< /Type /Catalog /Pages 2 0 R >>',
			'<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
			'<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
			'<< /Length ' . strlen( $content ) . ">>\nstream\n" . $content . "\nendstream",
			'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
		);
		$pdf = "%PDF-1.4\n";
		$offsets = array( 0 );
		foreach ( $objects as $i => $object ) {
			$offsets[] = strlen( $pdf );
			$pdf .= ( $i + 1 ) . " 0 obj\n" . $object . "\nendobj\n";
		}
		$xref = strlen( $pdf );
		$pdf .= "xref\n0 " . ( count( $objects ) + 1 ) . "\n0000000000 65535 f \n";
		foreach ( array_slice( $offsets, 1 ) as $offset ) {
			$pdf .= sprintf( "%010d 00000 n \n", $offset );
		}
		$pdf .= 'trailer << /Size ' . ( count( $objects ) + 1 ) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
		return $pdf;
	}
}

