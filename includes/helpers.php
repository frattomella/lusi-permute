<?php
defined( 'ABSPATH' ) || exit;

function lusi_perm_default_settings() {
	return array(
		'dealer_name'              => get_bloginfo( 'name' ),
		'dealer_email'             => get_option( 'admin_email' ),
		'dealer_phone'             => '',
		'dealer_address'           => '',
		'return_url'               => home_url( '/' ),
		'retention_months'         => 24,
		'uninstall_mode'           => 'keep',
		'initial_status'           => 'new',
		'closure_reasons'          => "Prezzo non congruo\nCliente non reperibile\nVeicolo non interessante\nDocumentazione incompleta\nRichiesta duplicata\nAcquisto rinviato\nAltro",
		'plate_mode'               => 'optional',
		'accident_mode'            => 'optional',
		'primary_photos_mode'      => 'recommended',
		'max_photos'               => 16,
		'max_file_size'            => 8,
		'allowed_types'            => 'jpg,jpeg,png,webp,pdf,heic,heif',
		'email_enabled'            => 1,
		'email_recipient'          => get_option( 'admin_email' ),
		'email_additional'         => '',
		'email_admin_fallback'     => 1,
		'email_cc'                 => '',
		'email_bcc'                => '',
		'email_from_name'          => get_bloginfo( 'name' ),
		'email_from_address'       => '',
		'email_reply_to'           => '',
		'email_reply_to_customer'  => 1,
		'email_admin_subject'      => 'Nuova richiesta di permuta {request_code} – {vehicle_brand} {vehicle_model}',
		'email_customer_subject'   => 'Abbiamo ricevuto la richiesta {request_code}',
		'email_admin_template'     => 'È stata ricevuta una nuova richiesta. Apri la pratica per consultare tutti i dati e gli allegati.',
		'email_customer_template'  => 'Grazie, abbiamo ricevuto la tua richiesta e ti contatteremo utilizzando il recapito indicato.',
		'email_customer_copy'      => 1,
		'email_attach_pdf'         => 0,
		'email_attach_photos'      => 0,
		'email_max_photos'         => 4,
		'whatsapp_enabled'         => 0,
		'whatsapp_mode'            => 'link',
		'whatsapp_dealer_enabled'  => 1,
		'whatsapp_dealer_auto'     => 1,
		'whatsapp_dealer_types'    => '',
		'whatsapp_number'          => '',
		'whatsapp_customer_text'   => 'Buongiorno, ho appena inviato la richiesta di permuta {request_code} relativa al veicolo {vehicle_brand} {vehicle_model}.',
		'whatsapp_admin_text'      => 'Buongiorno {customer_name}, la contattiamo per la richiesta {request_code} relativa a {vehicle_brand} {vehicle_model}.',
		'whatsapp_dealer_text'     => "Nuova richiesta di permuta {request_code}\n\nCliente: {customer_name} {customer_surname}\nTelefono: {customer_phone}\nVeicolo: {vehicle_brand} {vehicle_model}\nAnno: {vehicle_year}\nKm: {mileage}\n\nApri la richiesta:\n{request_url}",
		'whatsapp_success_button' => 1,
		'whatsapp_api_provider'    => '',
		'whatsapp_api_endpoint'    => '',
		'whatsapp_api_recipient'   => '',
		'whatsapp_api_language'    => 'it',
		'whatsapp_api_timeout'     => 15,
		'whatsapp_phone_id'        => '',
		'whatsapp_business_id'     => '',
		'whatsapp_api_token'       => '',
		'whatsapp_api_template'    => '',
		'whatsapp_webhook'         => '',
		'notification_retries'     => 1,
		'notification_debug'       => 0,
		'intro_title'              => 'Valuta la tua auto in pochi minuti',
		'intro_text'               => 'Inserisci i dati principali del tuo veicolo, aggiungi alcune foto e invia la tua richiesta al concessionario.',
		'intro_button'             => 'Inizia la valutazione',
		'success_title'            => 'Richiesta inviata con successo',
		'success_text'             => 'Abbiamo ricevuto le informazioni e le foto della tua auto. Il concessionario valuterà la richiesta e ti contatterà utilizzando il recapito indicato.',
		'disclaimer'               => 'La valutazione ricevuta sarà indicativa e dovrà essere confermata dopo la visione del veicolo e della relativa documentazione.',
		'privacy_text'             => 'Acconsento al trattamento dei dati personali per la gestione della richiesta.',
		'primary_color'            => '#1b5cff',
		'secondary_color'          => '#172033',
		'success_color'            => '#12805c',
		'error_color'              => '#c82a3a',
		'border_radius'            => 18,
		'form_width'               => 880,
		'animations'               => 1,
		'confetti'                 => 1,
		'custom_css'               => '',
		'font_family'              => 'system',
		'logo_url'                 => '',
		'captcha_enabled'          => 0,
		'log_enabled'              => 1,
		'github_token'             => '',
		'github_prereleases'       => 0,
		'delete_after_retention'   => 0,
		'declaration_enabled'      => 1,
	);
}

function lusi_perm_get_settings() {
	$settings = get_option( 'lusi_perm_settings', array() );
	return wp_parse_args( is_array( $settings ) ? $settings : array(), lusi_perm_default_settings() );
}

function lusi_perm_setting( $key, $default = '' ) {
	$settings = lusi_perm_get_settings();
	return array_key_exists( $key, $settings ) ? $settings[ $key ] : $default;
}

