<?php
namespace LusiPermute;

defined( 'ABSPATH' ) || exit;

class Privacy {
	public function register() {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'register_eraser' ) );
		add_action( 'admin_init', array( $this, 'privacy_policy' ) );
	}

	public function register_exporter( $exporters ) {
		$exporters['lusi-permute'] = array( 'exporter_friendly_name' => __( 'Richieste Lusi Permute', 'lusi-permute' ), 'callback' => array( $this, 'export' ) );
		return $exporters;
	}

	public function register_eraser( $erasers ) {
		$erasers['lusi-permute'] = array( 'eraser_friendly_name' => __( 'Richieste Lusi Permute', 'lusi-permute' ), 'callback' => array( $this, 'erase' ) );
		return $erasers;
	}

	public function export( $email, $page = 1 ) {
		global $wpdb;
		$t = Database::tables();
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t['requests']} WHERE customer_email = %s ORDER BY id ASC LIMIT 100 OFFSET %d", $email, ( max( 1, $page ) - 1 ) * 100 ), ARRAY_A );
		$data = array();
		foreach ( $rows as $row ) {
			$data[] = array(
				'group_id' => 'lusi-permute',
				'group_label' => __( 'Richieste di valutazione veicolo', 'lusi-permute' ),
				'item_id' => 'request-' . $row['id'],
				'data' => array(
					array( 'name' => __( 'Numero richiesta', 'lusi-permute' ), 'value' => $row['request_code'] ),
					array( 'name' => __( 'Nome', 'lusi-permute' ), 'value' => $row['customer_name'] . ' ' . $row['customer_surname'] ),
					array( 'name' => __( 'Telefono', 'lusi-permute' ), 'value' => $row['customer_phone'] ),
					array( 'name' => __( 'Veicolo', 'lusi-permute' ), 'value' => $row['vehicle_brand'] . ' ' . $row['vehicle_model'] ),
					array( 'name' => __( 'Data', 'lusi-permute' ), 'value' => $row['created_at'] ),
				),
			);
		}
		return array( 'data' => $data, 'done' => count( $rows ) < 100 );
	}

	public function erase( $email, $page = 1 ) {
		global $wpdb;
		$t = Database::tables();
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, keep_data FROM {$t['requests']} WHERE customer_email = %s LIMIT 100", $email ), ARRAY_A );
		$removed = false;
		$retained = false;
		foreach ( $rows as $row ) {
			if ( $row['keep_data'] ) {
				$retained = true;
				continue;
			}
			foreach ( Database::get_attachments( $row['id'] ) as $attachment ) {
				if ( $attachment['attachment_id'] ) {
					wp_delete_attachment( (int) $attachment['attachment_id'], true );
				}
			}
			$wpdb->delete( $t['attachments'], array( 'request_id' => $row['id'] ) );
			$wpdb->delete( $t['meta'], array( 'request_id' => $row['id'] ) );
			$wpdb->update(
				$t['requests'],
				array( 'customer_name' => __( 'Anonimo', 'lusi-permute' ), 'customer_surname' => '', 'customer_email' => 'erased-' . $row['id'] . '@invalid.local', 'customer_phone' => '', 'ip_hash' => '', 'user_agent' => '' ),
				array( 'id' => $row['id'] )
			);
			Database::add_activity( $row['id'], 'privacy_erasure', __( 'Dati personali anonimizzati tramite gli strumenti privacy WordPress.', 'lusi-permute' ) );
			$removed = true;
		}
		return array( 'items_removed' => $removed, 'items_retained' => $retained, 'messages' => $retained ? array( __( 'Alcune pratiche sono marcate per la conservazione.', 'lusi-permute' ) ) : array(), 'done' => count( $rows ) < 100 );
	}

	public function privacy_policy() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$content = '<p>' . esc_html__( 'Quando invii una richiesta di valutazione o permuta, raccogliamo i dati di contatto, le informazioni sul veicolo, le preferenze commerciali e gli allegati forniti. I dati sono usati per gestire la richiesta, contattarti e documentare le attività collegate. La conservazione è configurata dal titolare del sito. Puoi richiedere esportazione o cancellazione tramite gli strumenti privacy di WordPress.', 'lusi-permute' ) . '</p>';
		wp_add_privacy_policy_content( 'Lusi Permute', wp_kses_post( wpautop( $content ) ) );
	}
}

