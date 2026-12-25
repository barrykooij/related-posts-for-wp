<?php
/**
 * The post-activation redirect test class file.
 *
 * @package RelatedPostsForWP
 */

namespace LV2\WordPress\RelatedPostsForWP\Tests\Integration\Admin;

use LV2\WordPress\RelatedPostsForWP\Admin\Wizard\Redirect;
use LV2\WordPress\RelatedPostsForWP\Install\Installer;
use LV2\WordPress\RelatedPostsForWP\Tests\Integration\Security\RedirectException;
use LV2\WordPress\RelatedPostsForWP\Tests\Integration\TestCase;

/**
 * After activation, the first admin page of an administrator is the first-run card, whoever visits the site before that.
 *
 * @covers \LV2\WordPress\RelatedPostsForWP\Admin\Wizard\Redirect
 */
final class SetupRedirectTest extends TestCase {

	/**
	 * The request method before the test.
	 *
	 * @var string|null
	 */
	private ?string $method;

	public function set_up(): void {
		parent::set_up();

		$this->method = $_SERVER['REQUEST_METHOD'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Put back after the test.

		update_option( Installer::OPTION_DO_INSTALL, true );
		add_filter( 'wp_redirect', [ self::class, 'throw_on_redirect' ] );
		set_current_screen( 'dashboard' );
	}

	public function tear_down(): void {
		$_SERVER['REQUEST_METHOD'] = $this->method;
		remove_action( 'current_screen', [ Redirect::class, 'open' ] );
		set_current_screen( 'front' );

		parent::tear_down();
	}

	public function test_the_next_admin_page_of_an_administrator_opens_the_first_run_card_once(): void {
		$this->act_as( 'administrator' );

		$this->assertStringEndsWith( 'options-general.php?page=rp4wp#/setup', $this->visit( 'dashboard' ) );
		$this->assertSame( '', $this->visit( 'dashboard' ) );
	}

	public function test_an_ajax_request_of_a_visitor_is_left_alone_and_leaves_the_card_for_the_administrator(): void {
		add_filter( 'wp_doing_ajax', '__return_true' );
		$this->assertSame( '', $this->visit( 'dashboard' ) );
		remove_filter( 'wp_doing_ajax', '__return_true' );

		$this->act_as( 'administrator' );
		$this->assertStringEndsWith( '#/setup', $this->visit( 'dashboard' ) );
	}

	public function test_someone_who_can_not_change_the_settings_leaves_the_card_for_the_administrator(): void {
		$this->act_as( 'editor' );
		$this->assertSame( '', $this->visit( 'dashboard' ) );

		$this->act_as( 'administrator' );
		$this->assertStringEndsWith( '#/setup', $this->visit( 'dashboard' ) );
	}

	public function test_saving_a_form_goes_on(): void {
		$this->act_as( 'administrator' );

		$_SERVER['REQUEST_METHOD'] = 'POST';
		$this->assertSame( '', $this->visit( 'options' ) );

		$_SERVER['REQUEST_METHOD'] = 'GET';
		$this->assertStringEndsWith( '#/setup', $this->visit( 'dashboard' ) );
	}

	public function test_the_settings_screen_itself_does_not_redirect(): void {
		$this->act_as( 'administrator' );

		$this->assertSame( '', $this->visit( 'settings_page_rp4wp' ) );
		$this->assertFalse( get_option( Installer::OPTION_DO_INSTALL ) );
	}

	public function test_without_activation_nothing_opens(): void {
		$this->act_as( 'administrator' );
		delete_option( Installer::OPTION_DO_INSTALL );

		$this->assertSame( '', $this->visit( 'dashboard' ) );
	}

	/**
	 * A request of an admin screen.
	 *
	 * @param string $screen The screen.
	 *
	 * @return string Where it redirects to; empty when it does not.
	 */
	private function visit( string $screen ): string {
		remove_action( 'current_screen', [ Redirect::class, 'open' ] );
		Redirect::setup();

		try {
			set_current_screen( $screen );
		} catch ( RedirectException $e ) {
			return $e->getMessage();
		}

		return '';
	}

	// phpcs:disable Squiz.Commenting.FunctionComment.InvalidNoReturn -- A filter callback must declare a return type, but this one always throws.
	/**
	 * The wp_redirect filter callback that stops before the exit().
	 *
	 * @param string $location The redirect target.
	 *
	 * @return string Never returns: it always throws.
	 *
	 * @throws RedirectException Always, with the redirect target as the message.
	 */
	public static function throw_on_redirect( $location ): string {
		throw new RedirectException( $location ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Not output.
	}
	// phpcs:enable
}
