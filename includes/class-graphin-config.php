<?php
/**
 * Lecture et écriture de la constante chiffrée dans wp-config.php.
 *
 * Une sauvegarde horodatée est créée avant toute modification.
 */

defined( 'ABSPATH' ) || exit;

class Graphin_Mailer_Config {

	const CONSTANT = 'GRAPHIN_SMTP_PASS_ENC';

	/**
	 * Localise wp-config.php (racine du site ou dossier parent).
	 */
	public static function locate() {
		$candidates = array(
			ABSPATH . 'wp-config.php',
			dirname( ABSPATH ) . '/wp-config.php',
		);

		foreach ( $candidates as $path ) {
			if ( file_exists( $path ) ) {
				// On écarte le wp-config.php du dossier parent s'il appartient
				// à une autre installation WordPress.
				if ( ABSPATH . 'wp-config.php' !== $path && file_exists( dirname( ABSPATH ) . '/wp-settings.php' ) ) {
					continue;
				}

				return $path;
			}
		}

		return '';
	}

	/**
	 * Le fichier est-il modifiable par PHP ?
	 */
	public static function is_writable() {
		$file = self::locate();

		return $file && is_writable( $file );
	}

	/**
	 * Valeur chiffrée actuellement en place.
	 */
	public static function get_secret() {
		return defined( self::CONSTANT ) ? constant( self::CONSTANT ) : '';
	}

	/**
	 * Écrit (ou remplace) la constante. Passer une chaîne vide pour la retirer.
	 *
	 * @return true|WP_Error
	 */
	public static function write_secret( $payload ) {
		$file = self::locate();

		if ( ! $file ) {
			return new WP_Error( 'not_found', 'Le fichier wp-config.php est introuvable.' );
		}

		if ( ! is_writable( $file ) ) {
			return new WP_Error(
				'not_writable',
				'Le fichier wp-config.php n\'est pas accessible en écriture. Passez-le temporairement en 644 puis réessayez.'
			);
		}

		$contents = file_get_contents( $file );

		if ( false === $contents ) {
			return new WP_Error( 'read_failed', 'Lecture de wp-config.php impossible.' );
		}

		// Sauvegarde avant toute modification.
		copy( $file, dirname( $file ) . '/wp-config-graphin-' . gmdate( 'YmdHis' ) . '.bak' );

		// Suppression de la définition existante.
		$contents = preg_replace(
			'/^[\t ]*(?:\/\/ Graph\'in Mailer.*\R)?[\t ]*define\(\s*[\'"]' . self::CONSTANT . '[\'"].*?\);[\t ]*\R?/m',
			'',
			$contents
		);

		if ( '' !== $payload ) {
			$line = "// Graph'in Mailer — mot de passe SMTP chiffré. Ne pas modifier à la main.\n"
				. "define( '" . self::CONSTANT . "', '" . addslashes( $payload ) . "' );\n\n";

			// Insertion juste avant le chargement de wp-settings.php.
			if ( preg_match( '/^[\t ]*(?:require_once|require|include_once|include)[^\n]*wp-settings\.php[^\n]*$/m', $contents, $match, PREG_OFFSET_CAPTURE ) ) {
				$offset   = $match[0][1];
				$contents = substr( $contents, 0, $offset ) . $line . substr( $contents, $offset );
			} else {
				return new WP_Error(
					'no_anchor',
					'Structure de wp-config.php inhabituelle : la ligne de chargement de wp-settings.php est absente.'
				);
			}
		}

		$written = file_put_contents( $file, $contents, LOCK_EX );

		if ( false === $written ) {
			return new WP_Error( 'write_failed', 'Écriture de wp-config.php impossible.' );
		}

		return true;
	}
}
