<?php
namespace LusiPermute;

defined( 'ABSPATH' ) || exit;

class Admin {
	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_post_lusi_perm_save_settings', array( $this, 'save_settings' ) );
		add_action( 'admin_post_lusi_perm_update_request', array( $this, 'update_request' ) );
		add_action( 'admin_post_lusi_perm_add_note', array( $this, 'add_note' ) );
		add_action( 'admin_post_lusi_perm_export_csv', array( $this, 'export_csv' ) );
		add_action( 'admin_post_lusi_perm_bulk', array( $this, 'bulk_action' ) );
		add_action( 'admin_post_lusi_perm_email_test', array( $this, 'email_test' ) );
		add_action( 'admin_post_lusi_perm_whatsapp_test', array( $this, 'whatsapp_test' ) );
		add_action( 'admin_post_lusi_perm_notification_action', array( $this, 'notification_action' ) );
		add_action( 'admin_post_lusi_perm_notification_diagnostic', array( $this, 'notification_diagnostic' ) );
		add_action( 'admin_notices', array( $this, 'configuration_notices' ) );
		add_action( 'admin_post_lusi_perm_updater_action', array( $this, 'updater_action' ) );
		add_action( 'admin_post_lusi_perm_demo', array( $this, 'demo_action' ) );
		add_action( 'admin_post_lusi_perm_export_settings', array( $this, 'export_settings' ) );
		add_action( 'admin_post_lusi_perm_import_settings', array( $this, 'import_settings' ) );
		add_action( 'admin_post_lusi_perm_reset_settings', array( $this, 'reset_settings' ) );
		add_action( 'admin_post_lusi_perm_log_action', array( $this, 'log_action' ) );
	}

	public function menu() {
		add_menu_page( __( 'Lusi Permute', 'lusi-permute' ), __( 'Lusi Permute', 'lusi-permute' ), 'view_lusi_permutes', 'lusi-permute', array( $this, 'dashboard' ), 'dashicons-car', 26 );
		add_submenu_page( 'lusi-permute', __( 'Dashboard', 'lusi-permute' ), __( 'Dashboard', 'lusi-permute' ), 'view_lusi_permutes', 'lusi-permute', array( $this, 'dashboard' ) );
		add_submenu_page( 'lusi-permute', __( 'Richieste', 'lusi-permute' ), __( 'Richieste', 'lusi-permute' ), 'view_lusi_permutes', 'lusi-permute-requests', array( $this, 'requests' ) );
		add_submenu_page( 'lusi-permute', __( 'Nuova richiesta', 'lusi-permute' ), __( 'Nuova richiesta', 'lusi-permute' ), 'edit_lusi_permutes', 'lusi-permute-new', array( $this, 'new_request' ) );
		$settings_pages = array(
			'lusi-permute-settings'      => array( __( 'Impostazioni', 'lusi-permute' ), 'general' ),
			'lusi-permute-appearance'    => array( __( 'Aspetto', 'lusi-permute' ), 'appearance' ),
			'lusi-permute-fields'        => array( __( 'Campi modulo', 'lusi-permute' ), 'fields' ),
			'lusi-permute-notifications' => array( __( 'Notifiche', 'lusi-permute' ), 'notifications' ),
			'lusi-permute-whatsapp'      => array( __( 'WhatsApp', 'lusi-permute' ), 'whatsapp' ),
			'lusi-permute-email'         => array( __( 'Email', 'lusi-permute' ), 'email' ),
			'lusi-permute-privacy'       => array( __( 'Privacy e sicurezza', 'lusi-permute' ), 'privacy' ),
		);
		foreach ( $settings_pages as $slug => $data ) {
			add_submenu_page( 'lusi-permute', $data[0], $data[0], 'manage_lusi_permutes_settings', $slug, function() use ( $data ) { $this->settings( $data[1] ); } );
		}
		add_submenu_page( 'lusi-permute', __( 'Strumenti', 'lusi-permute' ), __( 'Strumenti', 'lusi-permute' ), 'manage_lusi_permutes_settings', 'lusi-permute-tools', array( $this, 'tools' ) );
		add_submenu_page( 'lusi-permute', __( 'Stato sistema', 'lusi-permute' ), __( 'Stato sistema', 'lusi-permute' ), 'manage_lusi_permutes_settings', 'lusi-permute-system', array( $this, 'system' ) );
		add_submenu_page( null, __( 'Dettaglio richiesta', 'lusi-permute' ), __( 'Dettaglio richiesta', 'lusi-permute' ), 'view_lusi_permutes', 'lusi-permute-request', array( $this, 'request_detail' ) );
	}

	public function assets( $hook ) {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 0 !== strpos( $page, 'lusi-permute' ) ) {
			return;
		}
		wp_enqueue_style( 'lusi-permute-admin', LUSI_PERMUTE_URL . 'admin/css/lusi-permute-admin.css', array(), LUSI_PERMUTE_VERSION );
		wp_enqueue_script( 'lusi-permute-admin', LUSI_PERMUTE_URL . 'admin/js/lusi-permute-admin.js', array(), LUSI_PERMUTE_VERSION, true );
		wp_localize_script( 'lusi-permute-admin', 'lusiPermuteAdmin', array( 'confirmDelete' => __( 'Confermi l’eliminazione? Questa azione non può essere annullata.', 'lusi-permute' ), 'copied' => __( 'Shortcode copiato.', 'lusi-permute' ) ) );
	}

	private function header( $title, $description = '' ) {
		$this->notice();
		echo '<div class="wrap lusi-perm-admin"><header class="lusi-perm-admin__title"><div><p class="lusi-perm-admin__eyebrow">Lusi Permute</p><h1>' . esc_html( $title ) . '</h1>';
		if ( $description ) {
			echo '<p>' . esc_html( $description ) . '</p>';
		}
		echo '</div><span class="lusi-perm-version">v' . esc_html( LUSI_PERMUTE_VERSION ) . '</span></header>';
	}

	private function footer() {
		echo '</div>';
	}

	private function notice() {
		if ( empty( $_GET['lusi_notice'] ) ) {
			return;
		}
		$type = isset( $_GET['lusi_type'] ) && 'error' === $_GET['lusi_type'] ? 'error' : 'success';
		echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['lusi_notice'] ) ) ) . '</p></div>';
	}

	public function dashboard() {
		global $wpdb;
		$t = Database::tables();
		$this->header( __( 'Dashboard', 'lusi-permute' ), __( 'Una vista rapida sulle richieste e sulle attività commerciali.', 'lusi-permute' ) );
		$month_start = wp_date( 'Y-m-01 00:00:00' );
		$stats = array(
			array( __( 'Nuove', 'lusi-permute' ), Database::count( "status = 'new'" ), 'blue' ),
			array( __( 'Questo mese', 'lusi-permute' ), (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['requests']} WHERE created_at >= %s", $month_start ) ), 'violet' ),
			array( __( 'In valutazione', 'lusi-permute' ), Database::count( "status IN ('evaluating','evaluation_ready')" ), 'amber' ),
			array( __( 'Accettate', 'lusi-permute' ), Database::count( "status = 'accepted'" ), 'green' ),
			array( __( 'Da contattare', 'lusi-permute' ), Database::count( "status = 'to_contact'" ), 'red' ),
		);
		echo '<div class="lusi-perm-metrics">';
		foreach ( $stats as $stat ) {
			echo '<div class="lusi-perm-metric lusi-perm-metric--' . esc_attr( $stat[2] ) . '"><span></span><small>' . esc_html( $stat[0] ) . '</small><strong>' . esc_html( number_format_i18n( $stat[1] ) ) . '</strong></div>';
		}
		echo '</div>';

		$latest = $wpdb->get_results( "SELECT * FROM {$t['requests']} ORDER BY created_at DESC LIMIT 8", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$period = $wpdb->get_results( "SELECT DATE(created_at) day, COUNT(*) total FROM {$t['requests']} WHERE created_at >= DATE_SUB(NOW(), INTERVAL 13 DAY) GROUP BY DATE(created_at) ORDER BY day", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$max = max( array_merge( array( 1 ), wp_list_pluck( $period, 'total' ) ) );
		echo '<div class="lusi-perm-admin-grid"><section class="lusi-perm-panel lusi-perm-panel--wide"><div class="lusi-perm-panel__head"><h2>' . esc_html__( 'Andamento ultimi 14 giorni', 'lusi-permute' ) . '</h2></div><div class="lusi-perm-chart" aria-label="' . esc_attr__( 'Grafico richieste per giorno', 'lusi-permute' ) . '">';
		if ( $period ) {
			foreach ( $period as $day ) {
				$height = max( 8, round( ( $day['total'] / $max ) * 100 ) );
				echo '<div title="' . esc_attr( mysql2date( 'd/m', $day['day'] ) . ': ' . $day['total'] ) . '"><span style="height:' . esc_attr( $height ) . '%"></span><small>' . esc_html( mysql2date( 'd/m', $day['day'] ) ) . '</small></div>';
			}
		} else {
			echo '<p class="lusi-perm-empty-inline">' . esc_html__( 'Il grafico apparirà dopo le prime richieste.', 'lusi-permute' ) . '</p>';
		}
		echo '</div></section><section class="lusi-perm-panel"><div class="lusi-perm-panel__head"><h2>' . esc_html__( 'Stato configurazione', 'lusi-permute' ) . '</h2></div><ul class="lusi-perm-health"><li><span class="' . ( lusi_perm_setting( 'email_enabled' ) ? 'ok' : 'off' ) . '"></span>Email <b>' . ( lusi_perm_setting( 'email_enabled' ) ? esc_html__( 'Attiva', 'lusi-permute' ) : esc_html__( 'Disattiva', 'lusi-permute' ) ) . '</b></li><li><span class="' . ( lusi_perm_setting( 'whatsapp_enabled' ) ? 'ok' : 'off' ) . '"></span>WhatsApp <b>' . ( lusi_perm_setting( 'whatsapp_enabled' ) ? esc_html__( 'Attivo', 'lusi-permute' ) : esc_html__( 'Disattivo', 'lusi-permute' ) ) . '</b></li><li><span class="ok"></span>Database <b>' . esc_html( get_option( 'lusi_perm_db_version', '—' ) ) . '</b></li></ul></section></div>';

		echo '<section class="lusi-perm-panel"><div class="lusi-perm-panel__head"><h2>' . esc_html__( 'Ultime richieste', 'lusi-permute' ) . '</h2><a href="' . esc_url( admin_url( 'admin.php?page=lusi-permute-requests' ) ) . '">' . esc_html__( 'Vedi tutte', 'lusi-permute' ) . '</a></div>';
		if ( ! $latest ) {
			$this->empty_state();
		} else {
			$this->requests_table( $latest, false );
		}
		echo '</section>';
		$this->footer();
	}

	private function empty_state() {
		echo '<div class="lusi-perm-empty"><div class="lusi-perm-empty__icon">↗</div><h3>' . esc_html__( 'Nessuna richiesta di permuta ricevuta', 'lusi-permute' ) . '</h3><p>' . esc_html__( 'Inserisci il modulo nel sito tramite shortcode e inizia a raccogliere richieste dai clienti.', 'lusi-permute' ) . '</p><div class="lusi-perm-shortcode"><code>[lusi_permuta]</code><button type="button" data-copy="[lusi_permuta]">' . esc_html__( 'Copia', 'lusi-permute' ) . '</button></div><p><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=lusi-permute-settings' ) ) . '">' . esc_html__( 'Configura il plugin', 'lusi-permute' ) . '</a> <a class="button" href="https://github.com/frattomella/lusi-permute#shortcode" target="_blank" rel="noopener">' . esc_html__( 'Documentazione', 'lusi-permute' ) . '</a></p></div>';
	}

	public function requests() {
		global $wpdb;
		$t = Database::tables();
		$this->header( __( 'Richieste', 'lusi-permute' ), __( 'Cerca, filtra e gestisci tutte le pratiche ricevute.', 'lusi-permute' ) );
		$page = max( 1, absint( $_GET['paged'] ?? 1 ) );
		$per_page = 20;
		$where = array( '1=1' );
		$args = array();
		$status = sanitize_key( wp_unslash( $_GET['status'] ?? '' ) );
		$type = sanitize_key( wp_unslash( $_GET['request_type'] ?? '' ) );
		$search = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
		if ( $status ) { $where[] = 'status = %s'; $args[] = $status; }
		if ( $type ) { $where[] = 'request_type = %s'; $args[] = $type; }
		if ( $search ) { $like = '%' . $wpdb->esc_like( $search ) . '%'; $where[] = '(request_code LIKE %s OR customer_name LIKE %s OR customer_surname LIKE %s OR customer_email LIKE %s OR customer_phone LIKE %s OR vehicle_brand LIKE %s OR vehicle_model LIKE %s)'; array_push( $args, $like, $like, $like, $like, $like, $like, $like ); }
		$where_sql = implode( ' AND ', $where );
		$order_by = sanitize_key( wp_unslash( $_GET['orderby'] ?? 'created_at' ) );
		$order_by = in_array( $order_by, array( 'created_at', 'request_code', 'customer_name', 'vehicle_brand', 'registration_year', 'mileage', 'status' ), true ) ? $order_by : 'created_at';
		$order = 'asc' === strtolower( sanitize_text_field( wp_unslash( $_GET['order'] ?? 'desc' ) ) ) ? 'ASC' : 'DESC';
		$count_sql = "SELECT COUNT(*) FROM {$t['requests']} WHERE {$where_sql}";
		$total = (int) ( $args ? $wpdb->get_var( $wpdb->prepare( $count_sql, $args ) ) : $wpdb->get_var( $count_sql ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$query_args = array_merge( $args, array( $per_page, ( $page - 1 ) * $per_page ) );
		$sql = "SELECT * FROM {$t['requests']} WHERE {$where_sql} ORDER BY {$order_by} {$order} LIMIT %d OFFSET %d";
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $query_args ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		echo '<section class="lusi-perm-panel"><form class="lusi-perm-filters" method="get"><input type="hidden" name="page" value="lusi-permute-requests"><label><span class="screen-reader-text">' . esc_html__( 'Cerca', 'lusi-permute' ) . '</span><input type="search" name="s" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'Cerca cliente, veicolo o codice…', 'lusi-permute' ) . '"></label><select name="status"><option value="">' . esc_html__( 'Tutti gli stati', 'lusi-permute' ) . '</option>';
		foreach ( lusi_perm_statuses() as $key => $data ) { echo '<option value="' . esc_attr( $key ) . '" ' . selected( $status, $key, false ) . '>' . esc_html( $data['label'] ) . '</option>'; }
		echo '</select><select name="request_type"><option value="">' . esc_html__( 'Tutti i tipi', 'lusi-permute' ) . '</option><option value="trade" ' . selected( $type, 'trade', false ) . '>' . esc_html__( 'Permuta', 'lusi-permute' ) . '</option><option value="sell" ' . selected( $type, 'sell', false ) . '>' . esc_html__( 'Vendita', 'lusi-permute' ) . '</option><option value="valuation" ' . selected( $type, 'valuation', false ) . '>' . esc_html__( 'Valutazione', 'lusi-permute' ) . '</option></select><button class="button button-primary">' . esc_html__( 'Filtra', 'lusi-permute' ) . '</button><a class="button" href="' . esc_url( admin_url( 'admin-post.php?action=lusi_perm_export_csv&_wpnonce=' . wp_create_nonce( 'lusi_perm_export' ) ) ) . '">' . esc_html__( 'Esporta CSV', 'lusi-permute' ) . '</a></form>';
		if ( $rows ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="lusi_perm_bulk">'; wp_nonce_field( 'lusi_perm_bulk' );
			echo '<div class="lusi-perm-bulk"><select name="bulk_action" required><option value="">' . esc_html__( 'Azioni massive', 'lusi-permute' ) . '</option><option value="archive">' . esc_html__( 'Archivia', 'lusi-permute' ) . '</option><option value="delete">' . esc_html__( 'Elimina definitivamente', 'lusi-permute' ) . '</option>';
			foreach ( lusi_perm_statuses() as $key => $data ) { if ( ! empty( $data['active'] ) ) { echo '<option value="status:' . esc_attr( $key ) . '">' . esc_html( sprintf( __( 'Imposta stato: %s', 'lusi-permute' ), $data['label'] ) ) . '</option>'; } }
			echo '</select><button class="button" data-confirm="' . esc_attr__( 'Applicare l’azione alle richieste selezionate?', 'lusi-permute' ) . '">' . esc_html__( 'Applica', 'lusi-permute' ) . '</button></div>';
			$this->requests_table( $rows, true );
			echo '</form>';
		} else { $this->empty_state(); }
		$pages = (int) ceil( $total / $per_page );
		if ( $pages > 1 ) {
			echo '<div class="lusi-perm-pagination">' . wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $page, 'total' => $pages, 'type' => 'list' ) ) ) . '</div>';
		}
		echo '</section>';
		$this->footer();
	}

	private function requests_table( $rows, $full = true ) {
		echo '<div class="lusi-perm-table-wrap"><table class="lusi-perm-table"><thead><tr>' . ( $full ? '<th class="check-column"><input type="checkbox" data-select-all aria-label="' . esc_attr__( 'Seleziona tutte', 'lusi-permute' ) . '"></th>' : '' ) . '<th>' . esc_html__( 'Richiesta', 'lusi-permute' ) . '</th><th>' . esc_html__( 'Cliente', 'lusi-permute' ) . '</th><th>' . esc_html__( 'Veicolo', 'lusi-permute' ) . '</th><th>' . esc_html__( 'Anno / Km', 'lusi-permute' ) . '</th><th>' . esc_html__( 'Tipo', 'lusi-permute' ) . '</th><th>' . esc_html__( 'Stato', 'lusi-permute' ) . '</th>' . ( $full ? '<th>' . esc_html__( 'Azioni', 'lusi-permute' ) . '</th>' : '' ) . '</tr></thead><tbody>';
		$statuses = lusi_perm_statuses();
		foreach ( $rows as $row ) {
			$url = admin_url( 'admin.php?page=lusi-permute-request&id=' . absint( $row['id'] ) );
			$status = $statuses[ $row['status'] ] ?? array( 'label' => $row['status'], 'color' => '#64748b' );
			$wa = WhatsApp::link( $row, 'admin' );
			echo '<tr>' . ( $full ? '<td class="check-column" data-label="' . esc_attr__( 'Seleziona', 'lusi-permute' ) . '"><input type="checkbox" name="request_ids[]" value="' . esc_attr( $row['id'] ) . '"></td>' : '' ) . '<td data-label="' . esc_attr__( 'Richiesta', 'lusi-permute' ) . '"><a class="lusi-perm-code" href="' . esc_url( $url ) . '">' . esc_html( $row['request_code'] ) . '</a><small>' . esc_html( mysql2date( 'd/m/Y H:i', $row['created_at'] ) ) . '</small></td><td data-label="' . esc_attr__( 'Cliente', 'lusi-permute' ) . '"><strong>' . esc_html( trim( $row['customer_name'] . ' ' . $row['customer_surname'] ) ) . '</strong><small><a href="tel:' . esc_attr( preg_replace( '/\s+/', '', $row['customer_phone'] ) ) . '">' . esc_html( $row['customer_phone'] ) . '</a></small></td><td data-label="' . esc_attr__( 'Veicolo', 'lusi-permute' ) . '"><strong>' . esc_html( $row['vehicle_brand'] . ' ' . $row['vehicle_model'] ) . '</strong></td><td data-label="' . esc_attr__( 'Anno / Km', 'lusi-permute' ) . '">' . esc_html( $row['registration_year'] ) . '<small>' . esc_html( number_format_i18n( $row['mileage'] ) . ' km' ) . '</small></td><td data-label="' . esc_attr__( 'Tipo', 'lusi-permute' ) . '">' . esc_html( lusi_perm_format_request_type( $row['request_type'] ) ) . '</td><td data-label="' . esc_attr__( 'Stato', 'lusi-permute' ) . '"><span class="lusi-perm-badge" style="--badge:' . esc_attr( $status['color'] ) . '">' . esc_html( $status['label'] ) . '</span></td>';
			if ( $full ) { echo '<td data-label="' . esc_attr__( 'Azioni', 'lusi-permute' ) . '"><div class="lusi-perm-row-actions"><a class="button button-small" href="' . esc_url( $url ) . '">' . esc_html__( 'Apri', 'lusi-permute' ) . '</a>' . ( $wa ? '<a class="button button-small" href="' . esc_url( $wa ) . '" target="_blank" rel="noopener">WA</a>' : '' ) . '<a class="button button-small" href="mailto:' . esc_attr( $row['customer_email'] ) . '">Email</a></div></td>'; }
			echo '</tr>';
		}
		echo '</tbody></table></div>';
	}

	public function new_request() {
		$this->header( __( 'Nuova richiesta', 'lusi-permute' ), __( 'Inserisci una pratica dalla dashboard usando lo stesso flusso guidato del cliente.', 'lusi-permute' ) );
		echo '<div class="lusi-perm-admin-frontend">' . do_shortcode( '[lusi_permuta titolo="Nuova richiesta da dashboard"]' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$this->footer();
	}

	public function request_detail() {
		$id = absint( $_GET['id'] ?? 0 );
		$request = Database::get_request( $id );
		if ( ! $request ) { wp_die( esc_html__( 'Richiesta non trovata.', 'lusi-permute' ) ); }
		$meta = $request['meta'];
		$attachments = Database::get_attachments( $id );
		$notes = Database::get_notes( $id );
		$activities = Database::get_activities( $id );
		$notifications = Database::get_notifications( $id );
		$this->header( $request['request_code'], trim( $request['vehicle_brand'] . ' ' . $request['vehicle_model'] ) );
		$wa = WhatsApp::link( $request, 'admin' );
		echo '<div class="lusi-perm-request-head"><div><span class="lusi-perm-badge">' . esc_html( lusi_perm_status_label( $request['status'] ) ) . '</span><strong>' . esc_html( $request['customer_name'] . ' ' . $request['customer_surname'] ) . '</strong><a href="tel:' . esc_attr( $request['customer_phone'] ) . '">' . esc_html( $request['customer_phone'] ) . '</a><a href="mailto:' . esc_attr( $request['customer_email'] ) . '">' . esc_html( $request['customer_email'] ) . '</a></div><div class="lusi-perm-request-head__actions">' . ( $wa ? '<a class="button" href="' . esc_url( $wa ) . '" target="_blank" rel="noopener">WhatsApp</a>' : '' ) . '<a class="button" href="mailto:' . esc_attr( $request['customer_email'] ) . '">Email</a><a class="button" href="' . esc_url( PDF_Generator::signed_url( $request ) ) . '">' . esc_html__( 'PDF', 'lusi-permute' ) . '</a><button class="button" type="button" onclick="window.print()">' . esc_html__( 'Stampa', 'lusi-permute' ) . '</button></div></div>';
		$tabs = array( 'summary' => __( 'Riepilogo', 'lusi-permute' ), 'customer' => __( 'Cliente', 'lusi-permute' ), 'vehicle' => __( 'Veicolo', 'lusi-permute' ), 'conditions' => __( 'Condizioni', 'lusi-permute' ), 'photos' => __( 'Foto e documenti', 'lusi-permute' ), 'commercial' => __( 'Richiesta commerciale', 'lusi-permute' ), 'evaluation' => __( 'Valutazione', 'lusi-permute' ), 'communications' => __( 'Comunicazioni', 'lusi-permute' ), 'activity' => __( 'Attività', 'lusi-permute' ), 'notes' => __( 'Note interne', 'lusi-permute' ) );
		echo '<nav class="lusi-perm-tabs" aria-label="' . esc_attr__( 'Sezioni richiesta', 'lusi-permute' ) . '">'; foreach ( $tabs as $key => $label ) { echo '<button type="button" data-admin-tab="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</button>'; } echo '</nav>';
		echo '<div class="lusi-perm-detail-grid"><main>';
		$this->detail_panel( 'summary', __( 'Riepilogo pratica', 'lusi-permute' ), array( __( 'Codice', 'lusi-permute' ) => $request['request_code'], __( 'Data', 'lusi-permute' ) => mysql2date( 'd/m/Y H:i', $request['created_at'] ), __( 'Stato', 'lusi-permute' ) => lusi_perm_status_label( $request['status'] ), __( 'Veicolo', 'lusi-permute' ) => $request['vehicle_brand'] . ' ' . $request['vehicle_model'], __( 'Richiesta', 'lusi-permute' ) => lusi_perm_format_request_type( $request['request_type'] ) ), true );
		$this->detail_panel( 'customer', __( 'Dati cliente', 'lusi-permute' ), array( __( 'Nome', 'lusi-permute' ) => $request['customer_name'] . ' ' . $request['customer_surname'], __( 'Email', 'lusi-permute' ) => $request['customer_email'], __( 'Telefono', 'lusi-permute' ) => $request['customer_phone'], __( 'Contatto preferito', 'lusi-permute' ) => $request['preferred_contact'], __( 'Comune', 'lusi-permute' ) => $meta['city'] ?? '', __( 'Provincia', 'lusi-permute' ) => $meta['province'] ?? '', __( 'Fascia oraria', 'lusi-permute' ) => $meta['preferred_time'] ?? '' ) );
		$this->detail_panel( 'vehicle', __( 'Dati veicolo', 'lusi-permute' ), array( __( 'Marca', 'lusi-permute' ) => $request['vehicle_brand'], __( 'Modello', 'lusi-permute' ) => $request['vehicle_model'], __( 'Anno', 'lusi-permute' ) => $request['registration_year'], __( 'Mese', 'lusi-permute' ) => $request['registration_month'], __( 'Chilometri', 'lusi-permute' ) => number_format_i18n( $request['mileage'] ) . ' km', __( 'Alimentazione', 'lusi-permute' ) => $request['fuel_type'], __( 'Cambio', 'lusi-permute' ) => $request['transmission'], __( 'Targa', 'lusi-permute' ) => $request['license_plate'], __( 'Allestimento', 'lusi-permute' ) => $meta['trim'] ?? '', __( 'Colore', 'lusi-permute' ) => $meta['color'] ?? '', __( 'Telaio', 'lusi-permute' ) => $meta['vin'] ?? '' ) );
		$this->detail_panel( 'conditions', __( 'Condizioni del veicolo', 'lusi-permute' ), array( __( 'Marciante', 'lusi-permute' ) => $meta['running'] ?? '', __( 'Carrozzeria', 'lusi-permute' ) => $meta['body_condition'] ?? '', __( 'Interni', 'lusi-permute' ) => $meta['interior_condition'] ?? '', __( 'Incidenti', 'lusi-permute' ) => $meta['accidents'] ?? '', __( 'Descrizione incidente', 'lusi-permute' ) => $meta['accident_description'] ?? '', __( 'Danni visibili', 'lusi-permute' ) => $meta['visible_damage'] ?? '', __( 'Problemi meccanici', 'lusi-permute' ) => $meta['mechanical_issues'] ?? '' ) );
		echo '<section class="lusi-perm-panel lusi-perm-tab-panel" data-admin-panel="photos" hidden><div class="lusi-perm-panel__head"><h2>' . esc_html__( 'Foto e documenti', 'lusi-permute' ) . '</h2><span>' . esc_html( count( $attachments ) ) . '</span></div><div class="lusi-perm-gallery">';
		if ( $attachments ) { foreach ( $attachments as $file ) { if ( 0 === strpos( $file['mime_type'], 'image/' ) ) { echo '<a href="' . esc_url( $file['file_url'] ) . '" target="_blank" rel="noopener"><img src="' . esc_url( $file['file_url'] ) . '" alt="' . esc_attr( $file['slot'] ) . '" loading="lazy"><span>' . esc_html( $file['slot'] ) . '</span></a>'; } else { echo '<a class="lusi-perm-document" href="' . esc_url( $file['file_url'] ) . '" target="_blank" rel="noopener"><b>PDF</b><span>' . esc_html( $file['file_name'] ) . '</span></a>'; } } } else { echo '<p>' . esc_html__( 'Nessun allegato.', 'lusi-permute' ) . '</p>'; }
		echo '</div></section>';
		$this->detail_panel( 'commercial', __( 'Richiesta commerciale', 'lusi-permute' ), array( __( 'Tipo', 'lusi-permute' ) => lusi_perm_format_request_type( $request['request_type'] ), __( 'Valore desiderato', 'lusi-permute' ) => $request['desired_value'] ? number_format_i18n( $request['desired_value'], 2 ) . ' €' : '', __( 'Veicolo di interesse', 'lusi-permute' ) => $request['interested_vehicle_id'], __( 'Budget', 'lusi-permute' ) => $meta['budget'] ?? '', __( 'Tempistica', 'lusi-permute' ) => $meta['timing'] ?? '', __( 'Note', 'lusi-permute' ) => $meta['commercial_notes'] ?? '' ) );
		$this->evaluation_panel( $request );
		echo '<section class="lusi-perm-panel lusi-perm-tab-panel" data-admin-panel="communications" hidden><div class="lusi-perm-panel__head"><h2>' . esc_html__( 'Comunicazioni', 'lusi-permute' ) . '</h2></div><div class="lusi-perm-quick-actions">' . ( $wa ? '<a class="button button-primary" href="' . esc_url( $wa ) . '" target="_blank" rel="noopener">' . esc_html__( 'Apri WhatsApp', 'lusi-permute' ) . '</a>' : '' ) . '<a class="button" href="mailto:' . esc_attr( $request['customer_email'] ) . '">' . esc_html__( 'Scrivi email', 'lusi-permute' ) . '</a><a class="button" href="tel:' . esc_attr( $request['customer_phone'] ) . '">' . esc_html__( 'Chiama', 'lusi-permute' ) . '</a></div></section>';
		echo '<section class="lusi-perm-panel lusi-perm-tab-panel" data-admin-panel="activity" hidden><div class="lusi-perm-panel__head"><h2>' . esc_html__( 'Cronologia attività', 'lusi-permute' ) . '</h2></div><ol class="lusi-perm-timeline">'; foreach ( $activities as $activity ) { echo '<li><span></span><div><strong>' . esc_html( $activity['description'] ) . '</strong><small>' . esc_html( mysql2date( 'd/m/Y H:i', $activity['created_at'] ) ) . '</small></div></li>'; } echo '</ol></section>';
		$this->notes_panel( $request, $notes );
		echo '</main><aside>';
		$this->request_update_form( $request );
		$this->notification_card( $request, $notifications );
		echo '</aside></div>';
		$this->footer();
	}

	private function detail_panel( $key, $title, $items, $visible = false ) {
		echo '<section class="lusi-perm-panel lusi-perm-tab-panel" data-admin-panel="' . esc_attr( $key ) . '" ' . ( $visible ? '' : 'hidden' ) . '><div class="lusi-perm-panel__head"><h2>' . esc_html( $title ) . '</h2></div><dl class="lusi-perm-detail-list">';
		foreach ( $items as $label => $value ) { if ( '' === (string) $value || null === $value ) { continue; } echo '<dt>' . esc_html( $label ) . '</dt><dd>' . nl2br( esc_html( (string) $value ) ) . '</dd>'; }
		echo '</dl></section>';
	}

	private function evaluation_panel( $request ) {
		if ( ! current_user_can( 'view_lusi_permutes_evaluation' ) ) { return; }
		$m = $request['meta'];
		echo '<section class="lusi-perm-panel lusi-perm-tab-panel" data-admin-panel="evaluation" hidden><div class="lusi-perm-panel__head"><h2>' . esc_html__( 'Valutazione interna', 'lusi-permute' ) . '</h2></div><div class="lusi-perm-settings-grid">';
		foreach ( array( 'estimated_value' => __( 'Valore stimato', 'lusi-permute' ), 'minimum_value' => __( 'Valore minimo', 'lusi-permute' ), 'maximum_value' => __( 'Valore massimo', 'lusi-permute' ), 'repair_costs' => __( 'Costi ripristino', 'lusi-permute' ), 'mechanical_costs' => __( 'Costi meccanici', 'lusi-permute' ), 'bodywork_costs' => __( 'Costi carrozzeria', 'lusi-permute' ), 'tyre_costs' => __( 'Costi pneumatici', 'lusi-permute' ), 'trade_in_value' => __( 'Valore di ritiro', 'lusi-permute' ), 'resale_value' => __( 'Valore rivendita', 'lusi-permute' ), 'expected_margin' => __( 'Margine previsto', 'lusi-permute' ), 'customer_offer' => __( 'Proposta al cliente', 'lusi-permute' ), 'offer_valid_until' => __( 'Validità proposta', 'lusi-permute' ) ) as $key => $label ) { echo '<div class="lusi-perm-read-field"><small>' . esc_html( $label ) . '</small><strong>' . esc_html( $m[ $key ] ?? '—' ) . '</strong></div>'; }
		echo '</div><p class="description">' . esc_html__( 'Le note e i valori interni non vengono inclusi nella ricevuta cliente.', 'lusi-permute' ) . '</p></section>';
	}

	private function notes_panel( $request, $notes ) {
		if ( ! current_user_can( 'view_lusi_permutes_notes' ) ) { return; }
		echo '<section class="lusi-perm-panel lusi-perm-tab-panel" data-admin-panel="notes" hidden><div class="lusi-perm-panel__head"><h2>' . esc_html__( 'Note interne', 'lusi-permute' ) . '</h2></div><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="lusi-perm-note-form"><input type="hidden" name="action" value="lusi_perm_add_note"><input type="hidden" name="request_id" value="' . esc_attr( $request['id'] ) . '">'; wp_nonce_field( 'lusi_perm_note_' . $request['id'] ); echo '<textarea name="note" rows="3" required placeholder="' . esc_attr__( 'Aggiungi una nota visibile soltanto agli operatori…', 'lusi-permute' ) . '"></textarea><select name="priority"><option value="normal">' . esc_html__( 'Normale', 'lusi-permute' ) . '</option><option value="high">' . esc_html__( 'Alta', 'lusi-permute' ) . '</option></select><button class="button button-primary">' . esc_html__( 'Aggiungi nota', 'lusi-permute' ) . '</button></form><div class="lusi-perm-notes">';
		foreach ( $notes as $note ) { $user = get_userdata( $note['user_id'] ); echo '<article><p>' . nl2br( esc_html( $note['note'] ) ) . '</p><small>' . esc_html( $user ? $user->display_name : __( 'Utente', 'lusi-permute' ) ) . ' · ' . esc_html( mysql2date( 'd/m/Y H:i', $note['created_at'] ) ) . ' · ' . esc_html( $note['priority'] ) . '</small></article>'; }
		echo '</div></section>';
	}

	private function request_update_form( $request ) {
		if ( ! current_user_can( 'edit_lusi_permutes' ) ) { return; }
		$m = $request['meta'];
		echo '<form class="lusi-perm-panel lusi-perm-side-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><h2>' . esc_html__( 'Gestione pratica', 'lusi-permute' ) . '</h2><input type="hidden" name="action" value="lusi_perm_update_request"><input type="hidden" name="request_id" value="' . esc_attr( $request['id'] ) . '">'; wp_nonce_field( 'lusi_perm_update_' . $request['id'] );
		echo '<label><span>' . esc_html__( 'Stato', 'lusi-permute' ) . '</span><select name="status">'; foreach ( lusi_perm_statuses() as $key => $data ) { echo '<option value="' . esc_attr( $key ) . '" ' . selected( $request['status'], $key, false ) . '>' . esc_html( $data['label'] ) . '</option>'; } echo '</select></label><label><span>' . esc_html__( 'Assegnatario', 'lusi-permute' ) . '</span><select name="assigned_user_id"><option value="0">' . esc_html__( 'Non assegnata', 'lusi-permute' ) . '</option>'; foreach ( get_users( array( 'capability' => 'edit_lusi_permutes' ) ) as $user ) { echo '<option value="' . esc_attr( $user->ID ) . '" ' . selected( $request['assigned_user_id'], $user->ID, false ) . '>' . esc_html( $user->display_name ) . '</option>'; } echo '</select></label><label class="lusi-perm-checkbox"><input type="checkbox" name="keep_data" value="1" ' . checked( $request['keep_data'], 1, false ) . '><span>' . esc_html__( 'Escludi dalla cancellazione automatica', 'lusi-permute' ) . '</span></label>';
		if ( current_user_can( 'view_lusi_permutes_evaluation' ) ) {
			foreach ( array( 'estimated_value' => __( 'Valore stimato', 'lusi-permute' ), 'minimum_value' => __( 'Valore minimo', 'lusi-permute' ), 'maximum_value' => __( 'Valore massimo', 'lusi-permute' ), 'repair_costs' => __( 'Costi ripristino', 'lusi-permute' ), 'mechanical_costs' => __( 'Costi meccanici', 'lusi-permute' ), 'bodywork_costs' => __( 'Costi carrozzeria', 'lusi-permute' ), 'tyre_costs' => __( 'Costi pneumatici', 'lusi-permute' ), 'trade_in_value' => __( 'Valore di ritiro', 'lusi-permute' ), 'resale_value' => __( 'Valore rivendita', 'lusi-permute' ), 'customer_offer' => __( 'Proposta al cliente', 'lusi-permute' ) ) as $key => $label ) { echo '<label><span>' . esc_html( $label ) . '</span><input type="number" step="0.01" min="0" name="evaluation[' . esc_attr( $key ) . ']" value="' . esc_attr( $m[ $key ] ?? '' ) . '"></label>'; }
			echo '<label><span>' . esc_html__( 'Validità proposta', 'lusi-permute' ) . '</span><input type="date" name="evaluation[offer_valid_until]" value="' . esc_attr( $m['offer_valid_until'] ?? '' ) . '"></label><label><span>' . esc_html__( 'Note valutazione', 'lusi-permute' ) . '</span><textarea name="evaluation[evaluation_notes]" rows="4">' . esc_textarea( $m['evaluation_notes'] ?? '' ) . '</textarea></label>';
		}
		echo '<button class="button button-primary button-hero">' . esc_html__( 'Salva modifiche', 'lusi-permute' ) . '</button></form>';
	}

	private function notification_card( $request, $notifications ) {
		$labels = array(
			'admin_email'      => __( 'Email concessionario', 'lusi-permute' ),
			'customer_email'   => __( 'Email cliente', 'lusi-permute' ),
			'dealer_whatsapp'  => __( 'WhatsApp concessionario', 'lusi-permute' ),
			'customer_whatsapp'=> __( 'WhatsApp cliente', 'lusi-permute' ),
		);
		$states = array(
			'not_planned'      => __( 'Non prevista', 'lusi-permute' ),
			'pending'          => __( 'In attesa', 'lusi-permute' ),
			'processed'        => __( 'Inviata a WordPress/provider', 'lusi-permute' ),
			'error'            => __( 'Errore', 'lusi-permute' ),
			'retry_scheduled'  => __( 'Retry programmato', 'lusi-permute' ),
			'to_verify'        => __( 'Da verificare', 'lusi-permute' ),
			'link_available'   => __( 'Link disponibile', 'lusi-permute' ),
		);
		$by_type = array();
		foreach ( $notifications as $notification ) {
			$by_type[ $notification['notification_type'] ] = $notification;
		}
		echo '<section class="lusi-perm-panel lusi-perm-notification-card"><h2>' . esc_html__( 'Notifiche', 'lusi-permute' ) . '</h2>';
		foreach ( $labels as $type => $label ) {
			$item = $by_type[ $type ] ?? array( 'status' => 'not_planned', 'attempts' => 0, 'recipient' => '', 'last_attempt_at' => '', 'error_message' => '' );
			echo '<div class="lusi-perm-notification-row"><strong>' . esc_html( $label ) . '</strong><span class="lusi-perm-badge">' . esc_html( $states[ $item['status'] ] ?? $item['status'] ) . '</span><small>' . esc_html( sprintf( __( 'Tentativi: %d', 'lusi-permute' ), (int) $item['attempts'] ) ) . ( $item['last_attempt_at'] ? ' · ' . esc_html( mysql2date( 'd/m/Y H:i', $item['last_attempt_at'] ) ) : '' ) . '</small>';
			if ( $item['recipient'] ) {
				echo '<small>' . esc_html( $item['recipient'] ) . '</small>';
			}
			if ( $item['error_message'] ) {
				echo '<p class="description">' . esc_html( $item['error_message'] ) . '</p>';
			}
			if ( current_user_can( 'edit_lusi_permutes' ) && in_array( $type, array( 'admin_email', 'customer_email' ), true ) ) {
				$this->notification_action_form( $request['id'], $type, $type === 'admin_email' ? __( 'Reinvia email al concessionario', 'lusi-permute' ) : __( 'Reinvia email al cliente', 'lusi-permute' ) );
			}
			if ( 'dealer_whatsapp' === $type && 'api' === Notification_Settings::whatsapp_mode() && current_user_can( 'edit_lusi_permutes' ) ) {
				$this->notification_action_form( $request['id'], $type, __( 'Reinvia WhatsApp API', 'lusi-permute' ) );
			}
			if ( 'customer_whatsapp' === $type ) {
				$url = WhatsApp::link( $request, 'admin' );
				if ( $url ) {
					echo '<a class="button button-small" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html__( 'Apri WhatsApp verso il cliente', 'lusi-permute' ) . '</a>';
				}
			}
			echo '</div>';
		}
		if ( current_user_can( 'edit_lusi_permutes' ) ) {
			$this->notification_action_form( $request['id'], 'all', __( 'Reinvia tutte le notifiche', 'lusi-permute' ), true );
		}
		echo '</section>';
	}

	private function notification_action_form( $request_id, $type, $label, $confirm = false ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="lusi_perm_notification_action"><input type="hidden" name="request_id" value="' . esc_attr( $request_id ) . '"><input type="hidden" name="notification_type" value="' . esc_attr( $type ) . '">';
		wp_nonce_field( 'lusi_perm_notification_' . $request_id . '_' . $type );
		echo '<button class="button button-small"' . ( $confirm ? ' data-confirm="' . esc_attr__( 'Reinviare tutte le notifiche previste?', 'lusi-permute' ) . '"' : '' ) . '>' . esc_html( $label ) . '</button></form>';
	}

	public function settings( $section ) {
		$titles = array( 'general' => __( 'Impostazioni generali', 'lusi-permute' ), 'appearance' => __( 'Aspetto', 'lusi-permute' ), 'fields' => __( 'Campi modulo', 'lusi-permute' ), 'notifications' => __( 'Notifiche', 'lusi-permute' ), 'whatsapp' => __( 'WhatsApp', 'lusi-permute' ), 'email' => __( 'Email', 'lusi-permute' ), 'privacy' => __( 'Privacy e sicurezza', 'lusi-permute' ) );
		$this->header( $titles[ $section ], __( 'Le modifiche sono applicate a tutti i moduli pubblici.', 'lusi-permute' ) );
		$fields = $this->setting_fields( $section );
		$settings = lusi_perm_get_settings();
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="lusi-perm-panel lusi-perm-settings-form"><input type="hidden" name="action" value="lusi_perm_save_settings"><input type="hidden" name="section" value="' . esc_attr( $section ) . '">'; wp_nonce_field( 'lusi_perm_save_settings' ); echo '<div class="lusi-perm-settings-grid">';
		foreach ( $fields as $key => $field ) { $this->render_setting_field( $key, $field, $settings[ $key ] ?? '' ); }
		echo '</div>';
		if ( 'fields' === $section ) { $this->form_field_config(); }
		echo '<div class="lusi-perm-form-actions"><button class="button button-primary button-hero">' . esc_html__( 'Salva impostazioni', 'lusi-permute' ) . '</button></div></form>';
		if ( 'notifications' === $section ) { $this->notification_center(); }
		if ( 'email' === $section ) { $this->email_test_form(); }
		if ( 'whatsapp' === $section ) { $this->whatsapp_test_form(); }
		$this->footer();
	}

	private function setting_fields( $section ) {
		$fields = array(
			'general' => array(
				'dealer_name' => array( __( 'Nome concessionario', 'lusi-permute' ), 'text' ), 'dealer_email' => array( __( 'Email concessionario', 'lusi-permute' ), 'email' ), 'dealer_phone' => array( __( 'Telefono', 'lusi-permute' ), 'text' ), 'dealer_address' => array( __( 'Indirizzo', 'lusi-permute' ), 'text' ), 'return_url' => array( __( 'Pagina di ritorno', 'lusi-permute' ), 'url' ), 'retention_months' => array( __( 'Conservazione dati (mesi)', 'lusi-permute' ), 'number', array( 'min' => 1, 'max' => 120 ) ), 'uninstall_mode' => array( __( 'Alla disinstallazione', 'lusi-permute' ), 'select', array( 'keep' => __( 'Conserva dati', 'lusi-permute' ), 'settings' => __( 'Elimina impostazioni', 'lusi-permute' ), 'delete_all' => __( 'Elimina tutto', 'lusi-permute' ) ) ),
			),
			'appearance' => array(
				'primary_color' => array( __( 'Colore principale', 'lusi-permute' ), 'color' ), 'secondary_color' => array( __( 'Colore secondario', 'lusi-permute' ), 'color' ), 'success_color' => array( __( 'Colore successo', 'lusi-permute' ), 'color' ), 'error_color' => array( __( 'Colore errore', 'lusi-permute' ), 'color' ), 'border_radius' => array( __( 'Raggio bordi (px)', 'lusi-permute' ), 'number', array( 'min' => 4, 'max' => 36 ) ), 'form_width' => array( __( 'Larghezza modulo (px)', 'lusi-permute' ), 'number', array( 'min' => 560, 'max' => 1200 ) ), 'font_family' => array( __( 'Famiglia font', 'lusi-permute' ), 'select', array( 'system' => __( 'Sistema / Sans serif', 'lusi-permute' ), 'rounded' => __( 'Arrotondato', 'lusi-permute' ), 'serif' => __( 'Serif', 'lusi-permute' ) ) ), 'logo_url' => array( __( 'URL logo', 'lusi-permute' ), 'url' ), 'animations' => array( __( 'Animazioni', 'lusi-permute' ), 'checkbox' ), 'confetti' => array( __( 'Coriandoli al successo', 'lusi-permute' ), 'checkbox' ), 'intro_title' => array( __( 'Titolo iniziale', 'lusi-permute' ), 'text' ), 'intro_text' => array( __( 'Descrizione iniziale', 'lusi-permute' ), 'textarea' ), 'intro_button' => array( __( 'Testo pulsante iniziale', 'lusi-permute' ), 'text' ), 'success_title' => array( __( 'Titolo finale', 'lusi-permute' ), 'text' ), 'success_text' => array( __( 'Messaggio finale', 'lusi-permute' ), 'textarea' ), 'disclaimer' => array( __( 'Disclaimer valutazione', 'lusi-permute' ), 'textarea' ), 'custom_css' => array( __( 'CSS personalizzato (sole dichiarazioni)', 'lusi-permute' ), 'textarea' ),
			),
			'fields' => array(
				'plate_mode' => array( __( 'Targa', 'lusi-permute' ), 'select', array( 'required' => __( 'Obbligatoria', 'lusi-permute' ), 'optional' => __( 'Facoltativa', 'lusi-permute' ), 'hidden' => __( 'Nascosta', 'lusi-permute' ) ) ), 'accident_mode' => array( __( 'Incidenti importanti', 'lusi-permute' ), 'select', array( 'required' => __( 'Obbligatorio', 'lusi-permute' ), 'optional' => __( 'Facoltativo', 'lusi-permute' ), 'hidden' => __( 'Nascosto', 'lusi-permute' ) ) ), 'primary_photos_mode' => array( __( 'Foto principali', 'lusi-permute' ), 'select', array( 'required' => __( 'Obbligatorie', 'lusi-permute' ), 'recommended' => __( 'Consigliate', 'lusi-permute' ), 'optional' => __( 'Facoltative', 'lusi-permute' ) ) ), 'max_photos' => array( __( 'Numero massimo file', 'lusi-permute' ), 'number', array( 'min' => 1, 'max' => 30 ) ), 'max_file_size' => array( __( 'Dimensione massima file (MB)', 'lusi-permute' ), 'number', array( 'min' => 1, 'max' => 25 ) ), 'allowed_types' => array( __( 'Estensioni consentite', 'lusi-permute' ), 'text' ), 'closure_reasons' => array( __( 'Motivazioni di chiusura (una per riga)', 'lusi-permute' ), 'textarea' ),
			),
			'notifications' => array( 'email_enabled' => array( __( 'Abilita notifiche email', 'lusi-permute' ), 'checkbox' ), 'whatsapp_enabled' => array( __( 'Abilita WhatsApp', 'lusi-permute' ), 'checkbox' ), 'email_customer_copy' => array( __( 'Invia conferma al cliente', 'lusi-permute' ), 'checkbox' ), 'whatsapp_success_button' => array( __( 'Mostra WhatsApp dopo l’invio', 'lusi-permute' ), 'checkbox' ), 'notification_retries' => array( __( 'Ritenta automaticamente le notifiche fallite', 'lusi-permute' ), 'checkbox' ) ),
			'whatsapp' => array( 'whatsapp_enabled' => array( __( 'Abilita WhatsApp', 'lusi-permute' ), 'checkbox' ), 'whatsapp_mode' => array( __( 'Modalità', 'lusi-permute' ), 'select', array( 'link' => __( 'Link WhatsApp (richiede un clic)', 'lusi-permute' ), 'api' => __( 'WhatsApp Business API', 'lusi-permute' ) ) ), 'whatsapp_dealer_enabled' => array( __( 'Abilita notifiche al concessionario', 'lusi-permute' ), 'checkbox' ), 'whatsapp_dealer_auto' => array( __( 'Invia al ricevimento della nuova richiesta (solo API)', 'lusi-permute' ), 'checkbox' ), 'whatsapp_dealer_types' => array( __( 'Tipologie abilitate, separate da virgola (vuoto = tutte)', 'lusi-permute' ), 'text' ), 'whatsapp_number' => array( __( 'Numero concessionario con prefisso internazionale', 'lusi-permute' ), 'text' ), 'whatsapp_customer_text' => array( __( 'Testo cliente verso concessionario', 'lusi-permute' ), 'textarea' ), 'whatsapp_admin_text' => array( __( 'Testo operatore verso cliente', 'lusi-permute' ), 'textarea' ), 'whatsapp_dealer_text' => array( __( 'Testo notifica al concessionario', 'lusi-permute' ), 'textarea' ), 'whatsapp_success_button' => array( __( 'Mostra pulsante al termine', 'lusi-permute' ), 'checkbox' ), 'whatsapp_api_provider' => array( __( 'Provider API (usa “meta” per Cloud API)', 'lusi-permute' ), 'text' ), 'whatsapp_api_endpoint' => array( __( 'Endpoint API', 'lusi-permute' ), 'url' ), 'whatsapp_api_recipient' => array( __( 'Numero destinatario API', 'lusi-permute' ), 'text' ), 'whatsapp_phone_id' => array( __( 'Numero/Phone number ID mittente', 'lusi-permute' ), 'text' ), 'whatsapp_business_id' => array( __( 'Business account ID', 'lusi-permute' ), 'text' ), 'whatsapp_api_token' => array( __( 'Token API', 'lusi-permute' ), 'password' ), 'whatsapp_api_template' => array( __( 'Template approvato', 'lusi-permute' ), 'text' ), 'whatsapp_api_language' => array( __( 'Lingua template', 'lusi-permute' ), 'text' ), 'whatsapp_api_timeout' => array( __( 'Timeout API (secondi)', 'lusi-permute' ), 'number', array( 'min' => 5, 'max' => 30 ) ), 'whatsapp_webhook' => array( __( 'Webhook informativo', 'lusi-permute' ), 'url' ) ),
			'email' => array( 'email_enabled' => array( __( 'Abilita email', 'lusi-permute' ), 'checkbox' ), 'email_recipient' => array( __( 'Destinatario principale', 'lusi-permute' ), 'email' ), 'email_additional' => array( __( 'Destinatari aggiuntivi', 'lusi-permute' ), 'text' ), 'email_admin_fallback' => array( __( 'Usa email amministratore WordPress come fallback', 'lusi-permute' ), 'checkbox' ), 'email_cc' => array( 'CC', 'text' ), 'email_bcc' => array( 'BCC', 'text' ), 'email_from_name' => array( __( 'Nome mittente', 'lusi-permute' ), 'text' ), 'email_from_address' => array( __( 'Email mittente (deve appartenere al dominio del sito)', 'lusi-permute' ), 'email' ), 'email_reply_to' => array( 'Reply-To alternativo', 'email' ), 'email_reply_to_customer' => array( __( 'Usa il cliente come Reply-To nell’email concessionario', 'lusi-permute' ), 'checkbox' ), 'email_admin_subject' => array( __( 'Oggetto amministratore', 'lusi-permute' ), 'text' ), 'email_customer_subject' => array( __( 'Oggetto cliente', 'lusi-permute' ), 'text' ), 'email_admin_template' => array( __( 'Testo email amministratore', 'lusi-permute' ), 'textarea' ), 'email_customer_template' => array( __( 'Testo email cliente', 'lusi-permute' ), 'textarea' ), 'email_customer_copy' => array( __( 'Invia copia al cliente', 'lusi-permute' ), 'checkbox' ), 'email_attach_pdf' => array( __( 'Allega PDF', 'lusi-permute' ), 'checkbox' ), 'email_attach_photos' => array( __( 'Allega foto principali', 'lusi-permute' ), 'checkbox' ), 'email_max_photos' => array( __( 'Numero massimo foto allegate', 'lusi-permute' ), 'number', array( 'min' => 1, 'max' => 4 ) ) ),
			'privacy' => array( 'privacy_text' => array( __( 'Testo consenso privacy', 'lusi-permute' ), 'textarea' ), 'retention_months' => array( __( 'Conservazione dati (mesi)', 'lusi-permute' ), 'number', array( 'min' => 1, 'max' => 120 ) ), 'delete_after_retention' => array( __( 'Cancella automaticamente dopo la retention', 'lusi-permute' ), 'checkbox' ), 'captcha_enabled' => array( __( 'CAPTCHA opzionale (richiede integrazione)', 'lusi-permute' ), 'checkbox' ), 'declaration_enabled' => array( __( 'Richiedi dichiarazione correttezza dati', 'lusi-permute' ), 'checkbox' ), 'log_enabled' => array( __( 'Abilita log tecnico', 'lusi-permute' ), 'checkbox' ), 'github_token' => array( __( 'GitHub Token opzionale', 'lusi-permute' ), 'password' ), 'github_prereleases' => array( __( 'Consenti prerelease GitHub', 'lusi-permute' ), 'checkbox' ) ),
		);
		return $fields[ $section ] ?? array();
	}

	private function render_setting_field( $key, $field, $value ) {
		list( $label, $type ) = $field;
		$options = $field[2] ?? array();
		echo '<label class="lusi-perm-setting-field"><span>' . esc_html( $label ) . '</span>';
		if ( 'textarea' === $type ) { echo '<textarea name="settings[' . esc_attr( $key ) . ']" rows="4">' . esc_textarea( $value ) . '</textarea>'; }
		elseif ( 'select' === $type ) { echo '<select name="settings[' . esc_attr( $key ) . ']">'; foreach ( $options as $option => $option_label ) { echo '<option value="' . esc_attr( $option ) . '" ' . selected( $value, $option, false ) . '>' . esc_html( $option_label ) . '</option>'; } echo '</select>'; }
		elseif ( 'checkbox' === $type ) { echo '<span class="lusi-perm-switch"><input type="checkbox" name="settings[' . esc_attr( $key ) . ']" value="1" ' . checked( $value, 1, false ) . '><i></i></span>'; }
		else { $attrs = ''; foreach ( $options as $attr => $attr_value ) { $attrs .= ' ' . esc_attr( $attr ) . '="' . esc_attr( $attr_value ) . '"'; } echo '<input type="' . esc_attr( $type ) . '" name="settings[' . esc_attr( $key ) . ']" value="' . ( 'password' === $type ? '' : esc_attr( $value ) ) . '"' . $attrs . ( 'password' === $type ? ' placeholder="' . ( $value ? esc_attr__( 'Token salvato — lascia vuoto per conservarlo', 'lusi-permute' ) : '' ) . '" autocomplete="new-password"' : '' ) . '>'; }
		echo '</label>';
	}

	private function form_field_config() {
		$config = get_option( 'lusi_perm_form_fields', array() );
		$fields = array( 'city' => __( 'Comune', 'lusi-permute' ), 'province' => __( 'Provincia', 'lusi-permute' ), 'trim' => __( 'Versione / allestimento', 'lusi-permute' ), 'color' => __( 'Colore', 'lusi-permute' ), 'owners' => __( 'Numero proprietari', 'lusi-permute' ), 'engine_size' => __( 'Cilindrata', 'lusi-permute' ), 'power_kw' => __( 'Potenza kW', 'lusi-permute' ), 'vin' => __( 'Numero telaio', 'lusi-permute' ), 'mechanical_issues' => __( 'Problemi meccanici', 'lusi-permute' ), 'budget' => __( 'Budget', 'lusi-permute' ) );
		echo '<h2 class="lusi-perm-settings-subtitle">' . esc_html__( 'Configurazione campi facoltativi', 'lusi-permute' ) . '</h2><div class="lusi-perm-field-config">';
		foreach ( $fields as $key => $label ) { $mode = $config[ $key ]['mode'] ?? 'optional'; $custom = $config[ $key ]['label'] ?? ''; echo '<div><strong>' . esc_html( $label ) . '</strong><select name="field_config[' . esc_attr( $key ) . '][mode]"><option value="optional" ' . selected( $mode, 'optional', false ) . '>' . esc_html__( 'Facoltativo', 'lusi-permute' ) . '</option><option value="required" ' . selected( $mode, 'required', false ) . '>' . esc_html__( 'Obbligatorio', 'lusi-permute' ) . '</option><option value="hidden" ' . selected( $mode, 'hidden', false ) . '>' . esc_html__( 'Nascosto', 'lusi-permute' ) . '</option></select><input name="field_config[' . esc_attr( $key ) . '][label]" value="' . esc_attr( $custom ) . '" placeholder="' . esc_attr__( 'Etichetta personalizzata', 'lusi-permute' ) . '"></div>'; }
		echo '</div><h2 class="lusi-perm-settings-subtitle">' . esc_html__( 'Stati della richiesta', 'lusi-permute' ) . '</h2><div class="lusi-perm-status-config">';
		$initial = lusi_perm_setting( 'initial_status', 'new' );
		foreach ( lusi_perm_statuses() as $key => $status ) { echo '<div><label><input type="radio" name="initial_status" value="' . esc_attr( $key ) . '" ' . checked( $initial, $key, false ) . '> <span class="screen-reader-text">' . esc_html__( 'Stato iniziale', 'lusi-permute' ) . '</span></label><input name="status_config[' . esc_attr( $key ) . '][label]" value="' . esc_attr( $status['label'] ) . '"><input type="color" name="status_config[' . esc_attr( $key ) . '][color]" value="' . esc_attr( $status['color'] ) . '"><input type="hidden" name="status_config[' . esc_attr( $key ) . '][active]" value="0"><label><input type="checkbox" name="status_config[' . esc_attr( $key ) . '][active]" value="1" ' . checked( $status['active'], 1, false ) . '> ' . esc_html__( 'Attivo', 'lusi-permute' ) . '</label></div>'; }
		echo '</div><p class="description">' . esc_html__( 'Il pallino selezionato identifica lo stato iniziale delle nuove richieste.', 'lusi-permute' ) . '</p>';
	}

	private function email_test_form() {
		$last = get_option( 'lusi_perm_email_test_result', array() );
		echo '<section class="lusi-perm-panel"><h2>' . esc_html__( 'Invia email di test', 'lusi-permute' ) . '</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="lusi-perm-inline-form"><input type="hidden" name="action" value="lusi_perm_email_test">'; wp_nonce_field( 'lusi_perm_email_test' ); echo '<input type="email" name="recipient" required value="' . esc_attr( lusi_perm_setting( 'email_recipient' ) ) . '"><button class="button">' . esc_html__( 'Invia email di test', 'lusi-permute' ) . '</button></form><p class="description">' . esc_html__( 'Il plugin usa wp_mail() ed è compatibile con i comuni plugin SMTP. “Inviata a WordPress” non garantisce la consegna finale.', 'lusi-permute' ) . '</p>';
		if ( $last ) {
			echo '<dl class="lusi-perm-system-list"><dt>' . esc_html__( 'Ultimo test', 'lusi-permute' ) . '</dt><dd>' . esc_html( $last['date'] ?? '—' ) . '</dd><dt>' . esc_html__( 'Destinatario', 'lusi-permute' ) . '</dt><dd>' . esc_html( $last['recipient'] ?? '—' ) . '</dd><dt>' . esc_html__( 'Oggetto', 'lusi-permute' ) . '</dt><dd>' . esc_html( $last['subject'] ?? '—' ) . '</dd><dt>' . esc_html__( 'Risultato', 'lusi-permute' ) . '</dt><dd>' . esc_html( ! empty( $last['success'] ) ? __( 'Inviata a WordPress', 'lusi-permute' ) : __( 'Errore di invio', 'lusi-permute' ) ) . '</dd>' . ( ! empty( $last['error_message'] ) ? '<dt>' . esc_html__( 'Errore', 'lusi-permute' ) . '</dt><dd>' . esc_html( $last['error_message'] ) . '</dd>' : '' ) . '</dl>';
		}
		echo '</section>';
	}

	private function whatsapp_test_form() {
		$mode = Notification_Settings::whatsapp_mode();
		echo '<section class="lusi-perm-panel"><h2>' . esc_html__( 'Test WhatsApp', 'lusi-permute' ) . '</h2>';
		if ( 'api' === $mode ) {
			echo '<p>' . esc_html__( 'Esegue una chiamata reale al provider configurato senza mostrare il token.', 'lusi-permute' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="lusi_perm_whatsapp_test">'; wp_nonce_field( 'lusi_perm_whatsapp_test' ); echo '<button class="button">' . esc_html__( 'Invia messaggio WhatsApp di test', 'lusi-permute' ) . '</button></form>';
		} else {
			$url = WhatsApp::test_link();
			echo '<p>' . esc_html__( 'Il link apre una conversazione precompilata: non invia automaticamente alcun messaggio.', 'lusi-permute' ) . '</p><a class="button" ' . ( $url ? 'href="' . esc_url( $url ) . '" target="_blank" rel="noopener"' : 'aria-disabled="true"' ) . '>' . esc_html__( 'Apri test WhatsApp', 'lusi-permute' ) . '</a>';
		}
		$last = get_option( 'lusi_perm_whatsapp_last_result', array() );
		if ( $last ) {
			echo '<p class="description">' . esc_html( sprintf( __( 'Ultimo test/tentativo: %1$s — %2$s — HTTP %3$d', 'lusi-permute' ), $last['date'] ?? '—', ! empty( $last['success'] ) ? __( 'Elaborato', 'lusi-permute' ) : __( 'Errore', 'lusi-permute' ), absint( $last['http_code'] ?? 0 ) ) ) . '</p>';
		}
		echo '</section>';
	}

	private function notification_center() {
		global $wpdb;
		$t = Database::tables();
		$latest = $wpdb->get_results( "SELECT notification_type, MAX(last_attempt_at) last_attempt, MAX(sent_at) last_success FROM {$t['notifications']} GROUP BY notification_type", OBJECT_K ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$recipients = Notification_Settings::admin_recipients();
		$email_state = Notification_Settings::admin_email_enabled() && $recipients ? __( 'Configurata', 'lusi-permute' ) : __( 'Non configurata', 'lusi-permute' );
		$wa_mode = Notification_Settings::whatsapp_mode();
		echo '<section class="lusi-perm-panel"><div class="lusi-perm-panel__head"><h2>' . esc_html__( 'Centro notifiche', 'lusi-permute' ) . '</h2><span class="lusi-perm-badge">' . esc_html( Database::failed_notifications_count() ? __( 'Da verificare', 'lusi-permute' ) : __( 'Operativa', 'lusi-permute' ) ) . '</span></div><dl class="lusi-perm-system-list">';
		$items = array(
			__( 'Email concessionario', 'lusi-permute' ) => $email_state,
			__( 'Destinatario', 'lusi-permute' ) => $recipients ? implode( ', ', $recipients ) : '—',
			__( 'Ultimo tentativo email', 'lusi-permute' ) => isset( $latest['admin_email'] ) ? $latest['admin_email']->last_attempt : '—',
			__( 'Ultimo successo email', 'lusi-permute' ) => isset( $latest['admin_email'] ) ? $latest['admin_email']->last_success : '—',
			__( 'Email cliente', 'lusi-permute' ) => Notification_Settings::customer_email_enabled() ? __( 'Attiva', 'lusi-permute' ) : __( 'Non prevista', 'lusi-permute' ),
			__( 'Modalità WhatsApp', 'lusi-permute' ) => array( 'off' => __( 'Non configurata', 'lusi-permute' ), 'link' => __( 'Link WhatsApp', 'lusi-permute' ), 'api' => __( 'WhatsApp Business API', 'lusi-permute' ) )[ $wa_mode ],
			__( 'Numero concessionario', 'lusi-permute' ) => Notification_Settings::dealer_whatsapp_number() ?: '—',
			__( 'Notifiche fallite', 'lusi-permute' ) => Database::failed_notifications_count(),
		);
		foreach ( $items as $label => $value ) {
			echo '<dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( (string) $value ) . '</dd>';
		}
		echo '</dl></section>';
	}

	public function tools() {
		$this->header( __( 'Strumenti', 'lusi-permute' ), __( 'Dati dimostrativi, backup e ripristino delle impostazioni.', 'lusi-permute' ) );
		echo '<div class="lusi-perm-admin-grid"><section class="lusi-perm-panel"><h2>' . esc_html__( 'Dati dimostrativi', 'lusi-permute' ) . '</h2><p>' . esc_html__( 'Genera pratiche chiaramente marcate per provare dashboard e filtri.', 'lusi-permute' ) . '</p><div class="lusi-perm-quick-actions">';
		foreach ( array( 'create' => __( 'Crea dati dimostrativi', 'lusi-permute' ), 'delete' => __( 'Elimina dati dimostrativi', 'lusi-permute' ) ) as $action => $label ) { echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="lusi_perm_demo"><input type="hidden" name="demo_action" value="' . esc_attr( $action ) . '">'; wp_nonce_field( 'lusi_perm_demo' ); echo '<button class="button' . ( 'create' === $action ? ' button-primary' : '' ) . '">' . esc_html( $label ) . '</button></form>'; }
		echo '</div></section><section class="lusi-perm-panel"><h2>' . esc_html__( 'Impostazioni JSON', 'lusi-permute' ) . '</h2><p>' . esc_html__( 'I token vengono sempre esclusi dal file esportato.', 'lusi-permute' ) . '</p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=lusi_perm_export_settings' ), 'lusi_perm_export_settings' ) ) . '">' . esc_html__( 'Esporta impostazioni', 'lusi-permute' ) . '</a><form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="lusi-perm-import-form"><input type="hidden" name="action" value="lusi_perm_import_settings">'; wp_nonce_field( 'lusi_perm_import_settings' ); echo '<input type="file" name="settings_file" accept="application/json,.json" required><button class="button">' . esc_html__( 'Importa JSON', 'lusi-permute' ) . '</button></form><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="lusi-perm-import-form"><input type="hidden" name="action" value="lusi_perm_reset_settings">'; wp_nonce_field( 'lusi_perm_reset_settings' ); echo '<button class="button" data-confirm="' . esc_attr__( 'Ripristinare tutte le impostazioni predefinite? I token saranno cancellati.', 'lusi-permute' ) . '">' . esc_html__( 'Reset impostazioni', 'lusi-permute' ) . '</button></form></section></div>';
		$log_files = $this->log_files();
		echo '<section class="lusi-perm-panel"><h2>' . esc_html__( 'Log di sistema', 'lusi-permute' ) . '</h2><p>' . esc_html__( 'Il log errori è attivo per le nuove installazioni, resta controllabile dalle impostazioni e non include token, password o documenti.', 'lusi-permute' ) . '</p><div class="lusi-perm-quick-actions">';
		foreach ( array( 'download' => __( 'Scarica log', 'lusi-permute' ), 'clear' => __( 'Svuota log', 'lusi-permute' ) ) as $action => $label ) { echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="lusi_perm_log_action"><input type="hidden" name="log_action" value="' . esc_attr( $action ) . '">'; wp_nonce_field( 'lusi_perm_log_action' ); echo '<button class="button" ' . ( ! $log_files ? 'disabled' : '' ) . ( 'clear' === $action ? ' data-confirm="' . esc_attr__( 'Svuotare tutti i file di log?', 'lusi-permute' ) . '"' : '' ) . '>' . esc_html( $label ) . '</button></form>'; }
		echo '</div>';
		if ( $log_files ) { $latest = reset( $log_files ); $contents = file_get_contents( $latest ); $tail = substr( (string) $contents, -12000 ); echo '<pre class="lusi-perm-log-view">' . esc_html( $tail ) . '</pre>'; } else { echo '<p class="description">' . esc_html__( 'Nessuna voce di log disponibile.', 'lusi-permute' ) . '</p>'; }
		echo '</section>';
		$this->footer();
	}

	public function system() {
		$this->header( __( 'Stato sistema', 'lusi-permute' ), __( 'Diagnostica installazione e aggiornamenti GitHub Releases.', 'lusi-permute' ) );
		$release = Updater::fetch();
		$uploads = wp_upload_dir();
		$email_recipients = Notification_Settings::admin_recipients();
		$last_email_error = get_option( 'lusi_perm_email_last_error', array() );
		$last_email_success = get_option( 'lusi_perm_email_last_success', array() );
		$wa_mode = Notification_Settings::whatsapp_mode();
		$cron_disabled = defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON;
		$checks = array(
			__( 'Versione installata', 'lusi-permute' ) => LUSI_PERMUTE_VERSION,
			__( 'Repository', 'lusi-permute' ) => Updater::REPOSITORY,
			__( 'Ultima release GitHub', 'lusi-permute' ) => $release['version'] ?? __( 'Non disponibile', 'lusi-permute' ),
			__( 'Tag rilevato', 'lusi-permute' ) => $release['tag'] ?? '—',
			__( 'URL pacchetto', 'lusi-permute' ) => $release['package'] ?? '—',
			__( 'Ultimo controllo', 'lusi-permute' ) => get_option( 'lusi_perm_update_last_check', '—' ),
			__( 'Stato updater', 'lusi-permute' ) => empty( $release['error'] ) ? __( 'Operativo', 'lusi-permute' ) : $release['error'],
			__( 'PHP', 'lusi-permute' ) => PHP_VERSION . ( version_compare( PHP_VERSION, '7.4', '>=' ) ? ' ✓' : ' ✕' ),
			__( 'WordPress', 'lusi-permute' ) => get_bloginfo( 'version' ),
			__( 'Database', 'lusi-permute' ) => get_option( 'lusi_perm_db_version', __( 'Non installato', 'lusi-permute' ) ),
			__( 'Upload', 'lusi-permute' ) => wp_is_writable( $uploads['basedir'] ) ? __( 'Scrivibile', 'lusi-permute' ) : __( 'Non scrivibile', 'lusi-permute' ),
			__( 'Funzione wp_mail()', 'lusi-permute' ) => function_exists( 'wp_mail' ) ? __( 'Disponibile', 'lusi-permute' ) : __( 'Non disponibile', 'lusi-permute' ),
			__( 'Email amministrativa', 'lusi-permute' ) => $email_recipients ? implode( ', ', $email_recipients ) : __( 'Non configurata', 'lusi-permute' ),
			__( 'Mittente effettivo', 'lusi-permute' ) => Notification_Settings::from_email() ?: __( 'Non valido', 'lusi-permute' ),
			__( 'Plugin SMTP rilevato', 'lusi-permute' ) => Notification_Settings::smtp_plugin() ?: __( 'Nessuno rilevato', 'lusi-permute' ),
			__( 'Ultimo invio email riuscito', 'lusi-permute' ) => $last_email_success['date'] ?? '—',
			__( 'Ultimo errore email', 'lusi-permute' ) => $last_email_error['message'] ?? '—',
			__( 'Modalità WhatsApp', 'lusi-permute' ) => $wa_mode,
			__( 'Numero WhatsApp valido', 'lusi-permute' ) => Notification_Settings::dealer_whatsapp_number() ? __( 'Sì', 'lusi-permute' ) : __( 'No', 'lusi-permute' ),
			__( 'Stato API WhatsApp', 'lusi-permute' ) => 'api' === $wa_mode ? ( lusi_perm_setting( 'whatsapp_api_token' ) && ( lusi_perm_setting( 'whatsapp_api_endpoint' ) || lusi_perm_setting( 'whatsapp_phone_id' ) ) ? __( 'Configurata, da verificare con test', 'lusi-permute' ) : __( 'Incompleta', 'lusi-permute' ) ) : __( 'Non applicabile', 'lusi-permute' ),
			__( 'WP-Cron', 'lusi-permute' ) => $cron_disabled ? __( 'Disabilitato', 'lusi-permute' ) : __( 'Attivo', 'lusi-permute' ),
			__( 'Prossimo retry', 'lusi-permute' ) => Database::next_notification_retry() ?: '—',
			__( 'Notifiche fallite', 'lusi-permute' ) => Database::failed_notifications_count(),
		);
		echo '<section class="lusi-perm-panel"><dl class="lusi-perm-system-list">'; foreach ( $checks as $label => $value ) { $display = filter_var( $value, FILTER_VALIDATE_URL ) ? '<a href="' . esc_url( $value ) . '" target="_blank" rel="noopener">' . esc_html( $value ) . '</a>' : esc_html( (string) $value ); echo '<dt>' . esc_html( $label ) . '</dt><dd>' . $display . '</dd>'; } echo '</dl><div class="lusi-perm-quick-actions">';
		foreach ( array( 'check' => __( 'Controlla aggiornamenti', 'lusi-permute' ), 'clear' => __( 'Svuota cache aggiornamenti', 'lusi-permute' ), 'test' => __( 'Testa connessione GitHub', 'lusi-permute' ) ) as $action => $label ) { echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="lusi_perm_updater_action"><input type="hidden" name="updater_action" value="' . esc_attr( $action ) . '">'; wp_nonce_field( 'lusi_perm_updater' ); echo '<button class="button' . ( 'check' === $action ? ' button-primary' : '' ) . '">' . esc_html( $label ) . '</button></form>'; }
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="lusi_perm_notification_diagnostic">'; wp_nonce_field( 'lusi_perm_notification_diagnostic' ); echo '<button class="button">' . esc_html__( 'Testa sistema notifiche', 'lusi-permute' ) . '</button></form>';
		echo '</div></section>';
		if ( ! empty( $release['changelog'] ) ) { echo '<section class="lusi-perm-panel"><h2>' . esc_html__( 'Changelog ultima release', 'lusi-permute' ) . '</h2><div class="lusi-perm-changelog">' . wp_kses_post( wpautop( $release['changelog'] ) ) . '</div></section>'; }
		$this->footer();
	}

	public function save_settings() {
		$this->require_settings_cap();
		check_admin_referer( 'lusi_perm_save_settings' );
		$section = sanitize_key( wp_unslash( $_POST['section'] ?? 'general' ) );
		$fields = $this->setting_fields( $section );
		$posted = isset( $_POST['settings'] ) ? (array) wp_unslash( $_POST['settings'] ) : array();
		$current = lusi_perm_get_settings();
		foreach ( $fields as $key => $field ) {
			$type = $field[1];
			if ( 'checkbox' === $type ) { $current[ $key ] = isset( $posted[ $key ] ) ? 1 : 0; continue; }
			if ( 'password' === $type && empty( $posted[ $key ] ) ) { continue; }
			$value = $posted[ $key ] ?? '';
			if ( 'email' === $type ) { $value = sanitize_email( $value ); }
			elseif ( 'url' === $type ) { $value = esc_url_raw( $value ); }
			elseif ( 'number' === $type ) { $value = absint( $value ); }
			elseif ( 'color' === $type ) { $value = sanitize_hex_color( $value ); }
			elseif ( 'textarea' === $type ) { $value = sanitize_textarea_field( $value ); }
			else { $value = sanitize_text_field( $value ); }
			$current[ $key ] = $value;
		}
		update_option( 'lusi_perm_settings', $current );
		if ( 'fields' === $section && isset( $_POST['field_config'] ) ) {
			$config = array();
			foreach ( (array) wp_unslash( $_POST['field_config'] ) as $key => $data ) { $mode = in_array( $data['mode'] ?? '', array( 'optional', 'required', 'hidden' ), true ) ? $data['mode'] : 'optional'; $config[ sanitize_key( $key ) ] = array( 'mode' => $mode, 'label' => sanitize_text_field( $data['label'] ?? '' ) ); }
			update_option( 'lusi_perm_form_fields', $config );
			if ( isset( $_POST['status_config'] ) ) {
				$statuses = array();
				foreach ( (array) wp_unslash( $_POST['status_config'] ) as $key => $data ) { $statuses[ sanitize_key( $key ) ] = array( 'label' => sanitize_text_field( $data['label'] ?? '' ), 'color' => sanitize_hex_color( $data['color'] ?? '' ) ?: '#64748b', 'active' => empty( $data['active'] ) ? 0 : 1 ); }
				update_option( 'lusi_perm_statuses', $statuses );
				$initial = sanitize_key( wp_unslash( $_POST['initial_status'] ?? 'new' ) );
				if ( isset( $statuses[ $initial ] ) ) { $current['initial_status'] = $initial; update_option( 'lusi_perm_settings', $current ); }
			}
		}
		$this->redirect_notice( admin_url( 'admin.php?page=lusi-permute-' . ( 'general' === $section ? 'settings' : $section ) ), __( 'Impostazioni salvate.', 'lusi-permute' ) );
	}

	public function update_request() {
		if ( ! current_user_can( 'edit_lusi_permutes' ) ) { wp_die( esc_html__( 'Permessi insufficienti.', 'lusi-permute' ), 403 ); }
		$id = absint( $_POST['request_id'] ?? 0 ); check_admin_referer( 'lusi_perm_update_' . $id );
		$request = Database::get_request( $id ); if ( ! $request ) { wp_die( esc_html__( 'Richiesta non trovata.', 'lusi-permute' ), 404 ); }
		$status = sanitize_key( wp_unslash( $_POST['status'] ?? $request['status'] ) );
		if ( ! isset( lusi_perm_statuses()[ $status ] ) ) { $status = $request['status']; }
		$data = array( 'status' => $status, 'assigned_user_id' => absint( $_POST['assigned_user_id'] ?? 0 ), 'keep_data' => empty( $_POST['keep_data'] ) ? 0 : 1 );
		Database::update_request( $id, $data, __( 'Pratica aggiornata.', 'lusi-permute' ) );
		if ( $status !== $request['status'] ) { Database::add_activity( $id, 'status_changed', sprintf( __( 'Stato modificato da %1$s a %2$s.', 'lusi-permute' ), lusi_perm_status_label( $request['status'] ), lusi_perm_status_label( $status ) ) ); }
		if ( current_user_can( 'view_lusi_permutes_evaluation' ) && isset( $_POST['evaluation'] ) ) {
			$evaluation = Security::sanitize_deep( (array) $_POST['evaluation'] );
			$numeric = array( 'estimated_value', 'minimum_value', 'maximum_value', 'repair_costs', 'mechanical_costs', 'bodywork_costs', 'tyre_costs', 'trade_in_value', 'resale_value', 'customer_offer' );
			foreach ( $numeric as $key ) { Database::update_meta( $id, $key, isset( $evaluation[ $key ] ) && '' !== $evaluation[ $key ] ? (float) $evaluation[ $key ] : '' ); }
			$total_costs = array_sum( array_map( 'floatval', array( $evaluation['repair_costs'] ?? 0, $evaluation['mechanical_costs'] ?? 0, $evaluation['bodywork_costs'] ?? 0, $evaluation['tyre_costs'] ?? 0 ) ) );
			$margin = (float) ( $evaluation['resale_value'] ?? 0 ) - (float) ( $evaluation['trade_in_value'] ?? 0 ) - $total_costs;
			Database::update_meta( $id, 'expected_margin', $margin );
			Database::update_meta( $id, 'offer_valid_until', sanitize_text_field( $evaluation['offer_valid_until'] ?? '' ) );
			Database::update_meta( $id, 'evaluation_notes', sanitize_textarea_field( $evaluation['evaluation_notes'] ?? '' ) );
			Database::add_activity( $id, 'evaluation_updated', __( 'Valutazione interna aggiornata.', 'lusi-permute' ) );
		}
		$this->redirect_notice( admin_url( 'admin.php?page=lusi-permute-request&id=' . $id ), __( 'Richiesta aggiornata.', 'lusi-permute' ) );
	}

	public function add_note() {
		if ( ! current_user_can( 'view_lusi_permutes_notes' ) ) { wp_die( esc_html__( 'Permessi insufficienti.', 'lusi-permute' ), 403 ); }
		$id = absint( $_POST['request_id'] ?? 0 ); check_admin_referer( 'lusi_perm_note_' . $id );
		$note = sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ); if ( ! $note ) { $this->redirect_notice( admin_url( 'admin.php?page=lusi-permute-request&id=' . $id ), __( 'La nota è vuota.', 'lusi-permute' ), 'error' ); }
		global $wpdb; $t = Database::tables(); $wpdb->insert( $t['notes'], array( 'request_id' => $id, 'user_id' => get_current_user_id(), 'note' => $note, 'priority' => in_array( $_POST['priority'] ?? '', array( 'normal', 'high' ), true ) ? $_POST['priority'] : 'normal', 'created_at' => current_time( 'mysql' ) ) ); Database::add_activity( $id, 'note_added', __( 'Nota interna aggiunta.', 'lusi-permute' ) );
		$this->redirect_notice( admin_url( 'admin.php?page=lusi-permute-request&id=' . $id ), __( 'Nota aggiunta.', 'lusi-permute' ) );
	}

	public function export_csv() {
		if ( ! current_user_can( 'export_lusi_permutes' ) ) { wp_die( esc_html__( 'Permessi insufficienti.', 'lusi-permute' ), 403 ); } check_admin_referer( 'lusi_perm_export' );
		global $wpdb; $t = Database::tables(); $rows = $wpdb->get_results( "SELECT * FROM {$t['requests']} ORDER BY created_at DESC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		nocache_headers(); header( 'Content-Type: text/csv; charset=utf-8' ); header( 'Content-Disposition: attachment; filename=lusi-permute-' . gmdate( 'Y-m-d' ) . '.csv' ); $out = fopen( 'php://output', 'w' ); fwrite( $out, "\xEF\xBB\xBF" ); fputcsv( $out, array( 'Codice', 'Data', 'Nome', 'Cognome', 'Email', 'Telefono', 'Marca', 'Modello', 'Anno', 'Km', 'Tipo', 'Stato', 'Valore desiderato' ), ';' ); foreach ( $rows as $r ) { fputcsv( $out, array( $r['request_code'], $r['created_at'], $r['customer_name'], $r['customer_surname'], $r['customer_email'], $r['customer_phone'], $r['vehicle_brand'], $r['vehicle_model'], $r['registration_year'], $r['mileage'], $r['request_type'], $r['status'], $r['desired_value'] ), ';' ); } fclose( $out ); exit;
	}

	public function bulk_action() {
		if ( ! current_user_can( 'edit_lusi_permutes' ) ) { wp_die( esc_html__( 'Permessi insufficienti.', 'lusi-permute' ), 403 ); }
		check_admin_referer( 'lusi_perm_bulk' );
		$ids = array_filter( array_map( 'absint', (array) ( $_POST['request_ids'] ?? array() ) ) );
		$action = sanitize_text_field( wp_unslash( $_POST['bulk_action'] ?? '' ) );
		if ( ! $ids || ! $action ) { $this->redirect_notice( admin_url( 'admin.php?page=lusi-permute-requests' ), __( 'Seleziona almeno una richiesta e un’azione.', 'lusi-permute' ), 'error' ); }
		$done = 0;
		foreach ( $ids as $id ) {
			if ( 'delete' === $action ) { if ( current_user_can( 'delete_lusi_permutes' ) ) { Plugin::instance()->delete_request_data( $id ); $done++; } }
			elseif ( 'archive' === $action ) { Database::update_request( $id, array( 'status' => 'archived' ), __( 'Richiesta archiviata tramite azione massiva.', 'lusi-permute' ) ); $done++; }
			elseif ( 0 === strpos( $action, 'status:' ) ) { $status = sanitize_key( substr( $action, 7 ) ); if ( isset( lusi_perm_statuses()[ $status ] ) ) { Database::update_request( $id, array( 'status' => $status ), __( 'Stato aggiornato tramite azione massiva.', 'lusi-permute' ) ); $done++; } }
		}
		$this->redirect_notice( admin_url( 'admin.php?page=lusi-permute-requests' ), sprintf( __( '%d richieste aggiornate.', 'lusi-permute' ), $done ) );
	}

	public function email_test() {
		$this->require_settings_cap();
		check_admin_referer( 'lusi_perm_email_test' );
		$this->enforce_admin_rate_limit( 'email_test' );
		$recipient = sanitize_email( wp_unslash( $_POST['recipient'] ?? '' ) );
		$result = ( new Email() )->send_test( $recipient );
		$this->redirect_notice( admin_url( 'admin.php?page=lusi-permute-email' ), ! empty( $result['success'] ) ? __( 'Email di test inviata a WordPress.', 'lusi-permute' ) : sprintf( __( 'Invio non riuscito: %s', 'lusi-permute' ), $result['error_message'] ), ! empty( $result['success'] ) ? 'success' : 'error' );
	}

	public function whatsapp_test() {
		$this->require_settings_cap();
		check_admin_referer( 'lusi_perm_whatsapp_test' );
		$this->enforce_admin_rate_limit( 'whatsapp_test' );
		$test = array( 'id' => 0, 'request_code' => 'TEST-' . wp_date( 'Ymd-His' ), 'customer_name' => 'Test', 'customer_surname' => 'Lusi Permute', 'customer_phone' => lusi_perm_setting( 'dealer_phone' ), 'vehicle_brand' => 'Veicolo', 'vehicle_model' => 'di test', 'registration_year' => wp_date( 'Y' ), 'mileage' => 0, 'request_type' => 'valuation' );
		$result = WhatsApp::dealer_api_message( $test );
		update_option( 'lusi_perm_whatsapp_last_result', array( 'date' => current_time( 'mysql' ), 'success' => ! empty( $result['success'] ), 'status' => $result['status'] ?? 'error', 'http_code' => absint( $result['http_code'] ?? 0 ), 'error' => $result['error_message'] ?? '' ), false );
		$this->redirect_notice( admin_url( 'admin.php?page=lusi-permute-whatsapp' ), ! empty( $result['success'] ) ? sprintf( __( 'Messaggio di test elaborato dal provider (HTTP %d).', 'lusi-permute' ), $result['http_code'] ) : sprintf( __( 'Test WhatsApp fallito: %s', 'lusi-permute' ), $result['error_message'] ), ! empty( $result['success'] ) ? 'success' : 'error' );
	}

	public function notification_action() {
		if ( ! current_user_can( 'edit_lusi_permutes' ) ) {
			wp_die( esc_html__( 'Permessi insufficienti.', 'lusi-permute' ), 403 );
		}
		$request_id = absint( $_POST['request_id'] ?? 0 );
		$type = sanitize_key( wp_unslash( $_POST['notification_type'] ?? '' ) );
		if ( ! in_array( $type, array( 'admin_email', 'customer_email', 'dealer_whatsapp', 'all' ), true ) ) {
			wp_die( esc_html__( 'Tipo di notifica non valido.', 'lusi-permute' ), 400 );
		}
		check_admin_referer( 'lusi_perm_notification_' . $request_id . '_' . $type );
		$this->enforce_admin_rate_limit( 'resend_' . $request_id . '_' . $type );
		$results = ( new Notifications() )->resend( $request_id, $type );
		$success = array_filter( $results, function( $result ) { return ! empty( $result['success'] ); } );
		$all_success = $results && count( $success ) === count( $results );
		$message = $all_success ? __( 'Notifiche reinviate a WordPress/provider.', 'lusi-permute' ) : __( 'Reinvio completato con uno o più errori. Consulta la card Notifiche.', 'lusi-permute' );
		$this->redirect_notice( admin_url( 'admin.php?page=lusi-permute-request&id=' . $request_id ), $message, $all_success ? 'success' : 'error' );
	}

	public function notification_diagnostic() {
		$this->require_settings_cap();
		check_admin_referer( 'lusi_perm_notification_diagnostic' );
		$this->enforce_admin_rate_limit( 'notification_diagnostic' );
		global $wpdb;
		$t = Database::tables();
		$recipient = Notification_Settings::admin_recipients();
		$checks = array(
			'configuration' => (bool) $recipient,
			'wp_mail'       => function_exists( 'wp_mail' ),
			'whatsapp_link' => 'off' === Notification_Settings::whatsapp_mode() || (bool) WhatsApp::test_link(),
			'whatsapp_api'  => 'api' !== Notification_Settings::whatsapp_mode() || ( lusi_perm_setting( 'whatsapp_api_token' ) && ( lusi_perm_setting( 'whatsapp_api_endpoint' ) || lusi_perm_setting( 'whatsapp_phone_id' ) ) ),
			'cron'          => ! ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ),
			'database'      => $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t['notifications'] ) ) === $t['notifications'],
		);
		update_option( 'lusi_perm_notification_diagnostic', array( 'date' => current_time( 'mysql' ), 'checks' => $checks ), false );
		$failed = array_keys( array_filter( $checks, function( $ok ) { return ! $ok; } ) );
		$this->redirect_notice( admin_url( 'admin.php?page=lusi-permute-system' ), $failed ? sprintf( __( 'Diagnosi completata. Da verificare: %s.', 'lusi-permute' ), implode( ', ', $failed ) ) : __( 'Diagnosi notifiche completata: configurazione, email, WhatsApp, cron e database risultano disponibili.', 'lusi-permute' ), $failed ? 'error' : 'success' );
	}

	public function updater_action() {
		$this->require_settings_cap(); check_admin_referer( 'lusi_perm_updater' ); $action = sanitize_key( wp_unslash( $_POST['updater_action'] ?? '' ) ); if ( 'clear' === $action ) { Updater::clear_cache(); $message = __( 'Cache aggiornamenti svuotata.', 'lusi-permute' ); $type = 'success'; } else { $result = Updater::fetch( true ); $type = empty( $result['error'] ) ? 'success' : 'error'; $message = empty( $result['error'] ) ? sprintf( __( 'Connessione riuscita. Ultima release: %s.', 'lusi-permute' ), $result['tag'] ) : $result['error']; } $this->redirect_notice( admin_url( 'admin.php?page=lusi-permute-system' ), $message, $type );
	}

	public function demo_action() {
		$this->require_settings_cap(); check_admin_referer( 'lusi_perm_demo' ); $action = sanitize_key( wp_unslash( $_POST['demo_action'] ?? '' ) ); global $wpdb; $t = Database::tables();
		if ( 'delete' === $action ) { $ids = $wpdb->get_col( "SELECT id FROM {$t['requests']} WHERE is_demo = 1" ); foreach ( $ids as $id ) { Plugin::instance()->delete_request_data( (int) $id ); } $message = __( 'Dati dimostrativi eliminati.', 'lusi-permute' ); }
		else { $samples = array( array( 'Giulia', 'Rossi', 'Fiat', '500', 2020, 46000, 'trade', 'new' ), array( 'Marco', 'Bianchi', 'Volkswagen', 'Golf', 2018, 92000, 'sell', 'evaluating' ), array( 'Sara', 'Verdi', 'Toyota', 'Yaris Hybrid', 2022, 27000, 'valuation', 'accepted' ), array( 'Luca', 'Romano', 'BMW', '320d', 2017, 118000, 'trade', 'to_contact' ) ); foreach ( $samples as $i => $s ) { $r = Database::create_request( array( 'status' => $s[7], 'customer_name' => $s[0], 'customer_surname' => $s[1], 'customer_email' => 'demo' . $i . '@example.invalid', 'customer_phone' => '+39 000 000 000' . $i, 'preferred_contact' => 'phone', 'vehicle_brand' => $s[2], 'vehicle_model' => $s[3], 'registration_year' => $s[4], 'mileage' => $s[5], 'fuel_type' => 'Benzina', 'transmission' => 'Manuale', 'request_type' => $s[6], 'privacy_accepted' => 1, 'is_demo' => 1, 'locale' => 'it_IT' ), array( 'demo' => 1, 'body_condition' => 'good' ) ); Database::add_activity( $r['id'], 'demo_created', __( 'Pratica dimostrativa creata.', 'lusi-permute' ) ); } $message = __( 'Dati dimostrativi creati.', 'lusi-permute' ); }
		$this->redirect_notice( admin_url( 'admin.php?page=lusi-permute-tools' ), $message );
	}

	public function export_settings() {
		$this->require_settings_cap(); check_admin_referer( 'lusi_perm_export_settings' ); $settings = lusi_perm_get_settings(); unset( $settings['github_token'], $settings['whatsapp_api_token'] ); $payload = array( 'plugin' => 'lusi-permute', 'version' => LUSI_PERMUTE_VERSION, 'exported_at' => gmdate( 'c' ), 'settings' => $settings, 'form_fields' => get_option( 'lusi_perm_form_fields', array() ), 'statuses' => get_option( 'lusi_perm_statuses', array() ) ); nocache_headers(); header( 'Content-Type: application/json; charset=utf-8' ); header( 'Content-Disposition: attachment; filename=lusi-permute-settings-' . gmdate( 'Y-m-d' ) . '.json' ); echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ); exit;
	}

	public function import_settings() {
		$this->require_settings_cap(); check_admin_referer( 'lusi_perm_import_settings' ); if ( empty( $_FILES['settings_file']['tmp_name'] ) || UPLOAD_ERR_OK !== (int) $_FILES['settings_file']['error'] ) { $this->redirect_notice( admin_url( 'admin.php?page=lusi-permute-tools' ), __( 'File non ricevuto.', 'lusi-permute' ), 'error' ); } if ( (int) $_FILES['settings_file']['size'] > MB_IN_BYTES ) { $this->redirect_notice( admin_url( 'admin.php?page=lusi-permute-tools' ), __( 'Il file supera 1 MB.', 'lusi-permute' ), 'error' ); } $data = json_decode( file_get_contents( $_FILES['settings_file']['tmp_name'] ), true ); if ( ! is_array( $data ) || 'lusi-permute' !== ( $data['plugin'] ?? '' ) || ! is_array( $data['settings'] ?? null ) ) { $this->redirect_notice( admin_url( 'admin.php?page=lusi-permute-tools' ), __( 'File impostazioni non valido.', 'lusi-permute' ), 'error' ); } $current = lusi_perm_get_settings(); $github_token = $current['github_token']; $whatsapp_token = $current['whatsapp_api_token']; $imported = array_intersect_key( $data['settings'], lusi_perm_default_settings() ); $safe = array(); foreach ( $imported as $key => $value ) { $safe[ sanitize_key( $key ) ] = is_array( $value ) ? array_map( 'sanitize_text_field', $value ) : sanitize_textarea_field( $value ); } $safe['github_token'] = $github_token; $safe['whatsapp_api_token'] = $whatsapp_token; update_option( 'lusi_perm_settings', wp_parse_args( $safe, lusi_perm_default_settings() ) ); if ( isset( $data['form_fields'] ) && is_array( $data['form_fields'] ) ) { update_option( 'lusi_perm_form_fields', Security::sanitize_deep( $data['form_fields'] ) ); } if ( isset( $data['statuses'] ) && is_array( $data['statuses'] ) ) { update_option( 'lusi_perm_statuses', Security::sanitize_deep( $data['statuses'] ) ); } $this->redirect_notice( admin_url( 'admin.php?page=lusi-permute-tools' ), __( 'Impostazioni importate.', 'lusi-permute' ) );
	}

	public function reset_settings() {
		$this->require_settings_cap(); check_admin_referer( 'lusi_perm_reset_settings' ); update_option( 'lusi_perm_settings', lusi_perm_default_settings() ); delete_option( 'lusi_perm_form_fields' ); delete_option( 'lusi_perm_statuses' ); Updater::clear_cache(); $this->redirect_notice( admin_url( 'admin.php?page=lusi-permute-tools' ), __( 'Impostazioni predefinite ripristinate.', 'lusi-permute' ) );
	}

	public function log_action() {
		$this->require_settings_cap(); check_admin_referer( 'lusi_perm_log_action' ); $action = sanitize_key( wp_unslash( $_POST['log_action'] ?? '' ) ); $files = $this->log_files();
		if ( 'download' === $action && $files ) { $file = reset( $files ); nocache_headers(); header( 'Content-Type: text/plain; charset=utf-8' ); header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( basename( $file ) ) . '"' ); readfile( $file ); exit; }
		if ( 'clear' === $action ) { foreach ( $files as $file ) { wp_delete_file( $file ); } $this->redirect_notice( admin_url( 'admin.php?page=lusi-permute-tools' ), __( 'Log svuotato.', 'lusi-permute' ) ); }
		$this->redirect_notice( admin_url( 'admin.php?page=lusi-permute-tools' ), __( 'Nessun log disponibile.', 'lusi-permute' ), 'error' );
	}

	private function log_files() {
		$uploads = wp_upload_dir(); $dir = trailingslashit( $uploads['basedir'] ) . 'lusi-permute/logs'; if ( ! is_dir( $dir ) ) { return array(); } $files = glob( trailingslashit( $dir ) . 'lusi-permute-*.log*' ); if ( ! $files ) { return array(); } rsort( $files ); return $files;
	}

	public function configuration_notices() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 0 !== strpos( $page, 'lusi-permute' ) || ! current_user_can( 'manage_lusi_permutes_settings' ) ) {
			return;
		}
		$messages = array();
		if ( Notification_Settings::admin_email_enabled() && ! Notification_Settings::admin_recipients() ) {
			$messages[] = __( 'Lusi Permute: nessun destinatario email valido. Le richieste saranno salvate, ma la notifica al concessionario non potrà essere inviata.', 'lusi-permute' );
		}
		$test = get_option( 'lusi_perm_email_test_result', array() );
		if ( $test && empty( $test['success'] ) ) {
			$messages[] = __( 'Lusi Permute: l’ultimo test email è fallito. Verifica la configurazione SMTP di WordPress.', 'lusi-permute' );
		}
		if ( 'api' === Notification_Settings::whatsapp_mode() && ( ! lusi_perm_setting( 'whatsapp_api_token' ) || ( ! lusi_perm_setting( 'whatsapp_api_endpoint' ) && ! lusi_perm_setting( 'whatsapp_phone_id' ) ) ) ) {
			$messages[] = __( 'Lusi Permute: WhatsApp è impostato come automatico, ma la Business API è incompleta.', 'lusi-permute' );
		}
		if ( 'off' !== Notification_Settings::whatsapp_mode() && ! Notification_Settings::dealer_whatsapp_number() ) {
			$messages[] = __( 'Lusi Permute: il numero WhatsApp del concessionario è mancante o non valido.', 'lusi-permute' );
		}
		if ( Database::failed_notifications_count() ) {
			$messages[] = sprintf( __( 'Lusi Permute: %d notifiche richiedono verifica o reinvio manuale.', 'lusi-permute' ), Database::failed_notifications_count() );
		}
		if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON && Database::next_notification_retry() ) {
			$messages[] = __( 'Lusi Permute: WP-Cron è disabilitato e sono presenti retry programmati.', 'lusi-permute' );
		}
		foreach ( $messages as $message ) {
			echo '<div class="notice notice-warning"><p>' . esc_html( $message ) . '</p></div>';
		}
	}

	private function enforce_admin_rate_limit( $action ) {
		$key = 'lusi_perm_admin_rate_' . get_current_user_id() . '_' . sanitize_key( $action );
		if ( get_transient( $key ) ) {
			wp_die( esc_html__( 'Azione già eseguita. Attendi alcuni secondi prima di riprovare.', 'lusi-permute' ), 429 );
		}
		set_transient( $key, 1, 10 );
	}

	private function require_settings_cap() { if ( ! current_user_can( 'manage_lusi_permutes_settings' ) ) { wp_die( esc_html__( 'Permessi insufficienti.', 'lusi-permute' ), 403 ); } }
	private function redirect_notice( $url, $message, $type = 'success' ) { wp_safe_redirect( add_query_arg( array( 'lusi_notice' => $message, 'lusi_type' => $type ), $url ) ); exit; }
}
