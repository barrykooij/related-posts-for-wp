<?php
/**
 * The post-activation redirect class file.
 *
 * @package RelatedPostsForWP
 */

namespace LV2\WordPress\RelatedPostsForWP\Admin\Wizard;

use LV2\WordPress\RelatedPostsForWP\Admin\Settings\Page as SettingsPage;
use LV2\WordPress\RelatedPostsForWP\Install\Installer;
use LV2\WordPress\RelatedPostsForWP\Module;
use LV2\WordPress\RelatedPostsForWP\Rest\Routes;

/**
 * Sends the administrator to the first-run card of the settings screen on their first admin page after activation.
 *
 * Other requests can come first: admin-ajax.php and admin-post.php also answer visitors, and someone who can't open the
 * settings screen can visit the admin. They leave it for the administrator.
 */
class Redirect implements Module {

	/**
	 * Hook in, when activation asked for it.
	 *
	 * @return void
	 */
	public static function setup(): void {
		if ( ! is_admin() || wp_doing_ajax() || ! get_option( Installer::OPTION_DO_INSTALL, false ) ) {
			return;
		}

		// Fires on the pages of the admin, and not for admin-post.php or an upload.
		add_action( 'current_screen', [ self::class, 'open' ] );
	}

	/**
	 * Open the settings screen, once, when someone who can use it views an admin page. Saving a form and the pages in a
	 * pop-up go on as they are.
	 *
	 * @param \WP_Screen $screen The screen.
	 *
	 * @return void
	 */
	public static function open( $screen ): void {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : 'get';
		if ( 'get' !== $method || defined( 'IFRAME_REQUEST' ) || ! Routes::can_manage() ) {
			return;
		}

		delete_option( Installer::OPTION_DO_INSTALL );

		// The settings screen shows the first-run card by itself.
		if ( 'settings_page_' . SettingsPage::SLUG === $screen->id ) {
			return;
		}

		wp_safe_redirect( SettingsPage::url( 'setup' ), 307 );
		exit;
	}
}
