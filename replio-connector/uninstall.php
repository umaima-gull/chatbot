<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

foreach ( array( 'replio_url', 'replio_token', 'replio_public_key', 'replio_widget_url', 'replio_last_sync' ) as $name ) {
	delete_option( $name );
}