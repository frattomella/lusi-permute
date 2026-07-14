<?php
namespace LusiPermute;

defined( 'ABSPATH' ) || exit;

/**
 * Single source of truth for notification configuration.
 */
class Notification_Settings {
	public static function admin_email_enabled() {
		return (bool) lusi_perm_setting( 'email_enabled', 1 );
	}

	public static function customer_email_enabled() {
		return self::admin_email_enabled() && (bool) lusi_perm_setting( 'email_customer_copy', 1 );
	}

	public static function admin_recipients( $request = array() ) {
		$values = array_merge(
			array( lusi_perm_setting( 'email_recipient' ) ),
			self::split_emails( lusi_perm_setting( 'email_additional' ) )
		);
		if ( ! empty( $request['meta']['notification_recipient'] ) ) {
			$values[] = $request['meta']['notification_recipient'];
		}
		$recipients = self::valid_emails( $values );
		if ( ! $recipients && lusi_perm_setting( 'email_admin_fallback', 1 ) ) {
			$admin = get_option( 'admin_email' );
			if ( is_email( $admin ) ) {
				$recipients[] = sanitize_email( $admin );
			}
		}
		return array_values( array_unique( $recipients ) );
	}

	public static function cc() {
		return self::valid_emails( self::split_emails( lusi_perm_setting( 'email_cc' ) ) );
	}

	public static function bcc() {
		return self::valid_emails( self::split_emails( lusi_perm_setting( 'email_bcc' ) ) );
	}

	public static function from_name() {
		$name = sanitize_text_field( lusi_perm_setting( 'email_from_name', get_bloginfo( 'name' ) ) );
		return $name ?: get_bloginfo( 'name' );
	}

	public static function from_email() {
		$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
		$host = preg_replace( '/^www\./', '', $host );
		$configured = sanitize_email( lusi_perm_setting( 'email_from_address' ) );
		if ( $configured && self::belongs_to_host( $configured, $host ) ) {
			return $configured;
		}
		$site_sender = $host && 'localhost' !== $host && ! filter_var( $host, FILTER_VALIDATE_IP ) ? sanitize_email( 'noreply@' . $host ) : '';
		if ( is_email( $site_sender ) ) {
			return $site_sender;
		}
		$admin = sanitize_email( get_option( 'admin_email' ) );
		return is_email( $admin ) ? $admin : $configured;
	}

	public static function reply_to( $request = array() ) {
		if ( lusi_perm_setting( 'email_reply_to_customer', 1 ) && ! empty( $request['customer_email'] ) && is_email( $request['customer_email'] ) ) {
			return array(
				'email' => sanitize_email( $request['customer_email'] ),
				'name'  => sanitize_text_field( trim( ( $request['customer_name'] ?? '' ) . ' ' . ( $request['customer_surname'] ?? '' ) ) ),
			);
		}
		$email = sanitize_email( lusi_perm_setting( 'email_reply_to' ) );
		return is_email( $email ) ? array( 'email' => $email, 'name' => '' ) : array();
	}

	public static function whatsapp_mode() {
		if ( ! lusi_perm_setting( 'whatsapp_enabled' ) ) {
			return 'off';
		}
		$mode = sanitize_key( lusi_perm_setting( 'whatsapp_mode', 'link' ) );
		return in_array( $mode, array( 'link', 'api' ), true ) ? $mode : 'link';
	}

	public static function normalize_phone( $number ) {
		return preg_replace( '/\D+/', '', (string) $number );
	}

	public static function valid_phone( $number ) {
		$number = self::normalize_phone( $number );
		return preg_match( '/^[1-9][0-9]{7,14}$/', $number ) ? $number : '';
	}

	public static function dealer_whatsapp_number() {
		return self::valid_phone( lusi_perm_setting( 'whatsapp_number' ) );
	}

	public static function smtp_plugin() {
		$plugins = (array) get_option( 'active_plugins', array() );
		$known = array(
			'wp-mail-smtp/wp_mail_smtp.php' => 'WP Mail SMTP',
			'post-smtp/postman-smtp.php'     => 'Post SMTP',
			'fluent-smtp/fluent-smtp.php'   => 'FluentSMTP',
		);
		foreach ( $known as $file => $name ) {
			if ( in_array( $file, $plugins, true ) ) {
				return $name;
			}
		}
		return '';
	}

	private static function belongs_to_host( $email, $host ) {
		$domain = strtolower( substr( strrchr( $email, '@' ), 1 ) );
		return $host && ( $domain === $host || substr( $domain, -strlen( '.' . $host ) ) === '.' . $host );
	}

	private static function split_emails( $value ) {
		return preg_split( '/[,;\r\n]+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY );
	}

	private static function valid_emails( $values ) {
		$valid = array();
		foreach ( (array) $values as $value ) {
			$value = sanitize_email( trim( (string) $value ) );
			if ( is_email( $value ) ) {
				$valid[] = $value;
			}
		}
		return $valid;
	}
}
