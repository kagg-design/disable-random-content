<?php
/**
 * Integration tests for the short random permalink response.
 *
 * @package DisableRandomContent
 */

namespace KAGG\DisableRandomContent\Tests\Integration;

use KAGG\DisableRandomContent\Settings;
use RuntimeException;
use WP_UnitTestCase;

/**
 * Exercise the real permalink parser, including routes owned by other content.
 *
 * @group integration
 */
class Early404IntegrationTest extends WP_UnitTestCase {

	/**
	 * Original request method.
	 *
	 * @var string|null
	 */
	private ?string $method = null;

	/** Capture the status before the response exits the PHP process. */
	public function set_up(): void {
		parent::set_up();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Restore the test environment unchanged.
		$this->method              = $_SERVER['REQUEST_METHOD'] ?? null;
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$this->set_permalink_structure( '/%postname%/' );
		add_filter(
			'status_header',
			static function ( $header, $status ) {
				if ( doing_action( 'parse_request' ) ) {
					self::assertSame( 404, $status );
					throw new RuntimeException( 'Early 404' );
				}
				return $header;
			},
			10,
			2
		);
	}

	/** Restore the HTTP method. */
	public function tear_down(): void {
		if ( null === $this->method ) {
			unset( $_SERVER['REQUEST_METHOD'] );
		} else {
			$_SERVER['REQUEST_METHOD'] = $this->method;
		}
		// The option is rolled back, but WP_Rewrite keeps the in-memory base.
		$GLOBALS['wp_rewrite']->random_base = '';
		parent::tear_down();
	}

	/**
	 * Check that the request ends before the main query begins.
	 *
	 * @param string $path Site-relative path.
	 */
	private function assert_early_404( string $path ): void {
		add_action(
			'pre_get_posts',
			static function ( $query ) {
				self::assertFalse( $query->is_main_query(), 'The main query should not run.' );
			}
		);
		$this->expectException( RuntimeException::class );
		$this->expectExceptionMessage( 'Early 404' );
		$this->go_to( home_url( $path ) );
	}

	/** Only the unused base can bypass normal WordPress handling. */
	public function test_only_the_unused_base_exits_early(): void {
		$this->go_to( home_url( '/?random=1' ) );
		self::assertTrue( is_home() );
		$this->go_to( home_url( '/random/another-page/' ) );
		self::assertTrue( is_404() );
		$this->go_to( home_url( '/random/?lang=fr' ) );
		self::assertTrue( is_404() );
		$this->assert_early_404( '/random/' );
	}

	/** Real pages and posts retain the slug, even when published after activation. */
	public function test_content_at_the_base_takes_precedence(): void {
		foreach ( [ 'page', 'post' ] as $type ) {
			$id = self::factory()->post->create(
				[
					'post_name' => 'random',
					'post_type' => $type,
				]
			);
			$this->go_to( home_url( '/random/' ) );
			self::assertSame( $id, get_queried_object_id() );
			wp_delete_post( $id, true );
		}
		$this->assert_early_404( '/random/' );
	}

	/** WordPress translates the default base in the site's language. */
	public function test_localized_base_preserves_real_content(): void {
		add_filter(
			'gettext_with_context',
			static fn( $text, $original, $context ) => 'random content permalink base' === $context ? 'aleatorio' : $text,
			10,
			3
		);
		$this->go_to( home_url( '/random/' ) );
		self::assertTrue( is_404() );
		$page = self::factory()->post->create(
			[
				'post_type' => 'page',
				'post_name' => 'aleatorio',
			]
		);
		$this->go_to( home_url( '/aleatorio/' ) );
		self::assertSame( $page, get_queried_object_id() );
		wp_delete_post( $page, true );
		$this->assert_early_404( '/aleatorio/' );
	}

	/** A customized base works with index permalinks and HEAD requests. */
	public function test_custom_index_permalink(): void {
		global $wp_rewrite;

		$this->set_permalink_structure( '/index.php/%postname%/' );
		$wp_rewrite->set_random_base( 'shuffle' );
		$_SERVER['REQUEST_METHOD'] = 'HEAD';
		$this->assert_early_404( '/index.php/shuffle/' );
	}

	/** Another rewrite with the same path can serve a different page. */
	public function test_custom_rewrite_takes_precedence(): void {
		$id = self::factory()->post->create( [ 'post_type' => 'page' ] );
		add_filter( 'option_rewrite_rules', static fn( $rules ) => [ '^random/?$' => 'index.php?page_id=' . $id ] + $rules );
		$this->go_to( home_url( '/random/' ) );
		self::assertSame( $id, get_queried_object_id() );
	}

	/** The early response must not override a later explicit opt-in or handle POST. */
	public function test_non_get_and_filter_override_fall_through(): void {
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$this->go_to( home_url( '/random/' ) );
		self::assertTrue( is_404() );

		$_SERVER['REQUEST_METHOD'] = 'GET';
		add_filter( 'wp_enable_random_content_redirect', '__return_true', 20 );
		$this->go_to( home_url( '/random/' ) );
		self::assertTrue( wp_is_random_content_redirect_enabled() );
	}

	/** The site-wide random route remains available in Enabled mode. */
	public function test_enabled_base_still_selects_a_post(): void {
		$post = self::factory()->post->create();
		update_option( Settings::OPTION, [ 'mode' => 'enabled' ] );
		$this->go_to( home_url( '/random/' ) );
		self::assertTrue( wp_is_random_content_query( $GLOBALS['wp_query'] ) );
		self::assertSame( $post, $GLOBALS['wp_query']->post->ID );
	}

	/** A selected archive retains both random link formats, including a custom base. */
	public function test_selected_archive_with_custom_base(): void {
		global $wp_rewrite;

		$wp_rewrite->set_random_base( 'aleatorio' );
		create_initial_taxonomies();
		$blog = self::factory()->category->create( [ 'slug' => 'blog' ] );
		$post = self::factory()->post->create( [ 'post_category' => [ $blog ] ] );
		update_option( Settings::OPTION, [ 'terms' => [ $blog ] ] );
		foreach ( [ '/aleatorio/category/blog/', '/category/blog/?random=1' ] as $url ) {
			$this->go_to( home_url( $url ) );
			self::assertTrue( wp_is_random_content_query( $GLOBALS['wp_query'] ), $url );
			self::assertSame( $post, $GLOBALS['wp_query']->post->ID );
		}
	}
}
