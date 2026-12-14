<?php
/**
 * Read redirect policy and check public random URLs.
 *
 * @package DisableRandomContent
 */

namespace KAGG\DisableRandomContent;

use WP_Rewrite;
use WP_Term;

/**
 * Shares redirect status between the settings screen, Abilities API, and WP-CLI.
 */
final class Diagnostics {
	/** Group plugin abilities in the WordPress registry. */
	public static function register_ability_category(): void {
		wp_register_ability_category(
			'disable-random-content',
			[
				'label'       => __( 'Disable Random Content', 'disable-random-content' ),
				'description' => __( 'Status of WordPress random content redirects.', 'disable-random-content' ),
			]
		);
	}

	/** Register the read-only site status ability. */
	public static function register_ability(): void {
		wp_register_ability(
			'disable-random-content/get-status',
			[
				'label'               => __( 'Get random redirect status', 'disable-random-content' ),
				'description'         => __( 'Report the configured and effective WordPress random redirect modes for this site.', 'disable-random-content' ),
				'category'            => 'disable-random-content',
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'site_url'          => [ 'type' => 'string' ],
						'configured_mode'   => [
							'type' => 'string',
							'enum' => [ 'disabled', 'selected', 'enabled' ],
						],
						'effective_mode'    => [
							'type' => 'string',
							'enum' => [ 'unsupported', 'disabled', 'selected', 'enabled' ],
						],
						'allowed_terms'     => [
							'type'  => 'array',
							'items' => [ 'type' => 'integer' ],
						],
						'allowed_types'     => [
							'type'  => 'array',
							'items' => [ 'type' => 'string' ],
						],
						'random_path'       => [ 'type' => 'string' ],
						'pretty_permalinks' => [ 'type' => 'boolean' ],
						'filter_conflict'   => [ 'type' => 'boolean' ],
					],
				],
				'execute_callback'    => [ self::class, 'status' ],
				'permission_callback' => static fn(): bool => current_user_can( 'manage_options' ),
				'meta'                => [
					'show_in_rest' => true,
					'annotations'  => [
						'readonly'    => true,
						'destructive' => false,
						'idempotent'  => true,
					],
				],
			]
		);
	}

	/**
	 * Read this site's policy and the result of WordPress's effective filter.
	 *
	 * @return array Site status.
	 */
	public static function status(): array {
		global $wp_rewrite;

		$settings   = Settings::get();
		$configured = Settings::mode( $settings );
		$supported  = function_exists( 'wp_is_random_content_redirect_enabled' ) && method_exists( WP_Rewrite::class, 'get_random_base' );
		$effective  = 'unsupported';

		if ( $supported ) {
			$selected  = 'selected' === $configured ? 'selected' : 'enabled';
			$effective = wp_is_random_content_redirect_enabled() ? $selected : 'disabled';
		}

		return [
			'site_url'          => home_url( '/' ),
			'configured_mode'   => $configured,
			'effective_mode'    => $effective,
			'allowed_terms'     => array_values( $settings['terms'] ),
			'allowed_types'     => array_values( $settings['post_types'] ),
			'random_path'       => $supported ? user_trailingslashit( '/' . $wp_rewrite->root . $wp_rewrite->get_random_base() ) : '',
			'pretty_permalinks' => $wp_rewrite->using_permalinks(),
			'filter_conflict'   => $supported && $configured !== $effective,
		];
	}

	/**
	 * Inspect global random URLs and one allowed archive on the current origin.
	 *
	 * @param array $status Site status from status().
	 * @return array HTTP results.
	 */
	public static function check( array $status ): array {
		global $wp_rewrite;

		if ( 'unsupported' === $status['effective_mode'] ) {
			return [];
		}

		$site_wide = 'enabled' === $status['configured_mode'];

		// Core omits this rule when a published page or post occupies the random base.
		$index           = $wp_rewrite->root . $wp_rewrite->get_random_base() . '/?$';
		$pretty_redirect = $site_wide && $status['pretty_permalinks'] && isset( $wp_rewrite->random_rewrite_rules()[ $index ] );

		$results = [];
		foreach ( array_unique( [ '/random/', '/?random=1', $status['random_path'] ] ) as $path ) {
			$result         = self::probe( home_url( $path ), $path );
			$expects_random = $site_wide && ( '/?random=1' === $path || ( $pretty_redirect && $status['random_path'] === $path ) );

			$result['unexpected'] = $expects_random
				? 'no_redirect' === $result['result']
				: 'random_redirect' === $result['result'];
			$results[]            = $result;
		}

		if ( 'selected' === $status['configured_mode'] ) {
			$archive = self::sample_archive_url( $status );
			if ( '' !== $archive && home_url( '/?random=1' ) !== $archive ) {
				$result               = self::probe( $archive, wp_make_link_relative( $archive ) );
				$result['unexpected'] = in_array( $result['result'], [ 'no_redirect', 'redirect' ], true );
				$results[]            = $result;
			}
		}

		return $results;
	}

	/**
	 * Find a saved archive with a public URL on this site's origin.
	 *
	 * @param array $status Site status from status().
	 * @return string An archive URL with the random flag, or an empty string.
	 */
	private static function sample_archive_url( array $status ): string {
		$origin_keys = array_flip( [ 'scheme', 'host', 'port' ] );
		$origin      = array_intersect_key( wp_parse_url( $status['site_url'] ) ?: [], $origin_keys );
		$same_origin = static fn( $link ): bool => is_string( $link ) &&
			isset( $origin['scheme'], $origin['host'] ) &&
			array_intersect_key( wp_parse_url( $link ) ?: [], $origin_keys ) === $origin;

		$link = WPML::with_original_terms(
			static function () use ( $status, $same_origin ): string {
				foreach ( $status['allowed_terms'] as $term_id ) {
					$term     = get_term( $term_id );
					$taxonomy = $term instanceof WP_Term ? get_taxonomy( $term->taxonomy ) : false;
					if ( ! $taxonomy || ! Settings::supports_taxonomy( $taxonomy ) ) {
						continue;
					}

					$link = get_term_link( $term );
					if ( $same_origin( $link ) ) {
						return $link;
					}
				}
				return '';
			}
		);

		if ( '' !== $link ) {
			return add_query_arg( 'random', '1', $link );
		}

		foreach ( array_intersect( $status['allowed_types'], array_keys( Settings::post_types() ) ) as $name ) {
			$link = get_post_type_archive_link( $name );
			if ( $same_origin( $link ) ) {
				return add_query_arg( 'random', '1', $link );
			}
		}

		return '';
	}

	/**
	 * Check a public URL without following redirects or sending login cookies.
	 *
	 * @param string $url  Public URL to request.
	 * @param string $path Path to show in the result.
	 * @return array Observed result.
	 */
	private static function probe( string $url, string $path ): array {
		$response = wp_safe_remote_get(
			$url,
			[
				'redirection'         => 0,
				'timeout'             => 3,
				'limit_response_size' => 1024,
			]
		);
		$result   = [
			'path'       => $path,
			'result'     => 'unverified',
			'status'     => 0,
			'location'   => '',
			'error_type' => '',
			'error'      => '',
		];

		if ( is_wp_error( $response ) ) {
			$result['error']      = $response->get_error_message();
			$result['error_type'] = preg_match( '/\b(?:cURL error 60|certificate verify failed|self.signed certificate)\b/i', $result['error'] )
				? 'certificate'
				: 'request';
			return $result;
		}

		$result['status'] = (int) wp_remote_retrieve_response_code( $response );
		if ( 401 === $result['status'] ) {
			$result['error_type'] = 'authentication';
			$result['error']      = __( 'This URL requires authentication. On a protected staging site, use its credentials in a private window without signing in to WordPress.', 'disable-random-content' );
			return $result;
		}

		$location           = wp_remote_retrieve_header( $response, 'location' );
		$result['location'] = is_string( $location ) ? wp_sanitize_redirect( $location ) : '';
		$robots             = implode( ',', (array) wp_remote_retrieve_header( $response, 'x-robots-tag' ) );

		if ( $result['status'] >= 300 && $result['status'] < 400 && '' !== $result['location'] ) {
			// Core uses a 302 and sends "noindex, follow" on its random redirects.
			$directives       = array_map( 'trim', explode( ',', strtolower( $robots ) ) );
			$result['result'] = 302 === $result['status'] && in_array( 'noindex', $directives, true ) && in_array( 'follow', $directives, true )
				? 'random_redirect'
				: 'redirect';
		} elseif ( ( $result['status'] >= 200 && $result['status'] < 300 ) || in_array( $result['status'], [ 404, 410 ], true ) ) {
			$result['result'] = 'no_redirect';
		}

		return $result;
	}
}
