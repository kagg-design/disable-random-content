<?php
/**
 * Integration tests for redirect modes and diagnostics.
 *
 * @package DisableRandomContent
 */

namespace KAGG\DisableRandomContent\Tests\Integration;

use KAGG\DisableRandomContent\Diagnostics;
use KAGG\DisableRandomContent\RandomArchives;
use KAGG\DisableRandomContent\Settings;
use WP_Error;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * Exercise policy transitions and match diagnostics to WordPress behavior.
 *
 * @group integration
 */
class RedirectPolicyIntegrationTest extends WP_UnitTestCase {
	/** Preserve WP Rocket's language cache without storing a blocked random response. */
	public function test_rocket_skips_random_query_variants(): void {
		$filter = 'do_rocket_generate_caching_files';
		$saved  = $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preserve the test request.
		try {
			$_GET = [ 'lang' => 'fr' ];
			self::assertTrue( apply_filters( $filter, true ) );
			self::assertFalse( apply_filters( $filter, false ) );

			$_GET['random'] = '1';
			self::assertFalse( apply_filters( $filter, true ) );

			$_GET = [ 'random' => '' ];
			self::assertFalse( apply_filters( $filter, true ) );
		} finally {
			$_GET = $saved;
		}
	}

	/** Each admin tab has its own URL and renders only its own form. */
	public function test_admin_tabs_render_separate_pages(): void {
		require_once ABSPATH . 'wp-admin/includes/admin.php';
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
		$settings = new Settings();
		$settings->register_fields();

		ob_start();
		try {
			unset( $_GET['tab'] );
			$settings->render_page();
			$settings_page = ob_get_contents();
			ob_clean();

			$_GET['tab'] = 'check';
			$settings->render_page();
			$redirect_page = ob_get_contents();
		} finally {
			unset( $_GET['tab'] );
			ob_end_clean();
			wp_set_current_user( 0 );
		}

		self::assertStringContainsString( 'id="drc-archive-fields"', $settings_page );
		self::assertStringNotContainsString( 'id="drc-diagnostics"', $settings_page );
		self::assertStringContainsString( 'id="drc-diagnostics"', $redirect_page );
		self::assertStringNotContainsString( 'id="drc-redirect-mode"', $redirect_page );
		self::assertStringContainsString( 'tab=check" aria-current="page"', $redirect_page );
	}

	/** Legacy selections remain valid and explicit modes preserve the selection. */
	public function test_policy_modes_preserve_legacy_selections(): void {
		global $wp_rewrite;

		$wp_rewrite->set_permalink_structure( '/%postname%/' );
		$term = self::factory()->category->create();
		update_option( Settings::OPTION, [ 'terms' => [ $term ] ] );
		self::assertSame( 'selected', Diagnostics::status()['effective_mode'] );
		self::assertArrayNotHasKey( 'random/?$', $wp_rewrite->rewrite_rules() );

		$settings = new Settings();
		$enabled  = $settings->sanitize(
			[
				'mode'  => 'enabled',
				'terms' => [ $term ],
			]
		);
		update_option( Settings::OPTION, $enabled );
		self::assertSame( [ $term ], Settings::get()['terms'] );
		self::assertSame( 'enabled', Diagnostics::status()['effective_mode'] );
		self::assertArrayHasKey( 'random/?$', $wp_rewrite->rewrite_rules() );
		self::assertSame( [ 'random' => '1' ], ( new RandomArchives() )->filter_request( [ 'random' => '1' ] ) );

		update_option( Settings::OPTION, $settings->sanitize( array_merge( $enabled, [ 'mode' => 'disabled' ] ) ) );
		self::assertSame( [ $term ], Settings::get()['terms'] );
		self::assertSame( 'disabled', Diagnostics::status()['effective_mode'] );
		self::assertSame( [], $wp_rewrite->random_rewrite_rules() );
	}

