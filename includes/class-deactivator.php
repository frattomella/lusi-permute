<?php
namespace LusiPermute;

defined( 'ABSPATH' ) || exit;

class Deactivator {
	public static function deactivate() {
		wp_clear_scheduled_hook( 'lusi_perm_daily_cleanup' );
		flush_rewrite_rules();
	}
}

