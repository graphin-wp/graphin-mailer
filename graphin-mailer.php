<?php
/**
 * Plugin Name:  Graph'in Mailer
 * Plugin URI:   https://www.graph-in.fr/
 * Description:  Transport SMTP authentifié et autonome pour tous les mails sortants du site (formulaires Enfold, WooCommerce, cœur WordPress). Configuration no-code, mot de passe chiffré et stocké hors base de données. Aucune dépendance à un service tiers.
 * Version:      1.1.3
 * Author:       Graph'in
 * Author URI:   https://www.graph-in.fr/
 * License:      GPL-2.0-or-later
 * Text Domain:  graphin-mailer
 * Update URI:   https://github.com/graphin-wp/graphin-mailer
 */

defined( 'ABSPATH' ) || exit;

// Le chargeur mu-plugin inclut ce fichier avant les extensions classiques :
// on évite ainsi un double chargement lorsque l'extension est aussi active.
if ( defined( 'GRAPHIN_MAILER_VERSION' ) ) {
	return;
}

define( 'GRAPHIN_MAILER_VERSION', '1.1.3' );
define( 'GRAPHIN_MAILER_FILE', __FILE__ );
define( 'GRAPHIN_MAILER_DIR', plugin_dir_path( __FILE__ ) );

require_once GRAPHIN_MAILER_DIR . 'includes/class-graphin-crypto.php';
require_once GRAPHIN_MAILER_DIR . 'includes/class-graphin-config.php';
require_once GRAPHIN_MAILER_DIR . 'includes/class-graphin-settings.php';
require_once GRAPHIN_MAILER_DIR . 'includes/class-graphin-transport.php';
require_once GRAPHIN_MAILER_DIR . 'includes/class-graphin-persistence.php';
require_once GRAPHIN_MAILER_DIR . 'includes/class-graphin-admin.php';
require_once GRAPHIN_MAILER_DIR . 'includes/class-graphin-gh-updater.php';

Graphin_GH_Updater_V1::boot( array(
	'repo'         => 'graphin-wp/graphin-mailer',
	'slug'         => 'graphin-mailer',
	'basename'     => 'graphin-mailer/graphin-mailer.php',
	'version'      => GRAPHIN_MAILER_VERSION,
	'name'         => "Graph'in Mailer",
	'description'  => "Transport SMTP authentifié et autonome pour tous les mails sortants du site.",
	'requires_php' => '7.4',
	'requires_wp'  => '5.7',
) );
require_once GRAPHIN_MAILER_DIR . 'includes/class-graphin-rest.php';

Graphin_Mailer_Config::init();
Graphin_Mailer_Transport::init();
Graphin_Mailer_Persistence::init();
Graphin_Mailer_Rest::init();

if ( is_admin() ) {
	Graphin_Mailer_Admin::init();
}

register_activation_hook( __FILE__, array( 'Graphin_Mailer_Persistence', 'install_loader' ) );
