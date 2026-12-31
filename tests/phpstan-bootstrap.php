<?php
/**
 * Constants PHPStan needs to analyse the plugin outside WordPress.
 *
 * @package HitchMCP
 */

define( 'HITCHMCP_VERSION', '0.0.0' );
define( 'HITCHMCP_FILE', __DIR__ . '/../hitchmcp.php' );
define( 'HITCHMCP_DIR', dirname( __DIR__ ) . '/' );
define( 'WP_UNINSTALL_PLUGIN', 'hitchmcp/hitchmcp.php' );
