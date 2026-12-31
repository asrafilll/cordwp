<?php
/**
 * Constants PHPStan needs to analyse the plugin outside WordPress.
 *
 * @package Sitetwine
 */

define( 'SITETWINE_VERSION', '0.0.0' );
define( 'SITETWINE_FILE', __DIR__ . '/../sitetwine.php' );
define( 'SITETWINE_DIR', dirname( __DIR__ ) . '/' );
define( 'WP_UNINSTALL_PLUGIN', 'sitetwine/sitetwine.php' );
