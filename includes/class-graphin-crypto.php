<?php
/**
 * Chiffrement AES-256-CBC avec signature HMAC.
 *
 * La clé est générée aléatoirement à la première utilisation et conservée
 * en base de données. Le message chiffré, lui, est écrit dans wp-config.php.
 * Les deux moitiés du secret vivent donc dans deux stockages distincts.
 */

defined( 'ABSPATH' ) || exit;

class Graphin_Mailer_Crypto {

	const KEY_OPTION = 'graphin_mailer_key';
	const CIPHER     = 'aes-256-cbc';

	/**
	 * Récupère la clé binaire, la crée si nécessaire.
	 */
	private static function key() {
		$stored = get_option( self::KEY_OPTION );

		if ( ! $stored ) {
			$stored = base64_encode( random_bytes( 32 ) );
			add_option( self::KEY_OPTION, $stored, '', 'no' );
		}

		return base64_decode( $stored );
	}

	/**
	 * Chiffre une chaîne. Retourne une charge utile base64 : iv + hmac + données.
	 */
	public static function encrypt( $plaintext ) {
		if ( '' === $plaintext ) {
			return '';
		}

		$key  = self::key();
		$iv   = random_bytes( 16 );
		$data = openssl_encrypt( $plaintext, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv );

		if ( false === $data ) {
			return '';
		}

		$hmac = hash_hmac( 'sha256', $iv . $data, $key, true );

		return base64_encode( $iv . $hmac . $data );
	}

	/**
	 * Déchiffre une charge utile produite par encrypt().
	 */
	public static function decrypt( $payload ) {
		if ( ! $payload ) {
			return '';
		}

		$raw = base64_decode( $payload, true );

		if ( false === $raw || strlen( $raw ) <= 48 ) {
			return '';
		}

		$key  = self::key();
		$iv   = substr( $raw, 0, 16 );
		$hmac = substr( $raw, 16, 32 );
		$data = substr( $raw, 48 );

		if ( ! hash_equals( hash_hmac( 'sha256', $iv . $data, $key, true ), $hmac ) ) {
			return '';
		}

		$plaintext = openssl_decrypt( $data, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv );

		return false === $plaintext ? '' : $plaintext;
	}
}