function lusi_perm_form_field_setting( $key, $default_label ) {
	$config = get_option( 'lusi_perm_form_fields', array() );
	$field = isset( $config[ $key ] ) && is_array( $config[ $key ] ) ? $config[ $key ] : array();
	return array(
		'mode'  => in_array( $field['mode'] ?? '', array( 'optional', 'required', 'hidden' ), true ) ? $field['mode'] : 'optional',
		'label' => ! empty( $field['label'] ) ? $field['label'] : $default_label,
	);
}

function lusi_perm_statuses() {
	$defaults = array(
		'new'                 => array( 'label' => __( 'Nuova', 'lusi-permute' ), 'color' => '#2563eb', 'active' => 1 ),
		'to_verify'           => array( 'label' => __( 'Da verificare', 'lusi-permute' ), 'color' => '#7c3aed', 'active' => 1 ),
		'to_contact'          => array( 'label' => __( 'Da contattare', 'lusi-permute' ), 'color' => '#d97706', 'active' => 1 ),
		'contacted'           => array( 'label' => __( 'Cliente contattato', 'lusi-permute' ), 'color' => '#0891b2', 'active' => 1 ),
		'incomplete'          => array( 'label' => __( 'Documentazione incompleta', 'lusi-permute' ), 'color' => '#dc2626', 'active' => 1 ),
		'evaluating'          => array( 'label' => __( 'In valutazione', 'lusi-permute' ), 'color' => '#4f46e5', 'active' => 1 ),
		'evaluation_ready'    => array( 'label' => __( 'Valutazione predisposta', 'lusi-permute' ), 'color' => '#0f766e', 'active' => 1 ),
		'proposal_sent'       => array( 'label' => __( 'Proposta inviata', 'lusi-permute' ), 'color' => '#0369a1', 'active' => 1 ),
		'appointment'         => array( 'label' => __( 'Appuntamento fissato', 'lusi-permute' ), 'color' => '#0d9488', 'active' => 1 ),
		'inspected'           => array( 'label' => __( 'Veicolo visionato', 'lusi-permute' ), 'color' => '#475569', 'active' => 1 ),
		'negotiating'         => array( 'label' => __( 'In trattativa', 'lusi-permute' ), 'color' => '#9333ea', 'active' => 1 ),
		'accepted'            => array( 'label' => __( 'Accettata', 'lusi-permute' ), 'color' => '#15803d', 'active' => 1 ),
		'rejected'            => array( 'label' => __( 'Rifiutata', 'lusi-permute' ), 'color' => '#b91c1c', 'active' => 1 ),
		'expired'             => array( 'label' => __( 'Scaduta', 'lusi-permute' ), 'color' => '#64748b', 'active' => 1 ),
		'archived'            => array( 'label' => __( 'Archiviata', 'lusi-permute' ), 'color' => '#334155', 'active' => 1 ),
	);
	$saved = get_option( 'lusi_perm_statuses', array() );
	return is_array( $saved ) ? array_replace_recursive( $defaults, $saved ) : $defaults;
}

function lusi_perm_status_label( $status ) {
	$statuses = lusi_perm_statuses();
	return isset( $statuses[ $status ]['label'] ) ? $statuses[ $status ]['label'] : ucfirst( str_replace( '_', ' ', $status ) );
}

function lusi_perm_format_request_type( $type ) {
	$types = array(
		'trade'     => __( 'Permuta', 'lusi-permute' ),
		'sell'      => __( 'Vendita', 'lusi-permute' ),
		'valuation' => __( 'Valutazione', 'lusi-permute' ),
	);
	return isset( $types[ $type ] ) ? $types[ $type ] : $type;
}

function lusi_perm_replace_placeholders( $template, $request ) {
	$map = array(
		'{request_code}'     => $request['request_code'] ?? '',
		'{customer_name}'    => $request['customer_name'] ?? '',
		'{customer_surname}' => $request['customer_surname'] ?? '',
		'{customer_phone}'   => $request['customer_phone'] ?? '',
		'{vehicle_brand}'    => $request['vehicle_brand'] ?? '',
		'{vehicle_model}'    => $request['vehicle_model'] ?? '',
		'{vehicle_year}'     => $request['registration_year'] ?? '',
		'{mileage}'          => isset( $request['mileage'] ) ? number_format_i18n( (int) $request['mileage'] ) : '',
		'{request_type}'     => isset( $request['request_type'] ) ? lusi_perm_format_request_type( $request['request_type'] ) : '',
		'{request_url}'      => isset( $request['id'] ) ? admin_url( 'admin.php?page=lusi-permute-request&id=' . absint( $request['id'] ) ) : '',
	);
	return strtr( (string) $template, $map );
}

function lusi_perm_log( $level, $message, $context = array() ) {
	if ( ! lusi_perm_setting( 'log_enabled' ) ) {
		return;
	}
	$uploads = wp_upload_dir();
	$dir = trailingslashit( $uploads['basedir'] ) . 'lusi-permute/logs';
	if ( ! wp_mkdir_p( $dir ) ) {
		return;
	}
	$safe_context = is_array( $context ) ? $context : array();
	unset( $safe_context['token'], $safe_context['password'], $safe_context['github_token'], $safe_context['whatsapp_api_token'], $safe_context['authorization'] );
	$line = sprintf( "[%s] %s: %s %s\n", gmdate( 'c' ), strtoupper( sanitize_key( $level ) ), sanitize_text_field( $message ), wp_json_encode( $safe_context ) );
	$file = trailingslashit( $dir ) . 'lusi-permute-' . gmdate( 'Y-m' ) . '.log';
	if ( file_exists( $file ) && filesize( $file ) > 5 * MB_IN_BYTES ) {
		@rename( $file, $file . '.1' );
	}
	@file_put_contents( $file, $line, FILE_APPEND | LOCK_EX );
}
