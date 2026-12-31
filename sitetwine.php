<?php
/**
 * Plugin Name:       Sitetwine
 * Plugin URI:        https://github.com/asrafilll/sitetwine
 * Description:       Open-source MCP server for WordPress. AI apps work on your content as the user who connected them, with a change history and one-click undo for most changes.
 * Version:           1.2.0
 * Requires at least: 6.9
 * Requires PHP:      8.1
 * Author:            Asrafil Rizal
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sitetwine
 * Domain Path:       /languages
 *
 * @package Sitetwine
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

define( 'SITETWINE_VERSION', '1.2.0' );
define( 'SITETWINE_FILE', __FILE__ );
define( 'SITETWINE_DIR', plugin_dir_path( __FILE__ ) );

// Translations load just in time (WordPress 4.6+): language packs from
// translate.wordpress.org land in wp-content/languages/plugins/ and need no
// load_plugin_textdomain() call. languages/sitetwine.pot is the template.

$sitetwine_autoload = __DIR__ . '/vendor/autoload_packages.php';

if ( ! is_readable( $sitetwine_autoload ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			// Only on the Plugins screen, to people who manage plugins.
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( ! $screen || 'plugins' !== $screen->id || ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Sitetwine is missing its vendor folder. Run "composer install" or install a release zip.', 'sitetwine' ) . '</p></div>';
		}
	);
	return;
}

require_once $sitetwine_autoload;

register_activation_hook( __FILE__, array( \Sitetwine\Install::class, 'activate' ) );
register_deactivation_hook(
	__FILE__,
	static function (): void {
		\Sitetwine\Install::deactivate();
		\Sitetwine\OAuth\OAuth::deactivate();
	}
);
add_action( 'plugins_loaded', array( \Sitetwine\Plugin::class, 'boot' ) );
