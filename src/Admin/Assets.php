<?php
/**
 * Loads the admin app on Sitetwine screens only.
 *
 * @package Sitetwine
 */

declare(strict_types=1);

namespace Sitetwine\Admin;

use Sitetwine\Settings;

final class Assets {

	public const HANDLE = 'sitetwine-admin';

	public static function enqueue(): void {
		if ( ! Menu::is_our_screen() ) {
			return;
		}

		$asset_file = SITETWINE_DIR . 'build/index.asset.php';
		if ( ! is_readable( $asset_file ) ) {
			add_action( 'admin_notices', array( self::class, 'notice_missing_build' ) );
			return;
		}
		$asset = require $asset_file;
		$url   = plugins_url( 'build/', SITETWINE_FILE );

		wp_enqueue_script( self::HANDLE, $url . 'index.js', $asset['dependencies'], $asset['version'], true );
		if ( is_readable( SITETWINE_DIR . 'build/index.css' ) ) {
			wp_enqueue_style( self::HANDLE, $url . 'index.css', array(), $asset['version'] );
		}
		wp_set_script_translations( self::HANDLE, 'sitetwine', SITETWINE_DIR . 'languages' );

		wp_add_inline_script( self::HANDLE, 'window.sitetwineAdmin = ' . wp_json_encode( self::boot_data() ) . ';', 'before' );

		// Full-bleed layout: our header runs edge to edge like the design.
		wp_add_inline_style(
			self::HANDLE,
			'.sitetwine-admin #wpcontent{padding-left:0}'
			. '.sitetwine-admin #wpbody-content{padding-bottom:0}'
			. '.sitetwine-admin #wpfooter{display:none}'
			. '.sitetwine-admin #wpbody-content>.notice,.sitetwine-admin #wpbody-content>.error,.sitetwine-admin #wpbody-content>.updated{margin:12px 20px}'
			. '.sitetwine-admin #wpbody-content .screen-reader-shortcut{display:none}'
			. '.sitetwine-admin{background:#F6F7F9}'
		);
	}

	/** @return array<string, mixed> */
	public static function boot_data(): array {
		$user  = wp_get_current_user();
		$pages = array();
		foreach ( Menu::pages() as $slug => $page ) {
			$pages[ $page['route'] ] = $slug;
		}
		return array(
			'route'    => Menu::current_route(),
			'pages'    => $pages,
			'adminUrl' => admin_url(),
			'version'  => defined( 'SITETWINE_VERSION' ) ? SITETWINE_VERSION : '',
			'enabled'  => Settings::is_enabled(),
			'site'     => array(
				'name'   => get_bloginfo( 'name' ),
				'url'    => home_url( '/' ),
				'mcpUrl' => rest_url( 'mcp/sitetwine' ),
			),
			'user'     => array(
				'id'         => (int) $user->ID,
				'name'       => $user->display_name,
				'isAdmin'    => Access::is_admin(),
				'canConnect' => Access::can_connect(),
			),
		);
	}

	public static function notice_missing_build(): void {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Sitetwine is missing its admin files. Run "npm install && npm run build" or install a release zip.', 'sitetwine' ) . '</p></div>';
	}
}
