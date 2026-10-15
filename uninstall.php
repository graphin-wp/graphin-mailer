<?php
/**
 * Nettoyage à la suppression de l'extension.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$loader = WPMU_PLUGIN_DIR . '/graphin-mailer-loader.php';

if ( file_exists( $loader ) ) {
	unlink( $loader );
}

delete_option( 'graphin_mailer_settings' );
delete_option( 'graphin_mailer_key' );
delete_option( 'graphin_mailer_unlocked' );
delete_transient( 'graphin_mailer_last_error' );
