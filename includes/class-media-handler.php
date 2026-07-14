<?php
namespace LusiPermute;

defined( 'ABSPATH' ) || exit;

class Media_Handler {
	private static $upload_subdir = '';

	public static function handle_files( $request ) {
		if ( empty( $_FILES['photos'] ) || empty( $_FILES['photos']['name'] ) ) {
			return array( 'uploaded' => array(), 'errors' => array() );
		}

		$files = self::normalize_files( $_FILES['photos'] );
		$slots = isset( $_POST['photo_slots'] ) ? (array) wp_unslash( $_POST['photo_slots'] ) : array();
		$max = min( 30, max( 1, absint( lusi_perm_setting( 'max_photos', 16 ) ) ) );
		$files = array_slice( $files, 0, $max );
		$uploaded = array();
		$errors = array();

		foreach ( $files as $index => $file ) {
			$slot = isset( $slots[ $index ] ) ? sanitize_key( $slots[ $index ] ) : 'additional';
			$result = self::handle_one( $file, $request, $slot );
			if ( is_wp_error( $result ) ) {
				$errors[] = $result->get_error_message();
				lusi_perm_log( 'error', 'Upload non riuscito', array( 'request_id' => $request['id'], 'error' => $result->get_error_message() ) );
			} else {
				$uploaded[] = $result;
			}
		}

		return compact( 'uploaded', 'errors' );
	}

	private static function normalize_files( $bag ) {
		$files = array();
		foreach ( (array) $bag['name'] as $index => $name ) {
			if ( ! $name ) {
				continue;
			}
			$files[] = array(
				'name'     => sanitize_file_name( $name ),
				'type'     => $bag['type'][ $index ] ?? '',
				'tmp_name' => $bag['tmp_name'][ $index ] ?? '',
				'error'    => $bag['error'][ $index ] ?? UPLOAD_ERR_NO_FILE,
				'size'     => $bag['size'][ $index ] ?? 0,
			);
		}
		return $files;
	}

	private static function handle_one( $file, $request, $slot ) {
		$original_name = $file['name'];
		if ( UPLOAD_ERR_OK !== (int) $file['error'] ) {
			return new \WP_Error( 'upload_error', sprintf( __( 'Caricamento non riuscito per %s.', 'lusi-permute' ), $file['name'] ) );
		}
		$max_bytes = max( 1, absint( lusi_perm_setting( 'max_file_size', 8 ) ) ) * MB_IN_BYTES;
		if ( (int) $file['size'] > $max_bytes ) {
			return new \WP_Error( 'too_large', sprintf( __( '%s supera la dimensione massima consentita.', 'lusi-permute' ), $file['name'] ) );
		}

		$allowed = self::allowed_mimes();
		$checked = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], $allowed );
		if ( empty( $checked['type'] ) || empty( $checked['ext'] ) ) {
			return new \WP_Error( 'invalid_type', sprintf( __( 'Il tipo di file di %s non è consentito.', 'lusi-permute' ), $file['name'] ) );
		}
		$file['name'] = wp_generate_uuid4() . '.' . $checked['ext'];

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		self::$upload_subdir = '/lusi-permute/' . wp_date( 'Y/m' ) . '/' . sanitize_file_name( strtolower( $request['request_code'] ) );
		add_filter( 'upload_dir', array( __CLASS__, 'filter_upload_dir' ) );
		$moved = wp_handle_upload( $file, array( 'test_form' => false, 'mimes' => $allowed ) );
		remove_filter( 'upload_dir', array( __CLASS__, 'filter_upload_dir' ) );

		if ( isset( $moved['error'] ) ) {
			return new \WP_Error( 'move_failed', $moved['error'] );
		}
		self::protect_directory( dirname( $moved['file'] ) );
		if ( 0 === strpos( $moved['type'], 'image/' ) ) {
			self::optimize_image( $moved['file'] );
		}

		$attachment_id = wp_insert_attachment(
			array(
				'post_mime_type' => $moved['type'],
				'post_title'     => sanitize_text_field( pathinfo( $original_name, PATHINFO_FILENAME ) ),
				'post_content'   => '',
				'post_status'    => 'inherit',
			),
			$moved['file']
		);
		if ( ! is_wp_error( $attachment_id ) ) {
			wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $moved['file'] ) );
		} else {
			$attachment_id = 0;
		}

		global $wpdb;
		$tables = Database::tables();
		$wpdb->insert(
			$tables['attachments'],
			array(
				'request_id'   => $request['id'],
				'attachment_id'=> $attachment_id,
				'file_type'    => 0 === strpos( $moved['type'], 'image/' ) ? 'photo' : 'document',
				'slot'         => $slot,
				'file_name'    => wp_basename( $moved['file'] ),
				'file_path'    => $moved['file'],
				'file_url'     => $moved['url'],
				'mime_type'    => $moved['type'],
				'file_size'    => filesize( $moved['file'] ),
				'created_at'   => current_time( 'mysql' ),
			)
		);
		Database::add_activity( $request['id'], 'attachment_uploaded', sprintf( __( 'Allegato caricato: %s', 'lusi-permute' ), $original_name ) );
		return array( 'id' => (int) $wpdb->insert_id, 'slot' => $slot, 'url' => $moved['url'], 'type' => $moved['type'] );
	}

	public static function filter_upload_dir( $dirs ) {
		$dirs['subdir'] = self::$upload_subdir;
		$dirs['path'] = $dirs['basedir'] . self::$upload_subdir;
		$dirs['url'] = $dirs['baseurl'] . self::$upload_subdir;
		return $dirs;
	}

	private static function allowed_mimes() {
		$map = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'webp'         => 'image/webp',
			'heic|heif'    => 'image/heic',
			'pdf'          => 'application/pdf',
		);
		$requested = array_filter( array_map( 'trim', explode( ',', strtolower( (string) lusi_perm_setting( 'allowed_types', 'jpg,jpeg,png,webp,pdf' ) ) ) ) );
		$allowed = array();
		foreach ( $map as $extensions => $mime ) {
			if ( array_intersect( explode( '|', $extensions ), $requested ) ) {
				$allowed[ $extensions ] = $mime;
			}
		}
		return $allowed;
	}

	private static function optimize_image( $path ) {
		$editor = wp_get_image_editor( $path );
		if ( is_wp_error( $editor ) ) {
			return;
		}
		$size = $editor->get_size();
		if ( ! empty( $size['width'] ) && ( $size['width'] > 2000 || $size['height'] > 2000 ) ) {
			$editor->resize( 2000, 2000, false );
		}
		$editor->set_quality( 82 );
		$editor->save( $path );
	}

	private static function protect_directory( $dir ) {
		if ( ! is_dir( $dir ) ) {
			return;
		}
		$index = trailingslashit( $dir ) . 'index.php';
		if ( ! file_exists( $index ) ) {
			@file_put_contents( $index, "<?php\n// Silence is golden.\n" );
		}
		$htaccess = trailingslashit( $dir ) . '.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			@file_put_contents( $htaccess, "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar)$\">\nRequire all denied\n</FilesMatch>\n" );
		}
	}
}
