<?php
/**
 * Réglages non sensibles (hébergeur, port, expéditeur) stockés en option.
 * Le mot de passe, lui, ne transite jamais par cette classe en clair.
 */

defined( 'ABSPATH' ) || exit;

class Graphin_Mailer_Settings {

	const OPTION = 'graphin_mailer_settings';

	/**
	 * Préréglages serveur proposés dans l'interface.
	 */
	public static function presets() {
		return array(
			'ovh'       => array(
				'label'  => 'OVH — mutualisé / MX Plan',
				'host'   => 'ssl0.ovh.net',
				'port'   => 465,
				'secure' => 'ssl',
			),
			'ovh_pro'   => array(
				'label'  => 'OVH — Email Pro',
				'host'   => 'pro1.mail.ovh.net',
				'port'   => 587,
				'secure' => 'tls',
			),
			'ovh_exch'  => array(
				'label'  => 'OVH — Exchange',
				'host'   => 'ex.mail.ovh.net',
				'port'   => 587,
				'secure' => 'tls',
			),
			'gmail'     => array(
				'label'  => 'Google Workspace / Gmail',
				'host'   => 'smtp.gmail.com',
				'port'   => 587,
				'secure' => 'tls',
			),
			'custom'    => array(
				'label'  => 'Autre serveur (saisie manuelle)',
				'host'   => '',
				'port'   => 587,
				'secure' => 'tls',
			),
		);
	}

	public static function defaults() {
		return array(
			'preset'      => 'ovh',
			'host'        => 'ssl0.ovh.net',
			'port'        => 465,
			'secure'      => 'ssl',
			'username'    => '',
			'from_email'  => '',
			'from_name'   => '',
			'force_from'  => 1,
			'debug'       => 0,
		);
	}

	public static function get() {
		return wp_parse_args( get_option( self::OPTION, array() ), self::defaults() );
	}

	public static function save( array $values ) {
		update_option( self::OPTION, wp_parse_args( $values, self::defaults() ), false );
	}

	/**
	 * Mot de passe déchiffré à la volée. Jamais stocké en clair.
	 */
	public static function password() {
		return Graphin_Mailer_Crypto::decrypt( Graphin_Mailer_Config::get_secret() );
	}

	/**
	 * Le transport est-il exploitable en l'état ?
	 */
	public static function is_ready() {
		$settings = self::get();

		return $settings['host'] && $settings['username'] && is_email( $settings['from_email'] ) && self::password();
	}
}
