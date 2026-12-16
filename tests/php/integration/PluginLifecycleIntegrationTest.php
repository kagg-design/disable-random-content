<?php
/**
 * Same-request plugin lifecycle integration tests.
 *
 * @package DisableRandomContent
 */

namespace KAGG\DisableRandomContent\Tests\Integration;

use KAGG\DisableRandomContent\Early404;
use WP_UnitTestCase;

/**
 * Exercise the registered lifecycle callbacks without reloading the plugin file.
 *
 * @group integration
 */
class PluginLifecycleIntegrationTest extends WP_UnitTestCase {

	/**
	 * Repeated reactivation keeps the feature disabled and its saved routes absent.
	 */
	public function test_same_request_reactivation_removes_random_routes(): void {
		global $wp_rewrite;

		$plugin = plugin_basename( dirname( __DIR__, 3 ) . '/plugin.php' );
		$wp_rewrite->set_permalink_structure( '/%postname%/' );

		for ( $cycle = 0; $cycle < 2; ++$cycle ) {
			do_action( 'deactivate_' . $plugin, false );
			self::assertFalse( has_action( 'parse_request', [ Early404::class, 'maybe_send' ] ) );
			self::assertTrue( wp_is_random_content_redirect_enabled() );
			self::assertNotEmpty( $wp_rewrite->random_rewrite_rules() );

			do_action( 'activate_' . $plugin, false );
			self::assertSame( PHP_INT_MAX, has_action( 'parse_request', [ Early404::class, 'maybe_send' ] ) );
			self::assertFalse( wp_is_random_content_redirect_enabled() );

			$rules = get_option( 'rewrite_rules' );
			self::assertIsArray( $rules );
			self::assertNotEmpty( $rules );

			foreach ( $rules as $destination ) {
				self::assertStringNotContainsString( 'random=1', $destination );
			}

			// A query string exercises WordPress's normal 404 even with the early handler attached.
			$this->go_to( home_url( '/' . $wp_rewrite->get_random_base() . '/?random=1' ) );
			self::assertTrue( is_404() );
		}
	}

	/**
	 * Remote plugin management may end the request before WordPress fully loads.
	 */
	public function test_early_lifecycle_changes_invalidate_saved_rules(): void {
		global $wp_actions;

		$plugin = plugin_basename( dirname( __DIR__, 3 ) . '/plugin.php' );
		$loaded = $wp_actions['wp_loaded'];
		unset( $wp_actions['wp_loaded'] );

		try {
			update_option( 'rewrite_rules', [ 'random/?$' => 'index.php?random=1' ] );
			do_action( 'activate_' . $plugin, false );
			self::assertFalse( get_option( 'rewrite_rules' ) );

			update_option( 'rewrite_rules', [ 'post/?$' => 'index.php?name=post' ] );
			do_action( 'deactivate_' . $plugin, false );
			self::assertFalse( get_option( 'rewrite_rules' ) );
		} finally {
			$wp_actions['wp_loaded'] = $loaded; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restore the hook count after simulating an early request.
			do_action( 'activate_' . $plugin, false );
		}
	}

	/**
	 * Network reactivation restores the filter while leaving rule invalidation deferred.
	 */
	public function test_same_request_network_reactivation_disables_random_content(): void {
		if ( ! is_multisite() ) {
			self::markTestSkipped( 'Requires a WordPress multisite test run.' );
		}

		$plugin   = plugin_basename( dirname( __DIR__, 3 ) . '/plugin.php' );
		$sentinel = [ 'sentinel/?$' => 'index.php?test=1' ];
		update_option( 'rewrite_rules', $sentinel );

		do_action( 'deactivate_' . $plugin, true );
		self::assertTrue( wp_is_random_content_redirect_enabled() );

		do_action( 'activate_' . $plugin, true );
		self::assertFalse( wp_is_random_content_redirect_enabled() );
		self::assertSame( $sentinel, get_option( 'rewrite_rules' ) );
	}

	/**
	 * Reactivation preserves another plugin's explicit override at a later priority.
	 */
	public function test_reactivation_preserves_later_filter_override(): void {
		global $wp_rewrite;

		$plugin = plugin_basename( dirname( __DIR__, 3 ) . '/plugin.php' );
		$wp_rewrite->set_permalink_structure( '/%postname%/' );

		do_action( 'deactivate_' . $plugin, false );
		add_filter( 'wp_enable_random_content_redirect', '__return_true', 5 );

		try {
			do_action( 'activate_' . $plugin, false );
			self::assertTrue( wp_is_random_content_redirect_enabled() );
			self::assertNotEmpty( $wp_rewrite->random_rewrite_rules() );
		} finally {
			remove_filter( 'wp_enable_random_content_redirect', '__return_true', 5 );
		}

		self::assertFalse( wp_is_random_content_redirect_enabled() );
	}
}
