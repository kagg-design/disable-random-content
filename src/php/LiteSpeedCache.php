<?php
/**
 * Invalidate affected random responses in LiteSpeed Cache.
 *
 * @package DisableRandomContent
 */

namespace KAGG\DisableRandomContent;

use WP_Post;
use WP_Query;
use WP_Term;

/**
 * Uses LiteSpeed's public cache tag and URL purge actions.
 */
final class LiteSpeedCache {
	/** Cache tag shared by random requests on the current site. */
	private const TAG = 'disable-random-content';

	/** Watch the option written by both Settings and WP-CLI. */
	public static function add_hooks(): void {
		add_action( 'add_option_' . Settings::OPTION, [ self::class, 'added' ], 10, 2 );
		add_action( 'update_option_' . Settings::OPTION, [ self::class, 'changed' ], 10, 2 );
		add_action( 'litespeed_tag_finalize', [ self::class, 'tag_random_request' ] );
		add_filter( 'wp_redirect_status', [ self::class, 'prevent_caching_random_redirect' ], PHP_INT_MAX );
	}

	/** Detach the cache hooks on plugin deactivation. */
	public static function remove_hooks(): void {
		remove_action( 'add_option_' . Settings::OPTION, [ self::class, 'added' ] );
		remove_action( 'update_option_' . Settings::OPTION, [ self::class, 'changed' ] );
		remove_action( 'litespeed_tag_finalize', [ self::class, 'tag_random_request' ] );
		remove_filter( 'wp_redirect_status', [ self::class, 'prevent_caching_random_redirect' ], PHP_INT_MAX );
	}

	/**
	 * Keep eligible random redirects uncached even without LiteSpeed's Drop Query String rules.
	 *
	 * @param int $status Redirect status code.
	 * @return int Redirect status code.
	 */
	public static function prevent_caching_random_redirect( int $status ): int {
		global $wp_the_query;

		if (
			302 === $status && $wp_the_query instanceof WP_Query && $wp_the_query->post instanceof WP_Post &&
			wp_is_random_content_query( $wp_the_query )
		) {
			do_action( 'litespeed_control_set_nocache', 'random redirect' );
		}

		return $status;
	}

	/**
	 * Tag random URLs even when the current mode serves an archive or a 404.
	 */
	public static function tag_random_request(): void {
		global $wp;

		$request = rtrim( rawurldecode( $wp->request ?? '' ), '/' );
		$base    = rawurldecode( RandomArchives::random_base_path() );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Classify a public GET; no settings are changed.
		if ( isset( $_GET['random'] ) || $request === $base || 0 === strpos( $request, $base . '/' ) ) {
			do_action( 'litespeed_tag_add', self::TAG );
		}
	}

	/**
	 * Compare the first saved option against the default disabled policy.
	 *
	 * @param string $option Added option name.
	 * @param mixed  $value  Saved settings.
	 *
	 * @noinspection PhpUnusedParameterInspection
	 */
	public static function added( string $option, $value ): void {
		self::changed( [], $value );
	}

	/**
	 * Purge cached random responses when the effective selection changes.
	 *
	 * @param mixed $old_value Previous option.
	 * @param mixed $new_value Saved option.
	 */
	public static function changed( $old_value, $new_value ): void {
		if ( ! has_action( 'litespeed_purge_url' ) ) {
			return;
		}

		$previous          = Settings::normalize( $old_value );
		$current           = Settings::normalize( $new_value );
		$was_site_wide     = 'enabled' === Settings::mode( $previous );
		$is_site_wide      = 'enabled' === Settings::mode( $current );
		$site_wide_changed = $was_site_wide !== $is_site_wide;
		$terms             = self::changed_archives( $previous, $current, 'terms', $site_wide_changed );
		$types             = self::changed_archives( $previous, $current, 'post_types', $site_wide_changed );

		if ( ! $site_wide_changed && ! $terms && ! $types ) {
			return;
		}

		// Also covers previously visited author, translated and other random URLs with this tag.
		do_action( 'litespeed_purge', self::TAG );

		// Known URLs can still have entries from before the tag was added.
		$urls = $site_wide_changed ? self::random_urls( home_url( '/' ), RandomArchives::random_base_path() ) : [];
		$urls = array_merge( $urls, self::archive_urls( $terms, $types ) );
		foreach ( array_unique( $urls ) as $url ) {
			do_action( 'litespeed_purge_url', $url );
		}
	}

	/**
	 * Identify which stored selections need their older cache entries purged.
	 *
	 * @param array  $previous          Previous settings.
	 * @param array  $current           Saved settings.
	 * @param string $key               Selection field.
	 * @param bool   $site_wide_changed Whether site-wide random redirects were toggled.
	 * @return array Affected archive selections.
	 */
	private static function changed_archives( array $previous, array $current, string $key, bool $site_wide_changed ): array {
		if ( $site_wide_changed ) {
			return array_unique( array_merge( $previous[ $key ], $current[ $key ] ) );
		}

		$before = 'selected' === Settings::mode( $previous ) ? $previous[ $key ] : [];
		$after  = 'selected' === Settings::mode( $current ) ? $current[ $key ] : [];
		return array_merge( array_diff( $before, $after ), array_diff( $after, $before ) );
	}

	/**
	 * Resolve the two URL forms for the affected taxonomy and post type archives.
	 *
	 * @param int[]    $term_ids   Term IDs.
	 * @param string[] $post_types Post type names.
	 * @return string[] URLs to purge.
	 */
	private static function archive_urls( array $term_ids, array $post_types ): array {
		$urls = WPML::with_original_terms(
			static function () use ( $term_ids ): array {
				$urls = [];
				foreach ( $term_ids as $id ) {
					$term = get_term( $id );
					if ( ! $term instanceof WP_Term ) {
						continue;
					}

					$link = get_term_link( $term );
					if ( is_string( $link ) ) {
						array_push( $urls, ...self::random_urls( $link, RandomArchives::term_random_path( $term ) ) );
					}
				}
				return $urls;
			}
		);

		$eligible_types = Settings::post_types();
		foreach ( array_intersect_key( $eligible_types, array_flip( $post_types ) ) as $name => $type ) {
			$link = get_post_type_archive_link( $name );
			if ( ! $link ) {
				continue;
			}

			$slug = is_string( $type->has_archive ) ? $type->has_archive : ( $type->rewrite['slug'] ?? '' );
			$path = is_array( $type->rewrite ) && '' !== $slug ? RandomArchives::random_base_path() . '/' . $slug : '';
			array_push( $urls, ...self::random_urls( $link, $path ) );
		}

		return $urls;
	}

	/**
	 * Build both public random URLs starting from the regular archive URL.
	 *
	 * @param string $link Archive or homepage URL.
	 * @param string $path Site-relative pretty path.
	 * @return string[] URLs to purge.
	 */
	private static function random_urls( string $link, string $path ): array {
		global $wp_rewrite;

		$urls = [ add_query_arg( 'random', '1', $link ) ];

		if ( '' !== $path && $wp_rewrite->using_permalinks() ) {
			$urls[] = home_url( user_trailingslashit( $path ) );
		}

		return $urls;
	}
}