	/** Read status through the Ability while enforcing administrator permissions. */
	public function test_ability_reports_filter_override_for_administrators(): void {
		$request = new WP_REST_Request( 'GET', '/wp-abilities/v1/abilities/disable-random-content/get-status/run' );
		$ability = wp_get_ability( 'disable-random-content/get-status' );
		self::assertNotNull( $ability );
		$this->assertWPError( $ability->execute() );
		self::assertSame( 401, rest_do_request( $request )->get_status() );

		add_filter( 'wp_enable_random_content_redirect', '__return_true', 5 );
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
		try {
			$response = rest_do_request( $request );
			self::assertSame( 200, $response->get_status() );
			$status = $ability->execute();
			self::assertSame( Diagnostics::status(), $response->get_data() );
			self::assertSame( 'disabled', $status['configured_mode'] );
			self::assertSame( 'enabled', $status['effective_mode'] );
			self::assertTrue( $status['filter_conflict'] );
		} finally {
			remove_filter( 'wp_enable_random_content_redirect', '__return_true', 5 );
			wp_set_current_user( 0 );
		}
	}

	/** A published page can occupy the pretty URL while the random query URL keeps working. */
	public function test_http_check_respects_a_page_at_the_random_base(): void {
		global $wp_rewrite;

		$wp_rewrite->set_permalink_structure( '/%postname%/' );
		update_option( Settings::OPTION, [ 'mode' => 'enabled' ] );

		$http = static function ( $preempt, array $args, string $url ): array {
			return home_url( '/?random=1' ) === $url
				? [
					'response' => [ 'code' => 302 ],
					'headers'  => [
						'location'     => home_url( '/a-post/' ),
						'x-robots-tag' => 'noindex, follow',
					],
				]
				: [ 'response' => [ 'code' => 200 ] ];
		};
		add_filter( 'pre_http_request', $http, 10, 3 );

		try {
			$before = Diagnostics::check( Diagnostics::status() );
			self::assertSame( [ true, false ], array_column( $before, 'unexpected' ) );

			self::factory()->post->create(
				[
					'post_type'   => 'page',
					'post_status' => 'publish',
					'post_name'   => 'random',
				]
			);

			if ( isset( $wp_rewrite->random_rewrite_rules()['random/?$'] ) ) {
				self::markTestSkipped( 'This early WordPress build does not prioritize a page at the random base.' );
			}

			$after = Diagnostics::check( Diagnostics::status() );
			self::assertSame( [ 200, 302 ], array_column( $after, 'status' ) );
			self::assertSame( [ false, false ], array_column( $after, 'unexpected' ) );
		} finally {
			remove_filter( 'pre_http_request', $http, 10 );
		}
	}

	/** Check the public routes individually, with transport failures reported separately. */
	public function test_http_check_distinguishes_redirect_from_ordinary_page_and_network_failure(): void {
		global $wp_rewrite;

		$wp_rewrite->set_permalink_structure( '/%postname%/' );
		$wp_rewrite->random_base = 'shuffle';
		$http                    = static function ( $preempt, array $args, string $url ) {
			self::assertSame( 0, $args['redirection'] );
			self::assertSame( [], $args['cookies'] );
			self::assertContains( $url, [ home_url( '/random/' ), home_url( '/?random=1' ), home_url( '/shuffle/' ) ] );

			if ( home_url( '/shuffle/' ) === $url ) {
				return new WP_Error( 'http_request_failed', 'cURL error 60: self-signed certificate' );
			}

			return home_url( '/?random=1' ) === $url
				? [
					'response' => [ 'code' => 302 ],
					'headers'  => [
						'location'     => home_url( '/a-post/' ),
						'x-robots-tag' => 'noindex, follow',
					],
				]
				: [ 'response' => [ 'code' => 200 ] ];
		};
		add_filter( 'pre_http_request', $http, 10, 3 );
		try {
			$checks = Diagnostics::check( Diagnostics::status() );
			self::assertSame( [ 'no_redirect', 'random_redirect', 'unverified' ], array_column( $checks, 'result' ) );
			self::assertSame( [ 200, 302, 0 ], array_column( $checks, 'status' ) );
			self::assertSame( [ false, true, false ], array_column( $checks, 'unexpected' ) );
			self::assertSame( [ '', '', 'certificate' ], array_column( $checks, 'error_type' ) );
		} finally {
			remove_filter( 'pre_http_request', $http, 10 );
			$wp_rewrite->random_base = '';
		}
	}

