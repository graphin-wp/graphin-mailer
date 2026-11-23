<?php
/**
 * Nettoyage à la suppression de l'extension.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$loader = WPMU_PLUGIN_DIR . '/graphin-mailer-loader.php';

if ( file_exists( $loader ) ) {
	unlink( $loader );
}

// Copies de secours de wp-config.php faites par l'extension.
require_once __DIR__ . '/includes/class-graphin-config.php';
Graphin_Mailer_Config::purge_backups();

delete_option( 'graphin_mailer_settings' );
delete_option( 'graphin_mailer_version' );
delete_option( 'graphin_mailer_key' );
delete_option( 'graphin_mailer_unlocked' );
delete_transient( 'graphin_mailer_last_error' );
