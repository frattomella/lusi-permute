<?php
namespace LusiPermute;

defined( 'ABSPATH' ) || exit;

class Updater {
	const API_URL = 'https://api.github.com/repos/frattomella/lusi-permute/releases';
	const REPOSITORY = 'https://github.com/frattomella/lusi-permute';
	const TRANSIENT = 'lusi_perm_github_release';

	public function register() {
		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'inject_update' ) );
		add_filter( 'plugins_api', array( $this, 'plugin_information' ), 20, 3 );
		add_filter( 'upgrader_source_selection', array( $this, 'normalize_source' ), 10, 4 );
		add_action( 'upgrader_process_complete', array( $this, 'clear_after_upgrade' ), 10, 2 );
	}

	public static function fetch( $force = false ) {
		if ( ! $force ) {
			$cached = get_transient( self::TRANSIENT );
			if ( false !== $cached ) {
				return $cached;
			}
		}
		$headers = array( 'Accept' => 'application/vnd.github+json', 'User-Agent' => 'Lusi-Permute/' . LUSI_PERMUTE_VERSION );
		$token = lusi_perm_setting( 'github_token' );
		if ( $token ) {
			$headers['Authorization'] = 'Bearer ' . $token;
		}
		$response = wp_remote_get( self::API_URL, array( 'timeout' => 12, 'headers' => $headers ) );
		update_option( 'lusi_perm_update_last_check', current_time( 'mysql' ) );
		if ( is_wp_error( $response ) ) {
			$error = array( 'error' => $response->get_error_message() );
			update_option( 'lusi_perm_update_error', $error['error'] );
			set_transient( self::TRANSIENT, $error, 10 * MINUTE_IN_SECONDS );
			return $error;
		}
		$code = wp_remote_retrieve_response_code( $response );
		$releases = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 200 !== $code || ! is_array( $releases ) ) {
			$error = array( 'error' => sprintf( __( 'GitHub ha risposto con codice %d.', 'lusi-permute' ), $code ) );
			update_option( 'lusi_perm_update_error', $error['error'] );
			set_transient( self::TRANSIENT, $error, 10 * MINUTE_IN_SECONDS );
			return $error;
		}
		$allow_prerelease = (bool) lusi_perm_setting( 'github_prereleases' );
		$selected = null;
		foreach ( $releases as $release ) {
			if ( ! empty( $release['draft'] ) || ( ! $allow_prerelease && ! empty( $release['prerelease'] ) ) ) {
				continue;
			}
			$version = ltrim( sanitize_text_field( $release['tag_name'] ?? '' ), 'vV' );
			if ( ! preg_match( '/^\d+\.\d+\.\d+(?:[-+][0-9A-Za-z.-]+)?$/', $version ) ) { continue; }
			$selected = $release;
			break;
		}
		if ( ! $selected ) {
			$result = array( 'error' => __( 'Nessuna release pubblica valida trovata.', 'lusi-permute' ) );
			set_transient( self::TRANSIENT, $result, HOUR_IN_SECONDS );
			return $result;
		}
		$package = '';
		foreach ( (array) ( $selected['assets'] ?? array() ) as $asset ) {
			if ( 'lusi-permute.zip' === ( $asset['name'] ?? '' ) ) {
				$package = $asset['browser_download_url'] ?? '';
				break;
			}
		}
		if ( ! $package ) {
			$package = $selected['zipball_url'] ?? '';
		}
		$result = array(
			'version'      => ltrim( sanitize_text_field( $selected['tag_name'] ?? '' ), 'vV' ),
			'tag'          => sanitize_text_field( $selected['tag_name'] ?? '' ),
			'name'         => sanitize_text_field( $selected['name'] ?? '' ),
			'package'      => esc_url_raw( $package ),
			'url'          => esc_url_raw( $selected['html_url'] ?? self::REPOSITORY ),
			'published_at' => sanitize_text_field( $selected['published_at'] ?? '' ),
			'changelog'    => wp_kses_post( $selected['body'] ?? '' ),
		);
		delete_option( 'lusi_perm_update_error' );
		set_transient( self::TRANSIENT, $result, 6 * HOUR_IN_SECONDS );
		return $result;
	}

	public function inject_update( $transient ) {
		if ( ! is_object( $transient ) ) {
			$transient = new \stdClass();
		}
		$release = self::fetch();
		if ( empty( $release['version'] ) || empty( $release['package'] ) || ! version_compare( $release['version'], LUSI_PERMUTE_VERSION, '>' ) ) {
			return $transient;
		}
		$transient->response[ LUSI_PERMUTE_BASENAME ] = (object) array(
			'slug'         => 'lusi-permute',
			'plugin'       => LUSI_PERMUTE_BASENAME,
			'new_version'  => $release['version'],
			'url'          => $release['url'],
			'package'      => $release['package'],
			'tested'       => '7.0',
			'requires_php' => '7.4',
		);
		return $transient;
	}

	public function plugin_information( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || 'lusi-permute' !== $args->slug ) {
			return $result;
		}
		$release = self::fetch();
		return (object) array(
			'name'          => 'Lusi Permute',
			'slug'          => 'lusi-permute',
			'version'       => $release['version'] ?? LUSI_PERMUTE_VERSION,
			'author'        => '<a href="https://github.com/frattomella">Lusi</a>',
			'homepage'      => self::REPOSITORY,
			'requires'      => '6.4',
			'requires_php'  => '7.4',
			'download_link' => $release['package'] ?? '',
			'sections'      => array( 'description' => __( 'Gestione richieste di permuta e valutazione veicoli.', 'lusi-permute' ), 'changelog' => $release['changelog'] ?? '' ),
		);
	}

	public function clear_after_upgrade( $upgrader, $options ) {
		if ( 'plugin' === ( $options['type'] ?? '' ) ) {
			delete_transient( self::TRANSIENT );
		}
	}

	public function normalize_source( $source, $remote_source, $upgrader, $hook_extra ) {
		if ( ( $hook_extra['plugin'] ?? '' ) !== LUSI_PERMUTE_BASENAME || 'lusi-permute' === basename( untrailingslashit( $source ) ) ) { return $source; }
		global $wp_filesystem;
		$normalized = trailingslashit( $remote_source ) . 'lusi-permute/';
		if ( $wp_filesystem && $wp_filesystem->move( $source, $normalized, true ) ) { return $normalized; }
		return $source;
	}

	public static function clear_cache() {
		delete_transient( self::TRANSIENT );
		delete_site_transient( 'update_plugins' );
	}
}
