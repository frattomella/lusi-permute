<?php
namespace LusiPermute;

defined( 'ABSPATH' ) || exit;

class WhatsApp {
	public static function link( $request, $audience = 'customer' ) {
		if ( ! lusi_perm_setting( 'whatsapp_enabled' ) ) {
			return '';
		}
		if ( 'admin' === $audience ) {
			$number = $request['customer_phone'] ?? '';
			$template = lusi_perm_setting( 'whatsapp_admin_text' );
		} else {
			$number = lusi_perm_setting( 'whatsapp_number' );
			$template = lusi_perm_setting( 'whatsapp_customer_text' );
		}
		$number = preg_replace( '/\D+/', '', (string) $number );
		if ( ! $number ) {
			return '';
		}
		$message = lusi_perm_replace_placeholders( $template, $request );
		return 'https://wa.me/' . $number . '?text=' . rawurlencode( $message );
	}
}

