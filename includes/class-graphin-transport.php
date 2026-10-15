<?php
/**
 * Transport SMTP et normalisation des en-têtes.
 *
 * Le From est systématiquement ramené sur une adresse du domaine
 * (alignement SPF / DKIM) ; l'adresse du visiteur bascule en Reply-To.
 */

defined( 'ABSPATH' ) || exit;

class Graphin_Mailer_Transport {

	const ERROR_TRANSIENT = 'graphin_mailer_last_error';

	public static function init() {
		add_filter( 'wp_mail', array( __CLASS__, 'normalize_headers' ), 5 );
		add_filter( 'wp_mail_from', array( __CLASS__, 'from_email' ), 99 );
		add_filter( 'wp_mail_from_name', array( __CLASS__, 'from_name' ), 99 );
		add_action( 'phpmailer_init', array( __CLASS__, 'configure' ) );
		add_action( 'wp_mail_failed', array( __CLASS__, 'log_failure' ) );
	}

	/**
	 * Enfold, comme beaucoup de formulaires, transmet un en-tête From portant
	 * l'adresse du visiteur : le mail usurpe alors gmail.com, orange.fr, etc.
	 * On réécrit l'en-tête et on préserve la réponse via Reply-To.
	 */
	public static function normalize_headers( $args ) {
		$settings = Graphin_Mailer_Settings::get();

		if ( empty( $settings['force_from'] ) || ! is_email( $settings['from_email'] ) ) {
			return $args;
		}

		$headers = isset( $args['headers'] ) ? $args['headers'] : array();

		if ( ! is_array( $headers ) ) {
			$headers = explode( "\n", str_replace( "\r\n", "\n", $headers ) );
		}

		$clean         = array();
		$original_from = '';
		$has_reply_to  = false;

		foreach ( $headers as $header ) {
			$header = trim( $header );

			if ( '' === $header || false === strpos( $header, ':' ) ) {
				continue;
			}

			list( $name, $value ) = explode( ':', $header, 2 );
			$name = strtolower( trim( $name ) );

			if ( 'from' === $name ) {
				$original_from = trim( $value );
				continue;
			}

			if ( 'reply-to' === $name ) {
				$has_reply_to = true;
			}

			$clean[] = $header;
		}

		$clean[] = sprintf( 'From: %s <%s>', $settings['from_name'], $settings['from_email'] );

		if ( ! $has_reply_to && '' !== $original_from ) {
			$address = self::extract_address( $original_from );

			if ( '' !== $address && ! self::is_own_domain( $address, $settings['from_email'] ) ) {
				$clean[] = 'Reply-To: ' . $original_from;
			}
		}

		$args['headers'] = $clean;

		return $args;
	}

	public static function from_email( $email ) {
		$settings = Graphin_Mailer_Settings::get();

		return is_email( $settings['from_email'] ) ? $settings['from_email'] : $email;
	}

	public static function from_name( $name ) {
		$settings = Graphin_Mailer_Settings::get();

		return $settings['from_name'] ? $settings['from_name'] : $name;
	}

	/**
	 * Bascule PHPMailer en SMTP authentifié.
	 */
	public static function configure( $phpmailer ) {
		if ( ! Graphin_Mailer_Settings::is_ready() ) {
			return;
		}

		$settings = Graphin_Mailer_Settings::get();

		$phpmailer->isSMTP();
		$phpmailer->Host       = $settings['host'];
		$phpmailer->Port       = (int) $settings['port'];
		$phpmailer->SMTPSecure = $settings['secure'];
		$phpmailer->SMTPAuth   = true;
		$phpmailer->Username   = $settings['username'];
		$phpmailer->Password   = Graphin_Mailer_Settings::password();
		$phpmailer->CharSet    = 'UTF-8';
		$phpmailer->Timeout    = 20;

		// Enveloppe SMTP alignée sur le domaine : indispensable pour SPF.
		$phpmailer->setFrom( $settings['from_email'], $settings['from_name'], false );
		$phpmailer->Sender = $settings['from_email'];

		if ( ! empty( $settings['debug'] ) ) {
			$phpmailer->SMTPDebug   = 2;
			$phpmailer->Debugoutput = function ( $str ) {
				error_log( '[Graph\'in Mailer] SMTP : ' . trim( $str ) );
			};
		}
	}

	public static function log_failure( $error ) {
		$message = $error->get_error_message();

		error_log( '[Graph\'in Mailer] Échec d\'envoi : ' . $message );
		set_transient( self::ERROR_TRANSIENT, $message, HOUR_IN_SECONDS );
	}

	private static function extract_address( $value ) {
		if ( preg_match( '/<([^>]+)>/', $value, $matches ) ) {
			$address = trim( $matches[1] );
		} else {
			$address = trim( $value );
		}

		return is_email( $address ) ? $address : '';
	}

	private static function is_own_domain( $email, $reference ) {
		$suffix = strtolower( strrchr( $reference, '@' ) );

		return substr( strtolower( $email ), -strlen( $suffix ) ) === $suffix;
	}
}
