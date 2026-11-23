<?php
/**
 * Lecture et écriture de la constante chiffrée dans wp-config.php.
 *
 * Une copie de secours est faite avant toute modification. Elle n'est jamais
 * lisible depuis le web : rangée hors de la racine web quand c'est possible,
 * et toujours sous un nom en .php dont la première ligne arrête PHP. Une seule
 * copie est gardée, celle d'avant la dernière écriture réussie.
 */

defined( 'ABSPATH' ) || exit;

class Graphin_Mailer_Config {

	const CONSTANT = 'GRAPHIN_SMTP_PASS_ENC';

	const VERSION_OPTION = 'graphin_mailer_version';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_upgrade' ) );
	}

	/**
	 * Une fois par version : supprime les copies .bak laissées en clair par la 1.1.0.
	 */
	public static function maybe_upgrade() {
		if ( get_option( self::VERSION_OPTION ) === GRAPHIN_MAILER_VERSION ) {
			return;
		}

		array_map( 'wp_delete_file', self::legacy_backups() );
		update_option( self::VERSION_OPTION, GRAPHIN_MAILER_VERSION );
	}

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

		// Suppression de la définition existante.
		$updated = preg_replace(
			'/^[\t ]*(?:\/\/ Graph\'in Mailer.*\R)?[\t ]*define\(\s*[\'"]' . self::CONSTANT . '[\'"].*?\);[\t ]*\R?(?:[\t ]*\R)?/m',
			'',
			$contents
		);

		if ( '' !== $payload ) {
			$line = "// Graph'in Mailer — mot de passe SMTP chiffré. Ne pas modifier à la main.\n"
				. "define( '" . self::CONSTANT . "', '" . addslashes( $payload ) . "' );\n\n";

			// Insertion juste avant le chargement de wp-settings.php.
			if ( preg_match( '/^[\t ]*(?:require_once|require|include_once|include)[^\n]*wp-settings\.php[^\n]*$/m', $updated, $match, PREG_OFFSET_CAPTURE ) ) {
				$offset  = $match[0][1];
				$updated = substr( $updated, 0, $offset ) . $line . substr( $updated, $offset );
			} else {
				return new WP_Error(
					'no_anchor',
					'Structure de wp-config.php inhabituelle : la ligne de chargement de wp-settings.php est absente.'
				);
			}
		}

		if ( $updated === $contents ) {
			return true;
		}

		$backup = self::write_backup( $file, $contents );

		if ( ! $backup ) {
			return new WP_Error(
				'backup_failed',
				'Copie de secours de wp-config.php impossible (espace disque plein ?). Le fichier n\'a pas été modifié.'
			);
		}

		if ( strlen( $updated ) !== file_put_contents( $file, $updated, LOCK_EX ) ) {
			return new WP_Error(
				'write_failed',
				'Écriture de wp-config.php impossible ou incomplète. Copie de secours : ' . $backup
			);
		}

		self::purge_backups( $backup );

		return true;
	}

	/**
	 * Copies .bak laissées à côté de wp-config.php par la 1.1.0, servies en clair.
	 *
	 * @return string[]
	 */
	public static function legacy_backups() {
		$file  = self::locate();
		$found = $file ? glob( dirname( $file ) . '/wp-config-graphin-*.bak' ) : false;

		return $found ? $found : array();
	}

	/**
	 * Supprime toutes les copies de secours, sauf $keep.
	 */
	public static function purge_backups( $keep = '' ) {
		$file = self::locate();

		if ( ! $file ) {
			return;
		}

		$paths = array_merge( self::legacy_backups(), self::backup_paths( $file ) );

		array_map( 'wp_delete_file', array_diff( $paths, array( $keep ) ) );
	}

	/**
	 * Emplacements possibles de la copie, du plus sûr au moins sûr : le parent de
	 * la racine web (hors d'atteinte du navigateur), puis le dossier de wp-config.php.
	 * Le nom est propre à chaque installation : plusieurs sites peuvent partager le
	 * même dossier parent chez un hébergeur mutualisé.
	 *
	 * @return string[]
	 */
	private static function backup_paths( $file ) {
		$dirs = array();
		$root = empty( $_SERVER['DOCUMENT_ROOT'] ) ? false : realpath( wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) );

		if ( $root && dirname( $root ) !== $root ) {
			$dirs[] = dirname( $root );
		}

		$dirs[] = dirname( $file );
		$name   = '/wp-config-graphin-' . substr( md5( $file ), 0, 8 ) . '.php';

		return array_map(
			function ( $dir ) use ( $name ) {
				return $dir . $name;
			},
			array_unique( $dirs )
		);
	}

	/**
	 * Écrit la copie de secours et renvoie son chemin, ou une chaîne vide.
	 */
	private static function write_backup( $file, $contents ) {
		// Appelée par le web, la copie s'arrête à la première ligne : rien ne s'affiche.
		$guard = '<?php exit; /* Copie de wp-config.php faite par Graph\'in Mailer le ' . gmdate( 'd/m/Y H:i' ) . ' UTC.'
			. ' Pour restaurer : retirer cette ligne et remettre le reste dans ' . str_replace( '*/', '', $file ) . ' */ ?>' . "\n";
		$data  = $guard . $contents;

		foreach ( self::backup_paths( $file ) as $path ) {
			if ( ! @is_writable( dirname( $path ) ) ) {
				continue;
			}

			if ( strlen( $data ) === @file_put_contents( $path, $data, LOCK_EX ) ) {
				@chmod( $path, fileperms( $file ) & 0777 );

				return $path;
			}

			wp_delete_file( $path );
		}

		return '';
	}
}
