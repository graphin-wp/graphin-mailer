<?php
/**
 * Test de la copie de secours de wp-config.php (Graphin_Mailer_Config).
 *
 * Lancement : php tests/test-config.php
 * Sans WordPress : les quelques fonctions utilisées sont simulées, les fichiers
 * sont écrits dans un dossier temporaire qui imite un hébergement mutualisé
 * (dossier personnel, racine web www/ à l'intérieur).
 */

$tmp  = sys_get_temp_dir() . '/graphin-mailer-test-' . getmypid();
$home = $tmp . '/home';
$www  = $home . '/www';

mkdir( $www, 0755, true );

define( 'ABSPATH', $www . '/' );
define( 'GRAPHIN_MAILER_VERSION', '1.1.1' );

class WP_Error {
	public $code;
	public $message;

	public function __construct( $code, $message ) {
		$this->code    = $code;
		$this->message = $message;
	}

	public function get_error_code() {
		return $this->code;
	}
}

$GLOBALS['options'] = array();

function is_wp_error( $thing ) {
	return $thing instanceof WP_Error;
}

function wp_unslash( $value ) {
	return stripslashes( $value );
}

function get_option( $name ) {
	return isset( $GLOBALS['options'][ $name ] ) ? $GLOBALS['options'][ $name ] : false;
}

function update_option( $name, $value ) {
	$GLOBALS['options'][ $name ] = $value;
}

function add_action() {}

function wp_delete_file( $file ) {
	@unlink( $file );
}

require dirname( __DIR__ ) . '/includes/class-graphin-config.php';

$failures = 0;

function check( $label, $ok ) {
	global $failures;

	echo ( $ok ? 'ok    ' : 'ÉCHEC ' ) . $label . "\n";

	if ( ! $ok ) {
		$failures++;
	}
}

function backups( $dir ) {
	return glob( $dir . '/wp-config-graphin-*' );
}

/**
 * Sert $dir avec le serveur intégré de PHP et renvoie le corps de la réponse.
 */
function fetch( $dir, $name ) {
	$port   = 8000 + getmypid() % 1000;
	$server = proc_open(
		array( PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $dir ),
		array( array( 'pipe', 'r' ), array( 'file', '/dev/null', 'w' ), array( 'file', '/dev/null', 'w' ) ),
		$pipes
	);
	$body   = false;

	for ( $i = 0; $i < 50 && false === $body; $i++ ) {
		usleep( 100000 );
		$body = @file_get_contents( 'http://127.0.0.1:' . $port . '/' . $name );
	}

	proc_terminate( $server );
	proc_close( $server );

	return (string) $body;
}

$original = "<?php\ndefine( 'DB_NAME', 'base_test' );\ndefine( 'DB_PASSWORD', 'motdepasse-base' );\n"
	. "if ( ! defined( 'ABSPATH' ) ) {\n\tdefine( 'ABSPATH', __DIR__ . '/' );\n}\nrequire_once ABSPATH . 'wp-settings.php';\n";
$config   = $www . '/wp-config.php';

file_put_contents( $config, $original );

$_SERVER['DOCUMENT_ROOT'] = $www;

echo "Avant : la copie de la 1.1.0 était servie en clair\n";
copy( $config, $www . '/wp-config-graphin-20261123194902.bak' );
check( 'une copie .bak dans la racine web est téléchargeable', false !== strpos( fetch( $www, 'wp-config-graphin-20261123194902.bak' ), 'motdepasse-base' ) );

echo "\nMise à jour vers la 1.1.1\n";
Graphin_Mailer_Config::maybe_upgrade();
check( 'les copies .bak de la 1.1.0 sont supprimées', array() === backups( $www ) );
check( 'la version est notée pour ne pas refaire le ménage', '1.1.1' === get_option( Graphin_Mailer_Config::VERSION_OPTION ) );

echo "\nPremière écriture du mot de passe\n";
check( 'écriture réussie', true === Graphin_Mailer_Config::write_secret( 'secret-1' ) );
check( 'la constante est dans wp-config.php', false !== strpos( file_get_contents( $config ), "'GRAPHIN_SMTP_PASS_ENC', 'secret-1'" ) );
check( 'rien de nouveau dans la racine web', array( $config ) === glob( $www . '/*' ) );

$copies = backups( $home );
check( 'une seule copie, hors de la racine web', 1 === count( $copies ) );

$copy = $copies ? $copies[0] : $tmp . '/absente';
check( 'nom en .php', '.php' === substr( $copy, -4 ) );
$saved = (string) @file_get_contents( $copy );
check( 'première ligne : <?php exit;', 0 === strpos( $saved, '<?php exit;' ) );
check( 'le reste est le wp-config.php d\'origine', $original === substr( $saved, strpos( $saved, "\n" ) + 1 ) );
exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $copy ), $output, $status );
check( 'exécutée par PHP, la copie n\'affiche rien', array() === $output && 0 === $status );

echo "\nDeuxième écriture\n";
check( 'écriture réussie', true === Graphin_Mailer_Config::write_secret( 'secret-2' ) );
check( 'une seule définition de la constante', 1 === substr_count( file_get_contents( $config ), 'GRAPHIN_SMTP_PASS_ENC' ) );
check( 'toujours une seule copie', 1 === count( backups( $home ) ) && array() === backups( $www ) );
check( 'la copie est l\'état d\'avant cette écriture', false !== strpos( (string) @file_get_contents( $copy ), 'secret-1' ) );

echo "\nDossier parent non modifiable (copie dans la racine web)\n";
chmod( $home, 0555 );
check( 'écriture réussie', true === Graphin_Mailer_Config::write_secret( 'secret-3' ) );

$inside = backups( $www );
check( 'copie en .php dans la racine web', 1 === count( $inside ) && '.php' === substr( $inside[0], -4 ) );

$body = $inside ? fetch( $www, basename( $inside[0] ) ) : 'non trouvée';
check( 'appelée par le web, la copie renvoie une page vide', '' === $body );

echo "\nAucun dossier modifiable\n";
chmod( $www, 0555 );
$before = file_get_contents( $config );
$result = Graphin_Mailer_Config::write_secret( 'secret-4' );
check( 'erreur backup_failed', is_wp_error( $result ) && 'backup_failed' === $result->get_error_code() );
check( 'wp-config.php inchangé', $before === file_get_contents( $config ) );
chmod( $www, 0755 );
chmod( $home, 0755 );

echo "\nRetrait du mot de passe\n";
check( 'retrait réussi', true === Graphin_Mailer_Config::write_secret( '' ) );
check( 'wp-config.php revenu à l\'identique, sans ligne vide en trop', $original === file_get_contents( $config ) );

$stamp = array_map( 'filemtime', backups( $home ) );
clearstatcache();
check( 'second retrait sans effet ni nouvelle copie', true === Graphin_Mailer_Config::write_secret( '' ) && $stamp === array_map( 'filemtime', backups( $home ) ) );

echo "\nSuppression de l'extension\n";
Graphin_Mailer_Config::purge_backups();
check( 'plus aucune copie', array() === backups( $home ) && array() === backups( $www ) );

exec( 'rm -rf ' . escapeshellarg( $tmp ) );

echo "\n" . ( $failures ? $failures . ' échec(s)' : 'Tous les tests passent' ) . "\n";
exit( $failures ? 1 : 0 );
