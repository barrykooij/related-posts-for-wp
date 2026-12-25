<?php
/**
 * The plugin loader test file.
 *
 * @package RelatedPostsForWP
 */

namespace LV2\WordPress\RelatedPostsForWP\Tests\Unit\Bootstrap;

use Brain\Monkey\Actions;
use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use LV2\WordPress\RelatedPostsForWP\Main;
use Yoast\WPTestUtils\BrainMonkey\TestCase;

/**
 * The main plugin file: requirements guard, dormant mode next to premium 2.x, and a normal boot.
 *
 * Each test runs in its own process, because the main file defines functions and constants.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 * @coversNothing
 */
final class LoaderTest extends TestCase {

	protected function set_up(): void {
		parent::set_up();

		Functions\when( 'is_admin' )->justReturn( false );
		Functions\when( 'is_multisite' )->justReturn( false );
		Functions\when( 'wp_doing_ajax' )->justReturn( false );
		Functions\when( 'register_deactivation_hook' )->justReturn( null );
	}

	public function test_registers_the_loader_on_plugins_loaded_at_priority_20(): void {
		Actions\expectAdded( 'plugins_loaded' )->once()->with( 'rp4wp_load_plugin', 20 );

		$this->include_main_file();
	}

	public function test_loads_action_scheduler_before_it_registers_itself_at_priority_0(): void {
		Actions\expectAdded( 'plugins_loaded' )->once()->with( 'rp4wp_load_action_scheduler', -10 );
		Actions\expectAdded( 'plugins_loaded' )->once()->with( 'rp4wp_load_plugin', 20 );
		Functions\when( 'get_bloginfo' )->justReturn( '7.1' );

		$this->include_main_file();
		rp4wp_load_action_scheduler();

		$this->assertTrue( function_exists( 'action_scheduler_register_4_dot_2_dot_0' ) );
	}

	public function test_does_not_load_action_scheduler_where_the_plugin_does_not_run(): void {
		Functions\when( 'get_bloginfo' )->justReturn( '6.7.2' );

		$this->include_main_file();
		rp4wp_load_action_scheduler();

		$this->assertFalse( function_exists( 'action_scheduler_register_4_dot_2_dot_0' ), 'Its code needs WordPress 6.8.' );
	}

	public function test_does_not_load_action_scheduler_next_to_premium_2x(): void {
		Functions\when( 'get_bloginfo' )->justReturn( '7.1' );
		define( 'RP4WP_PLUGIN_FILE', '/wp-content/plugins/related-posts-for-wp-premium/related-posts-for-wp-premium.php' );

		$this->include_main_file();
		rp4wp_load_action_scheduler();

		$this->assertFalse( function_exists( 'action_scheduler_register_4_dot_2_dot_0' ) );
	}

	public function test_does_not_boot_on_an_old_wordpress_version(): void {
		Functions\when( 'get_bloginfo' )->justReturn( '6.5.5' );
		Actions\expectAdded( 'admin_notices' )->once()->with( 'rp4wp_requirements_notice' );

		$this->include_main_file();
		rp4wp_load_plugin();

		$this->assertFalse( defined( 'RP4WP_PLUGIN_FILE' ) );
		$this->assertFalse( Main::get()->is_set_up() );
	}

	public function test_stays_dormant_next_to_premium_2x_and_asks_to_update_it(): void {
		Functions\when( 'get_bloginfo' )->justReturn( '7.1' );
		define( 'RP4WP_PLUGIN_FILE', '/wp-content/plugins/related-posts-for-wp-premium/related-posts-for-wp-premium.php' );
		Functions\expect( 'deactivate_plugins' )->never();
		Actions\expectAdded( 'admin_notices' )->once()->with( 'rp4wp_premium_update_notice' );

		$this->include_main_file();
		rp4wp_load_plugin();

		$this->assertFalse( Main::get()->is_set_up() );
		$this->assertFalse( function_exists( 'RP4WP' ) );
	}

	public function test_activating_it_next_to_premium_2x_leaves_the_database_alone(): void {
		// The migrations would move the links that Premium 2.x shows.
		define( 'RP4WP_PLUGIN_FILE', '/wp-content/plugins/related-posts-for-wp-premium/related-posts-for-wp-premium.php' );
		Functions\expect( 'get_option' )->never();
		Functions\expect( 'add_option' )->never();
		Functions\expect( 'update_option' )->never();

		require_once dirname( __DIR__, 3 ) . '/includes/installer-functions.php';
		rp4wp_activate_plugin();

		$this->assertFalse( defined( 'RP4WP_FREE_PLUGIN_FILE' ) );
	}