	/** Authentication challenges leave the redirect check inconclusive. */
	public function test_http_check_explains_authentication_required(): void {
		global $wp_rewrite;

		$wp_rewrite->set_permalink_structure( '/%postname%/' );
		$http = static function ( $preempt, array $args, string $url ): array {
			return [ 'response' => [ 'code' => home_url( '/?random=1' ) === $url ? 403 : 401 ] ];
		};
		add_filter( 'pre_http_request', $http, 10, 3 );

		try {
			update_option( Settings::OPTION, [ 'mode' => 'disabled' ] );
			$checks = Diagnostics::check( Diagnostics::status() );
			self::assertSame( [ 401, 403 ], array_column( $checks, 'status' ) );
			self::assertSame( [ 'unverified', 'unverified' ], array_column( $checks, 'result' ) );
			self::assertSame( [ false, false ], array_column( $checks, 'unexpected' ) );
			self::assertSame( [ 'authentication', '' ], array_column( $checks, 'error_type' ) );
			self::assertStringContainsString( 'requires authentication', $checks[0]['error'] );
			self::assertSame( '', $checks[1]['error'] );
		} finally {
			remove_filter( 'pre_http_request', $http, 10 );
		}
	}

	/** One selected archive is checked even when the global URLs match the saved mode. */
	public function test_http_check_includes_one_selected_archive(): void {
		global $wp_rewrite;

		$wp_rewrite->set_permalink_structure( '/%postname%/' );
		$term_id = self::factory()->category->create();
		$other   = self::factory()->category->create();
		$archive = add_query_arg( 'random', '1', get_term_link( $term_id ) );
		update_option( Settings::OPTION, [ 'terms' => [ $term_id, $other ] ] );

		$redirect = true;
		$requests = [];
		$http     = static function ( $preempt, array $args, string $url ) use ( $archive, &$redirect, &$requests ): array {
			$requests[] = $url;
			if ( $archive === $url && $redirect ) {
				return [
					'response' => [ 'code' => 302 ],
					'headers'  => [
						'location'     => home_url( '/a-post/' ),
						'x-robots-tag' => 'noindex, follow',
					],
				];
			}
			return [ 'response' => [ 'code' => 404 ] ];
		};
		add_filter( 'pre_http_request', $http, 10, 3 );
		try {
			$status = Diagnostics::status();
			self::assertFalse( $status['filter_conflict'] );
			$checks = Diagnostics::check( $status );
			self::assertSame( [ home_url( '/random/' ), home_url( '/?random=1' ), $archive ], $requests );
			self::assertSame( [ '/random/', '/?random=1', wp_make_link_relative( $archive ) ], array_column( $checks, 'path' ) );
			self::assertSame( [ false, false, false ], array_column( $checks, 'unexpected' ) );
			self::assertSame( 'random_redirect', $checks[2]['result'] );

			$redirect = false;
			$checks   = Diagnostics::check( $status );
			self::assertSame( [ false, false, true ], array_column( $checks, 'unexpected' ) );
			self::assertSame( 'no_redirect', $checks[2]['result'] );
		} finally {
			remove_filter( 'pre_http_request', $http, 10 );
		}
	}

	/** A link to another domain is skipped in favor of a same-origin post type archive. */
	public function test_http_check_uses_a_local_post_type_archive_when_term_is_on_another_domain(): void {
		global $wp_rewrite;

		$wp_rewrite->set_permalink_structure( '' );
		$type    = 'drc_books';
		$term_id = self::factory()->category->create();
		register_post_type(
			$type,
			[
				'public'      => true,
				'has_archive' => true,
			]
		);
		update_option(
			Settings::OPTION,
			[
				'terms'      => [ $term_id ],
				'post_types' => [ $type ],
			]
		);
		$remote   = static fn(): string => 'https://other.example/category/blog/';
		$requests = [];
		$http     = static function ( $preempt, array $args, string $url ) use ( &$requests ): array {
			$requests[] = $url;
			return [ 'response' => [ 'code' => 200 ] ];
		};
		add_filter( 'term_link', $remote );
		add_filter( 'pre_http_request', $http, 10, 3 );
		try {
			$status  = Diagnostics::status();
			$checks  = Diagnostics::check( $status );
			$archive = '/?post_type=drc_books&random=1';
			$paths   = array_unique( [ '/random/', '/?random=1', $status['random_path'], $archive ] );
			self::assertSame( array_map( 'home_url', $paths ), $requests );
			self::assertSame( $archive, end( $checks )['path'] );
		} finally {
			remove_filter( 'pre_http_request', $http, 10 );
			remove_filter( 'term_link', $remote );
			unregister_post_type( $type );
		}
	}
}
