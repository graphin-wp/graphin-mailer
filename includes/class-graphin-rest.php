<?php
/**
 * API REST de configuration : permet de régler l'extension à distance,
 * sans passer par l'interface d'administration.
 *
 * Sécurité :
 * - authentification native de WordPress (mot de passe d'application, qui
 *   n'est disponible qu'en HTTPS) ;
 * - capacité manage_options exigée sur chaque route ;
 * - le mot de passe SMTP n'est jamais renvoyé, seulement son état ;
 * - les routes ne modifient jamais les formulaires du site ni l'adresse
 *   qui reçoit les demandes des visiteurs.
 */

defined( 'ABSPATH' ) || exit;

class Graphin_Mailer_Rest {

	const NAMESPACE_ID = 'graphin-mailer/v1';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	public static function register_routes() {
		register_rest_route(
			self::NAMESPACE_ID,
			'/status',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'status' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			)
		);

		register_rest_route(
			self::NAMESPACE_ID,
			'/configure',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'configure' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
				'args'                => array(
					'preset'     => array( 'type' => 'string' ),
					'host'       => array( 'type' => 'string' ),
					'port'       => array( 'type' => 'integer' ),
					'secure'     => array(
						'type' => 'string',
						'enum' => array( 'ssl', 'tls' ),
					),
					'username'   => array( 'type' => 'string' ),
					'password'   => array( 'type' => 'string' ),
					'from_email' => array( 'type' => 'string' ),
					'from_name'  => array( 'type' => 'string' ),
					'force_from' => array( 'type' => 'boolean' ),
					'debug'      => array( 'type' => 'boolean' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_ID,
			'/test',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'send_test' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
				'args'                => array(
					'to' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
	}

	public static function can_manage() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Réglages actuels, sans aucun secret.
	 */
	private static function snapshot() {
		$settings = Graphin_Mailer_Settings::get();

		return array(
			'version'               => GRAPHIN_MAILER_VERSION,
			'ready'                 => (bool) Graphin_Mailer_Settings::is_ready(),
			'has_password'          => (bool) Graphin_Mailer_Config::get_secret(),
			'wp_config_writable'    => (bool) Graphin_Mailer_Config::is_writable(),
			'exposed_backups'       => count( Graphin_Mailer_Config::legacy_backups() ),
			'preset'                => $settings['preset'],
			'host'                  => $settings['host'],
			'port'                  => (int) $settings['port'],
			'secure'                => $settings['secure'],
			'username'              => $settings['username'],
			'from_email'            => $settings['from_email'],
			'from_name'             => $settings['from_name'],
			'force_from'            => (bool) $settings['force_from'],
			'debug'                 => (bool) $settings['debug'],
		);
	}

	public static function status() {
		return rest_ensure_response( self::snapshot() );
	}

	/**
	 * Enregistre les réglages. Seuls les champs transmis sont modifiés.
	 */
	public static function configure( WP_REST_Request $request ) {
		$current = Graphin_Mailer_Settings::get();
		$values  = $current;

		if ( null !== $request->get_param( 'preset' ) ) {
			$preset = sanitize_key( $request->get_param( 'preset' ) );

			if ( ! array_key_exists( $preset, Graphin_Mailer_Settings::presets() ) ) {
				return new WP_Error( 'graphin_bad_preset', 'Préréglage inconnu.', array( 'status' => 400 ) );
			}

			$values['preset'] = $preset;

			// Un préréglage connu fixe serveur, port et chiffrement, sauf si
			// la requête les précise explicitement.
			$known = Graphin_Mailer_Settings::presets()[ $preset ];

			if ( 'custom' !== $preset ) {
				$values['host']   = $known['host'];
				$values['port']   = $known['port'];
				$values['secure'] = $known['secure'];
			}
		}

		if ( null !== $request->get_param( 'host' ) ) {
			$values['host'] = sanitize_text_field( $request->get_param( 'host' ) );
		}

		if ( null !== $request->get_param( 'port' ) ) {
			$values['port'] = absint( $request->get_param( 'port' ) );
		}

		if ( null !== $request->get_param( 'secure' ) ) {
			$values['secure'] = in_array( $request->get_param( 'secure' ), array( 'ssl', 'tls' ), true ) ? $request->get_param( 'secure' ) : 'tls';
		}

		if ( null !== $request->get_param( 'username' ) ) {
			$values['username'] = sanitize_text_field( $request->get_param( 'username' ) );
		}

		if ( null !== $request->get_param( 'from_email' ) ) {
			$from = sanitize_email( $request->get_param( 'from_email' ) );

			if ( ! is_email( $from ) ) {
				return new WP_Error( 'graphin_bad_from', 'Adresse d\'expéditeur invalide.', array( 'status' => 400 ) );
			}

			$values['from_email'] = $from;
		}

		if ( null !== $request->get_param( 'from_name' ) ) {
			$values['from_name'] = sanitize_text_field( $request->get_param( 'from_name' ) );
		}

		if ( null !== $request->get_param( 'force_from' ) ) {
			$values['force_from'] = $request->get_param( 'force_from' ) ? 1 : 0;
		}

		if ( null !== $request->get_param( 'debug' ) ) {
			$values['debug'] = $request->get_param( 'debug' ) ? 1 : 0;
		}

		if ( empty( $values['host'] ) || empty( $values['port'] ) ) {
			return new WP_Error( 'graphin_bad_server', 'Serveur ou port manquant.', array( 'status' => 400 ) );
		}

		$password = $request->get_param( 'password' );

		// Le mot de passe est traité en premier : si wp-config.php n'est pas
		// modifiable, rien n'est enregistré et le site reste dans son état.
		if ( is_string( $password ) && '' !== trim( $password ) ) {
			$written = Graphin_Mailer_Config::write_secret( Graphin_Mailer_Crypto::encrypt( trim( $password ) ) );

			if ( is_wp_error( $written ) ) {
				$written->add_data( array( 'status' => 500 ) );

				return $written;
			}
		}

		Graphin_Mailer_Settings::save( $values );

		return rest_ensure_response( self::snapshot() );
	}

	/**
	 * Envoie un mail de test et renvoie le résultat.
	 */
	public static function send_test( WP_REST_Request $request ) {
		$to = sanitize_email( $request->get_param( 'to' ) );

		if ( ! is_email( $to ) ) {
			return new WP_Error( 'graphin_bad_to', 'Adresse de test invalide.', array( 'status' => 400 ) );
		}

		delete_transient( Graphin_Mailer_Transport::ERROR_TRANSIENT );

		$sent = wp_mail(
			$to,
			'Test d\'envoi — ' . get_bloginfo( 'name' ),
			"Ce message confirme que le transport SMTP est opérationnel.\n\nSite : " . home_url() . "\nDate : " . current_time( 'd/m/Y H:i' ),
			array( 'Content-Type: text/plain; charset=UTF-8' )
		);

		$error = $sent ? '' : (string) get_transient( Graphin_Mailer_Transport::ERROR_TRANSIENT );

		return rest_ensure_response(
			array(
				'sent'  => (bool) $sent,
				'to'    => $to,
				'error' => $error,
			)
		);
	}
}
