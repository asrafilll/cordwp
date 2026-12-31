<?php
/**
 * Activity never shows raw JSON or option and field names to people.
 *
 * @package HitchMCP
 */

namespace HitchMCP\Tests;

use HitchMCP\Admin\ChangeLog;
use HitchMCP\Admin\Describe;
use HitchMCP\Journal;

/**
 * @covers \HitchMCP\Admin\Describe
 * @covers \HitchMCP\Admin\ChangeLog
 */
final class DescribeTest extends TestCase {

	public function test_lists_and_named_values_become_plain_lines(): void {
		$text = Describe::text(
			array(
				'width'  => 300,
				'crop'   => true,
				'sizes'  => array( 'small', 'large' ),
				'nested' => array( 'a_b' => '' ),
			)
		);
		$this->assertSame( "Width: 300\nCrop: Yes\nSizes:\n  • small\n  • large\nNested:\n  A b: (empty)", $text );
		$this->assertStringNotContainsString( '{', $text );
		$this->assertSame( '(empty)', Describe::text( array() ) );
	}

	public function test_settings_and_fields_have_peoples_names(): void {
		$this->assertSame( 'Posts per page', Describe::option_label( 'posts_per_page' ) );
		$this->assertSame( 'some_plugin_option', Describe::option_label( 'some_plugin_option' ) );
		$this->assertSame( 'Featured image', Describe::meta_label( Describe::meta_key( '12:_thumbnail_id' ) ) );
		$this->assertSame( 'Color scheme', Describe::meta_label( '_color_scheme' ) );
	}

	public function test_change_detail_of_an_array_setting_has_no_json(): void {
		$this->login( 'administrator' );
		update_option( 'hitchmcp_test_sizes', array( 'w' => 100 ) );
		$res = Journal::write(
			'hitchmcp/update-options',
			static function ( $cs ) {
				$cs->option_before( 'hitchmcp_test_sizes' );
				update_option( 'hitchmcp_test_sizes', array( 'w' => 200 ) );
				return array( 'ok' => true );
			}
		);
		$this->assertIsArray( $res );
		$detail = ChangeLog::detail( $res['change_id'] );
		$this->assertIsArray( $detail );
		$this->assertNotEmpty( $detail['fields'] );
		foreach ( $detail['fields'] as $field ) {
			$this->assertStringNotContainsString( '{', $field['before'] . $field['after'] );
		}
		$this->assertSame( 'W: 200', $detail['fields'][0]['after'] );

		$this->assertStringContainsString(
			'“Posts per page”',
			Describe::change(
				array( 'ability' => 'hitchmcp/update-options' ),
				array(
					array(
						'object_type' => 'option',
						'object_id'   => 0,
						'key'         => 'posts_per_page',
						'label'       => '',
						'existed'     => true,
						'before'      => array(
							'value'    => '10',
							'autoload' => 'on',
						),
						'after'       => array(
							'value'    => '5',
							'autoload' => 'on',
						),
						'fields'      => null,
					),
				)
			)['title']
		);
	}
}
