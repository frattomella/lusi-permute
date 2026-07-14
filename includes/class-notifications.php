<?php
namespace LusiPermute;

defined( 'ABSPATH' ) || exit;

class Notifications {
	public function request_created( $request ) {
		try {
			return ( new Email() )->send_notifications( $request );
		} catch ( \Throwable $error ) {
			lusi_perm_log( 'error', 'Errore notifiche', array( 'request_id' => $request['id'], 'error' => $error->getMessage() ) );
			return array( 'admin' => false, 'customer' => false );
		}
	}
}