	public function test_the_premium_update_notice_links_to_the_update_wordpress_offers(): void {
		$this->stub_premium_update_notice( (object) [ 'response' => [ 'related-posts-for-wp-premium/related-posts-for-wp-premium.php' => (object) [] ] ] );

		$this->include_main_file();
		ob_start();
		rp4wp_premium_update_notice();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'Premium 3.0', $html );
		$this->assertStringContainsString( '<a href="https://example.org/wp-admin/update-core.php">update Premium</a>', $html );
		$this->assertStringNotContainsString( 'upload it', $html );
	}

	public function test_the_premium_update_notice_asks_to_upload_premium_when_wordpress_offers_no_update(): void {
		// Premium 2.x offers no update without an activated license; a link to the plugins screen only reloaded it.
		$this->stub_premium_update_notice( (object) [ 'response' => [ 'akismet/akismet.php' => (object) [] ] ] );

		$this->include_main_file();
		ob_start();
		rp4wp_premium_update_notice();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'only offers the update of Premium while its license is activated', $html );
		$this->assertStringContainsString( '<a href="https://www.relatedpostsforwp.com/my-account/?utm_source=plugin', $html );
		$this->assertStringContainsString( '<a href="https://example.org/wp-admin/plugin-install.php?tab=upload">upload it</a>', $html );
		$this->assertStringContainsString( 'installation-guide/#switching-from-premium-2x', $html );
		$this->assertStringNotContainsString( 'plugins.php"', $html );
	}

	public function test_the_premium_update_notice_asks_to_upload_premium_before_wordpress_checked_for_updates(): void {
		$this->stub_premium_update_notice( false );

		$this->include_main_file();
		ob_start();
		rp4wp_premium_update_notice();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( '>upload it</a>', $html );
	}

	public function test_the_premium_update_notice_stays_off_other_screens_and_from_other_users(): void {
		$screen = (object) [ 'id' => 'edit-post' ];
		$can    = true;
		Functions\when( 'get_current_screen' )->alias(
			static function () use ( &$screen ) {
				return $screen;
			}
		);
		Functions\when( 'current_user_can' )->alias(
			static function () use ( &$can ) {
				return $can;
			}
		);

		$this->include_main_file();

		ob_start();
		rp4wp_premium_update_notice();
		$screen = (object) [ 'id' => 'dashboard' ];
		$can    = false;
		rp4wp_premium_update_notice();

		$this->assertSame( '', ob_get_clean() );
	}

	public function test_boots_when_the_requirements_are_met(): void {
		Functions\when( 'get_bloginfo' )->justReturn( '7.1' );
		Filters\expectApplied( 'rp4wp_modules' )->once()->andReturn( [] );

		$this->include_main_file();
		rp4wp_load_plugin();

		$this->assertSame( dirname( __DIR__, 3 ) . '/related-posts-for-wp.php', RP4WP_FREE_PLUGIN_FILE );
		$this->assertSame( RP4WP_FREE_PLUGIN_FILE, RP4WP_PLUGIN_FILE );
		$this->assertTrue( Main::get()->is_set_up() );
		$this->assertTrue( function_exists( 'RP4WP' ) );
	}

	public function test_boots_next_to_premium_3x_and_points_the_2x_constant_to_it(): void {
		Functions\when( 'get_bloginfo' )->justReturn( '7.1' );
		Filters\expectApplied( 'rp4wp_modules' )->once()->andReturn( [] );

		// Premium 3.x defines this when WordPress includes it, before the plugins_loaded callbacks run.
		define( 'RP4WP_PREMIUM_PLUGIN_FILE', '/wp-content/plugins/related-posts-for-wp-premium/related-posts-for-wp-premium.php' );

		$this->include_main_file();
		rp4wp_load_plugin();

		$this->assertTrue( Main::get()->is_set_up() );
		$this->assertSame( RP4WP_PREMIUM_PLUGIN_FILE, RP4WP_PLUGIN_FILE );
		$this->assertSame( dirname( __DIR__, 3 ) . '/related-posts-for-wp.php', RP4WP_FREE_PLUGIN_FILE );
		$this->assertSame( RP4WP_FREE_PLUGIN_FILE, Main::file() );
	}

	/**
	 * Stub what the notice about premium 2.x needs, on the plugins screen, next to premium 2.x.
	 *
	 * @param object|false $updates The update_plugins site transient.
	 *
	 * @return void
	 */
	private function stub_premium_update_notice( $updates ): void {
		$this->stubTranslationFunctions();
		$this->stubEscapeFunctions();
		define( 'RP4WP_PLUGIN_FILE', '/wp-content/plugins/related-posts-for-wp-premium/related-posts-for-wp-premium.php' );
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'get_current_screen' )->justReturn( (object) [ 'id' => 'plugins' ] );
		Functions\when( 'get_site_transient' )->justReturn( $updates );
		Functions\when( 'plugin_basename' )->justReturn( 'related-posts-for-wp-premium/related-posts-for-wp-premium.php' );
		Functions\when( 'self_admin_url' )->alias(
			static function ( string $path ): string {
				return 'https://example.org/wp-admin/' . $path;
			}
		);
	}

	/**
	 * Load the main plugin file.
	 *
	 * @return void
	 */
	private function include_main_file(): void {
		require dirname( __DIR__, 3 ) . '/related-posts-for-wp.php';
	}
}
