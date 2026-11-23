<?php
/**
 * Interface de réglages — Réglages > Envoi des mails.
 */

defined( 'ABSPATH' ) || exit;

class Graphin_Mailer_Admin {

	const SLUG = 'graphin-mailer';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 80 );
		add_action( 'admin_notices', array( __CLASS__, 'setup_notice' ) );
	}

	/**
	 * URL de la page de réglages.
	 */
	public static function url() {
		return admin_url( 'options-general.php?page=' . self::SLUG );
	}

	/**
	 * Point d'entrée permanent dans la barre d'outils : l'extension étant
	 * masquée de la liste, c'est le raccourci visible en toutes circonstances.
	 */
	public static function admin_bar( $bar ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$ready = Graphin_Mailer_Settings::is_ready();

		$bar->add_node(
			array(
				'id'    => 'graphin-mailer',
				'title' => '<span class="ab-icon dashicons dashicons-email-alt" style="top:2px"></span>'
					. '<span class="ab-label">Envoi des mails</span>'
					. ( $ready ? '' : ' <span style="color:#ffb900">●</span>' ),
				'href'  => self::url(),
				'meta'  => array(
					'title' => $ready ? 'Transport SMTP configuré' : 'Transport SMTP à configurer',
				),
			)
		);
	}

	/**
	 * Rappel tant que le transport n'est pas opérationnel.
	 */
	public static function setup_notice() {
		if ( ! current_user_can( 'manage_options' ) || Graphin_Mailer_Settings::is_ready() ) {
			return;
		}

		$screen = get_current_screen();

		if ( $screen && 'settings_page_' . self::SLUG === $screen->id ) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p><strong>Graph\'in Mailer</strong> — le transport SMTP n\'est pas encore configuré, les mails du site partent toujours en PHP non authentifié. <a href="%s">Renseigner le serveur et les identifiants</a>.</p></div>',
			esc_url( self::url() )
		);
	}

	public static function menu() {
		add_options_page(
			'Envoi des mails',
			'Envoi des mails',
			'manage_options',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	private static function notice( $type, $message ) {
		printf(
			'<div class="notice notice-%s"><p>%s</p></div>',
			esc_attr( $type ),
			wp_kses_post( $message )
		);
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$notices = array();

		if ( isset( $_POST['graphin_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['graphin_nonce'] ), 'graphin_mailer' ) ) {
			$action = isset( $_POST['graphin_action'] ) ? sanitize_key( $_POST['graphin_action'] ) : '';

			if ( 'save' === $action ) {
				$notices = self::handle_save();
			} elseif ( 'test' === $action ) {
				$notices = self::handle_test();
			} elseif ( 'uninstall' === $action ) {
				$notices = self::handle_uninstall();
			}
		}

		$settings   = Graphin_Mailer_Settings::get();
		$presets    = Graphin_Mailer_Settings::presets();
		$has_secret = (bool) Graphin_Mailer_Config::get_secret();
		?>
		<div class="wrap">
			<h1>Envoi des mails</h1>
			<p class="description" style="max-width:60em">
				Tous les mails sortants du site (formulaires, comptes, commandes) transitent par le serveur
				SMTP renseigné ci-dessous. Le mot de passe est chiffré puis écrit dans <code>wp-config.php</code> ;
				la clé de déchiffrement reste en base de données. Aucun des deux stockages ne suffit seul.
			</p>

			<?php
			foreach ( $notices as $notice ) {
				self::notice( $notice[0], $notice[1] );
			}

			if ( ! Graphin_Mailer_Config::is_writable() ) {
				self::notice(
					'warning',
					'Le fichier <code>wp-config.php</code> n\'est pas accessible en écriture : l\'enregistrement du mot de passe échouera. Passez-le temporairement en droits 644.'
				);
			}

			$exposed = array_map( 'basename', Graphin_Mailer_Config::legacy_backups() );

			if ( $exposed ) {
				self::notice(
					'error',
					'Copies de <code>wp-config.php</code> téléchargeables depuis le web, que l\'extension n\'a pas pu supprimer : <code>'
					. esc_html( implode( ', ', $exposed ) )
					. '</code>. Supprimez-les par FTP.'
				);
			}
			?>

			<form method="post">
				<?php wp_nonce_field( 'graphin_mailer', 'graphin_nonce' ); ?>
				<input type="hidden" name="graphin_action" value="save">

				<h2 class="title">Serveur d'envoi</h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="graphin-preset">Hébergeur</label></th>
						<td>
							<select name="preset" id="graphin-preset">
								<?php foreach ( $presets as $key => $preset ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>"
										data-host="<?php echo esc_attr( $preset['host'] ); ?>"
										data-port="<?php echo esc_attr( $preset['port'] ); ?>"
										data-secure="<?php echo esc_attr( $preset['secure'] ); ?>"
										<?php selected( $settings['preset'], $key ); ?>>
										<?php echo esc_html( $preset['label'] ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<p class="description">Le choix pré-remplit les trois champs suivants, modifiables à la main.</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="graphin-host">Serveur SMTP</label></th>
						<td><input type="text" class="regular-text" id="graphin-host" name="host" value="<?php echo esc_attr( $settings['host'] ); ?>" required></td>
					</tr>
					<tr>
						<th scope="row"><label for="graphin-port">Port</label></th>
						<td><input type="number" class="small-text" id="graphin-port" name="port" value="<?php echo esc_attr( $settings['port'] ); ?>" required></td>
					</tr>
					<tr>
						<th scope="row"><label for="graphin-secure">Chiffrement</label></th>
						<td>
							<select name="secure" id="graphin-secure">
								<option value="ssl" <?php selected( $settings['secure'], 'ssl' ); ?>>SSL — port 465</option>
								<option value="tls" <?php selected( $settings['secure'], 'tls' ); ?>>STARTTLS — port 587</option>
							</select>
						</td>
					</tr>
				</table>

				<h2 class="title">Identifiants</h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="graphin-username">Adresse du compte</label></th>
						<td>
							<input type="text" class="regular-text" id="graphin-username" name="username" value="<?php echo esc_attr( $settings['username'] ); ?>" required>
							<p class="description">Chez OVH, l'adresse complète de la boîte mail.</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="graphin-password">Mot de passe</label></th>
						<td>
							<input type="password" class="regular-text" id="graphin-password" name="password" autocomplete="new-password"
								placeholder="<?php echo $has_secret ? 'Enregistré — laisser vide pour conserver' : 'Mot de passe de la boîte mail'; ?>">
							<p class="description">
								<?php if ( $has_secret ) : ?>
									Un mot de passe chiffré est en place. Ne remplissez ce champ que pour le remplacer.
								<?php else : ?>
									Chiffré en AES-256 avant écriture, jamais conservé en clair.
								<?php endif; ?>
							</p>
						</td>
					</tr>
				</table>

				<h2 class="title">Expéditeur</h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="graphin-from-email">Adresse affichée</label></th>
						<td><input type="email" class="regular-text" id="graphin-from-email" name="from_email" value="<?php echo esc_attr( $settings['from_email'] ); ?>" required></td>
					</tr>
					<tr>
						<th scope="row"><label for="graphin-from-name">Nom affiché</label></th>
						<td><input type="text" class="regular-text" id="graphin-from-name" name="from_name" value="<?php echo esc_attr( $settings['from_name'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row">Options</th>
						<td>
							<label>
								<input type="checkbox" name="force_from" value="1" <?php checked( $settings['force_from'], 1 ); ?>>
								Forcer l'expéditeur et basculer l'adresse du visiteur en <em>Reply-To</em>
							</label>
							<p class="description">Indispensable avec les formulaires Enfold, qui transmettent l'adresse du visiteur en expéditeur.</p>
							<br>
							<label>
								<input type="checkbox" name="debug" value="1" <?php checked( $settings['debug'], 1 ); ?>>
								Journaliser le dialogue SMTP dans <code>debug.log</code>
							</label>
						</td>
					</tr>
				</table>

				<?php submit_button( 'Enregistrer' ); ?>
			</form>

			<hr>

			<h2 class="title">Test d'envoi</h2>
			<form method="post">
				<?php wp_nonce_field( 'graphin_mailer', 'graphin_nonce' ); ?>
				<input type="hidden" name="graphin_action" value="test">
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="graphin-test-to">Destinataire</label></th>
						<td>
							<input type="email" class="regular-text" id="graphin-test-to" name="test_to"
								value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>" required>
						</td>
					</tr>
				</table>
				<?php submit_button( 'Envoyer le test', 'secondary' ); ?>
			</form>

			<hr>

			<h2 class="title">Désinstallation</h2>
			<p class="description" style="max-width:60em">
				L'extension est volontairement masquée de la liste des extensions et chargée par un fichier
				<code>mu-plugins/graphin-mailer-loader.php</code>. Ce bouton retire ce chargeur, efface le mot de passe
				de <code>wp-config.php</code> et rend l'extension à nouveau visible et désactivable.
			</p>
			<form method="post" onsubmit="return confirm('Retirer le chargeur permanent et effacer le mot de passe enregistré ?');">
				<?php wp_nonce_field( 'graphin_mailer', 'graphin_nonce' ); ?>
				<input type="hidden" name="graphin_action" value="uninstall">
				<?php submit_button( 'Tout retirer', 'delete', 'submit', true ); ?>
			</form>
		</div>

		<script>
		( function () {
			var preset = document.getElementById( 'graphin-preset' );
			if ( ! preset ) { return; }
			preset.addEventListener( 'change', function () {
				var option = preset.options[ preset.selectedIndex ];
				if ( ! option.dataset.host ) { return; }
				document.getElementById( 'graphin-host' ).value   = option.dataset.host;
				document.getElementById( 'graphin-port' ).value   = option.dataset.port;
				document.getElementById( 'graphin-secure' ).value = option.dataset.secure;
			} );
		}() );
		</script>
		<?php
	}

	private static function handle_save() {
		$notices = array();

		Graphin_Mailer_Settings::save(
			array(
				'preset'     => sanitize_key( $_POST['preset'] ),
				'host'       => sanitize_text_field( wp_unslash( $_POST['host'] ) ),
				'port'       => absint( $_POST['port'] ),
				'secure'     => in_array( $_POST['secure'], array( 'ssl', 'tls' ), true ) ? $_POST['secure'] : 'tls',
				'username'   => sanitize_text_field( wp_unslash( $_POST['username'] ) ),
				'from_email' => sanitize_email( wp_unslash( $_POST['from_email'] ) ),
				'from_name'  => sanitize_text_field( wp_unslash( $_POST['from_name'] ) ),
				'force_from' => empty( $_POST['force_from'] ) ? 0 : 1,
				'debug'      => empty( $_POST['debug'] ) ? 0 : 1,
			)
		);

		$password = isset( $_POST['password'] ) ? trim( wp_unslash( $_POST['password'] ) ) : '';

		if ( '' !== $password ) {
			$written = Graphin_Mailer_Config::write_secret( Graphin_Mailer_Crypto::encrypt( $password ) );

			if ( is_wp_error( $written ) ) {
				$notices[] = array( 'error', $written->get_error_message() );
			} else {
				$notices[] = array( 'success', 'Réglages enregistrés et mot de passe chiffré dans wp-config.php.' );
			}
		} else {
			$notices[] = array( 'success', 'Réglages enregistrés.' );
		}

		return $notices;
	}

	private static function handle_test() {
		$to = sanitize_email( wp_unslash( $_POST['test_to'] ) );

		if ( ! is_email( $to ) ) {
			return array( array( 'error', 'Adresse de test invalide.' ) );
		}

		delete_transient( Graphin_Mailer_Transport::ERROR_TRANSIENT );

		$sent = wp_mail(
			$to,
			'Test d\'envoi — ' . get_bloginfo( 'name' ),
			"Ce message confirme que le transport SMTP est opérationnel.\n\nSite : " . home_url() . "\nDate : " . current_time( 'd/m/Y H:i' ),
			array( 'Content-Type: text/plain; charset=UTF-8' )
		);

		if ( $sent ) {
			return array( array( 'success', 'Message remis au serveur SMTP. Vérifiez la réception, y compris dans les indésirables.' ) );
		}

		$error = get_transient( Graphin_Mailer_Transport::ERROR_TRANSIENT );

		return array( array( 'error', 'Échec : ' . ( $error ? esc_html( $error ) : 'raison inconnue, activez la journalisation SMTP.' ) ) );
	}

	private static function handle_uninstall() {
		Graphin_Mailer_Persistence::remove_loader();
		$removed = Graphin_Mailer_Config::write_secret( '' );

		delete_option( Graphin_Mailer_Crypto::KEY_OPTION );

		if ( is_wp_error( $removed ) ) {
			return array( array( 'error', 'Chargeur retiré, mais nettoyage de wp-config.php impossible : ' . $removed->get_error_message() ) );
		}

		return array(
			array(
				'success',
				'Chargeur retiré et mot de passe effacé. L\'extension redeviendra visible dans la liste au prochain chargement.',
			),
		);
	}
}
