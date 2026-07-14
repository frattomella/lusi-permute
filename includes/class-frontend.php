<?php
namespace LusiPermute;

defined( 'ABSPATH' ) || exit;

class Frontend {
	private $assets_loaded = false;

	public function register() {
		add_shortcode( 'lusi_permuta', array( $this, 'shortcode' ) );
		add_shortcode( 'lusi_permuta_compatta', array( $this, 'compact_shortcode' ) );
	}

	public function shortcode( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'sede'        => '',
				'veicolo_id'  => '',
				'layout'       => 'wizard',
				'titolo'       => '',
				'categoria'    => '',
				'destinatario' => '',
			),
			$atts,
			'lusi_permuta'
		);
		$this->enqueue_assets();
		$instance_id = wp_unique_id( 'lusi-perm-' );
		$settings = lusi_perm_get_settings();
		$interested_vehicle = $atts['veicolo_id'] ? apply_filters( 'lusi_perm_interested_vehicle', null, $atts['veicolo_id'], $atts ) : null;
		ob_start();
		include LUSI_PERMUTE_PATH . 'public/views/wizard.php';
		return ob_get_clean();
	}

	public function compact_shortcode( $atts = array() ) {
		$atts = is_array( $atts ) ? $atts : array();
		$atts['layout'] = 'compact';
		return $this->shortcode( $atts );
	}

	private function enqueue_assets() {
		wp_enqueue_style( 'lusi-permute-public', LUSI_PERMUTE_URL . 'public/css/lusi-permute.css', array(), LUSI_PERMUTE_VERSION );
		wp_enqueue_script( 'lusi-permute-public', LUSI_PERMUTE_URL . 'public/js/lusi-permute.js', array(), LUSI_PERMUTE_VERSION, true );
		if ( ! $this->assets_loaded ) {
			wp_localize_script(
				'lusi-permute-public',
				'lusiPermuteConfig',
				array(
					'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
					'nonce'          => wp_create_nonce( Security::NONCE_ACTION ),
					'storageKey'     => 'lusi_perm_draft_v1',
					'maxFileBytes'   => absint( lusi_perm_setting( 'max_file_size', 8 ) ) * MB_IN_BYTES,
					'maxPhotos'      => absint( lusi_perm_setting( 'max_photos', 16 ) ),
					'photoMode'      => lusi_perm_setting( 'primary_photos_mode', 'recommended' ),
					'confetti'       => (bool) lusi_perm_setting( 'confetti', 1 ),
					'whatsappSuccess'=> (bool) lusi_perm_setting( 'whatsapp_success_button', 1 ),
					'successTitle'   => lusi_perm_setting( 'success_title' ),
					'successText'    => lusi_perm_setting( 'success_text' ),
					'genericError'   => __( 'Non è stato possibile inviare la richiesta. I dati sono ancora disponibili: controlla i campi e riprova.', 'lusi-permute' ),
					'fileTooLarge'   => __( 'Questa foto è troppo grande. Scegline una più piccola.', 'lusi-permute' ),
					'invalidFile'    => __( 'Questo tipo di file non è supportato.', 'lusi-permute' ),
					'uploading'      => __( 'Invio in corso…', 'lusi-permute' ),
					'draftSaved'     => __( 'Bozza salvata su questo dispositivo.', 'lusi-permute' ),
				)
			);
			$fonts = array( 'system' => 'Inter,ui-sans-serif,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif', 'serif' => 'Georgia,"Times New Roman",serif', 'rounded' => 'ui-rounded,"Arial Rounded MT Bold",Arial,sans-serif' );
			$font = $fonts[ lusi_perm_setting( 'font_family', 'system' ) ] ?? $fonts['system'];
			$inline = sprintf(
				'.lusi-perm-app{--lp-primary:%s;--lp-secondary:%s;--lp-success:%s;--lp-error:%s;--lp-radius:%dpx;--lp-width:%dpx;--lp-font:%s}',
				sanitize_hex_color( lusi_perm_setting( 'primary_color' ) ) ?: '#1b5cff',
				sanitize_hex_color( lusi_perm_setting( 'secondary_color' ) ) ?: '#172033',
				sanitize_hex_color( lusi_perm_setting( 'success_color' ) ) ?: '#12805c',
				sanitize_hex_color( lusi_perm_setting( 'error_color' ) ) ?: '#c82a3a',
				min( 36, max( 4, absint( lusi_perm_setting( 'border_radius', 18 ) ) ) ),
				min( 1200, max( 560, absint( lusi_perm_setting( 'form_width', 880 ) ) ) ),
				$font
			);
			$custom = preg_replace( '/[{}@]/', '', wp_strip_all_tags( (string) lusi_perm_setting( 'custom_css' ) ) );
			if ( $custom ) { $inline .= '.lusi-perm-app{' . $custom . '}'; }
			wp_add_inline_style( 'lusi-permute-public', $inline );
			$this->assets_loaded = true;
		}
	}
}
