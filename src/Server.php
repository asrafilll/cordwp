<?php
/**
 * The HitchMCP MCP server: POST /wp-json/mcp/hitchmcp
 *
 * Core abilities are exposed as direct tools (small, predictable tool list for any
 * model). Every other public ability on the site, including other plugins', is
 * reachable through mcp-adapter's discover / get-info / execute tools.
 *
 * @package HitchMCP
 */

declare(strict_types=1);

namespace HitchMCP;

use HitchMCP\Abilities\Registry;
use WP\MCP\Core\McpAdapter;
use WP\MCP\Infrastructure\ErrorHandling\ErrorLogMcpErrorHandler;
use WP\MCP\Infrastructure\Observability\NullMcpObservabilityHandler;
use WP\MCP\Transport\HttpTransport;

final class Server {

	public const ID    = 'hitchmcp';
	public const ROUTE = 'hitchmcp';

	public static function register(): void {
		add_action( 'mcp_adapter_init', array( self::class, 'create' ) );
	}

	public static function create( McpAdapter $adapter ): void {
		$tools = array_merge(
			Registry::CORE,
			array(
				'mcp-adapter/discover-abilities',
				'mcp-adapter/get-ability-info',
				'mcp-adapter/execute-ability',
			)
		);

		$result = $adapter->create_server(
			self::ID,
			'mcp',
			self::ROUTE,
			'HitchMCP',
			self::instructions(),
			HITCHMCP_VERSION,
			array( HttpTransport::class ),
			ErrorLogMcpErrorHandler::class,
			NullMcpObservabilityHandler::class,
			(array) apply_filters( 'hitchmcp_server_tools', $tools )
		);

		if ( is_wp_error( $result ) ) {
			_doing_it_wrong( __METHOD__, esc_html( $result->get_error_message() ), '1.2.0' );
		}
	}

	/** Sent to the client as the MCP "instructions" at initialize. Short and model-agnostic. */
	public static function instructions(): string {
		return (string) apply_filters(
			'hitchmcp_instructions',
			'WordPress site via HitchMCP. Start with hitchmcp-site-info. '
			. 'Every write is recorded: writes return a change_id, hitchmcp-list-changes shows history, hitchmcp-undo reverts one. '
			. 'Pass dry_run=true to preview a write. To change one block of a page, use hitchmcp-get-blocks then hitchmcp-update-block. '
			. 'Media, categories and tags, menus, comments, site settings, users, plugins and themes, and tools from other plugins, are listed by mcp-adapter-discover-abilities.'
		);
	}
}
