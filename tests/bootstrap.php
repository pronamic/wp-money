<?php
/**
 * Bootstrap tests
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-3.0-or-later
 * @package   Pronamic\WordPress\Money
 */

putenv( 'WP_PHPUNIT__TESTS_CONFIG=tests/wp-config.php' );

require_once __DIR__ . '/../vendor/autoload.php';

if ( is_readable( '.env' ) ) {
	$dotenv = new Dotenv\Dotenv( __DIR__ );
	$dotenv->load();
}

/**
 * SQLite integration.
 *
 * @link https://github.com/WordPress/sqlite-database-integration/issues/7#issuecomment-1646660980
 */
$content_dir = __DIR__ . '/../wordpress/wp-content';
$sqlite_dir  = __DIR__ . '/../vendor/wordpress/sqlite-database-integration/packages/plugin-sqlite-database-integration';

if ( ! is_dir( $content_dir ) ) {
	mkdir( $content_dir );
}

if ( ! is_file( $content_dir . '/db.php' ) ) {
	file_put_contents(
		$content_dir . '/db.php',
		str_replace(
			[
				'{SQLITE_IMPLEMENTATION_FOLDER_PATH}',
				'{SQLITE_PLUGIN}',
			],
			[
				$sqlite_dir,
				$sqlite_dir . '/load.php',
			],
			file_get_contents( $sqlite_dir . '/db.copy' )
		)
	);
}

require_once getenv( 'WP_PHPUNIT__DIR' ) . '/includes/functions.php';

/**
 * Manually load plugin.
 */
function _manually_load_plugin() {
	require __DIR__ . '/../pronamic-money.php';
}

tests_add_filter( 'muplugins_loaded', '_manually_load_plugin' );

// Bootstrap.
require getenv( 'WP_PHPUNIT__DIR' ) . '/includes/bootstrap.php';
