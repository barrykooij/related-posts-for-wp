<?php
/**
 * The activation callback. Kept as a named function, registered with register_activation_hook().
 *
 * @package RelatedPostsForWP
 */

/**
 * Create the word cache table and start the installation wizard.
 *
 * Activation runs before this plugin's plugins_loaded callback, so load the autoloader here.
 *
 * Next to Premium 2.x this plugin waits (see rp4wp_load_plugin()), so activating it leaves the database alone: Premium 2.x
 * reads its links from the posts, which the migrations move to a table. They run once Premium is updated.
 *
 * @return void
 */
function rp4wp_activate_plugin() {
	if ( defined( 'RP4WP_PLUGIN_FILE' ) && ! defined( 'RP4WP_FREE_PLUGIN_FILE' ) && ! defined( 'RP4WP_PREMIUM_PLUGIN_FILE' ) ) {
		return;
	}

	require_once dirname( __DIR__ ) . '/vendor/autoload.php';

	\LV2\WordPress\RelatedPostsForWP\Install\Installer::activate();
}
