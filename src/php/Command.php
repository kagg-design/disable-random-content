<?php
/**
 * WP-CLI commands for WordPress random redirects.
 *
 * @package DisableRandomContent
 */

// phpcs:ignore Generic.Commenting.DocComment.MissingShort
/** @noinspection PhpUndefinedClassInspection */

namespace KAGG\DisableRandomContent;

use WP_CLI;

/**
 * Read or change the current site's redirect policy.
 */
final class Command {
	/**
	 * Show the configured and effective random redirect modes.
	 *
	 * ## OPTIONS
	 *
	 * [--check-http]
	 * : Also request the public, site-wide random URLs.
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: text
	 * options:
	 *   - text
	 *   - json
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp random-content status --check-http --format=json
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Command options.
	 *
	 * @noinspection PhpUnusedParameterInspection
	 */
	public function status( array $args, array $assoc_args ): void {
		$status = Diagnostics::status();

		if ( ! empty( $assoc_args['check-http'] ) ) {
			$status['http_checks'] = Diagnostics::check( $status );
		}

		if ( 'json' === ( $assoc_args['format'] ?? 'text' ) ) {
			WP_CLI::line( wp_json_encode( $status, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE ) );
			return;
		}

		$checks = $status['http_checks'] ?? [];
		unset( $status['http_checks'] );

		foreach ( $status as $key => $value ) {
			if ( is_array( $value ) ) {
				$value = implode( ', ', $value );
			} elseif ( is_bool( $value ) ) {
				$value = $value ? 'yes' : 'no';
			}
			WP_CLI::line( "$key: $value" );
		}

		foreach ( $checks as $check ) {
			WP_CLI::line(
				sprintf(
					'%s: %s %s%s %s %s',
					$check['path'],
					$check['status'] ?: '-',
					$check['result'],
					$check['unexpected'] ? ' (unexpected response)' : '',
					$check['location'],
					$check['error']
				)
			);
		}
	}

	/**
	 * Enable random redirects globally or only in the listed categories.
	 *
	 * ## OPTIONS
	 *
	 * [--category=<slugs>]
	 * : Comma-separated slugs of post categories to allow.
	 *
	 * [--product-category=<slugs>]
	 * : Comma-separated slugs of WooCommerce product categories to allow.
	 *
	 * ## EXAMPLES
	 *
	 *     wp random-content enable
	 *     wp random-content enable --category=news,guides --product-category=sale
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Command options.
	 *
	 * @noinspection PhpUnusedParameterInspection
	 */
	public function enable( array $args, array $assoc_args ): void {
		if ( ! isset( $assoc_args['category'] ) && ! isset( $assoc_args['product-category'] ) ) {
			$this->save( array_merge( Settings::get(), [ 'mode' => 'enabled' ] ) );
			return;
		}

		$terms = WPML::with_original_terms(
			fn(): array => array_merge(
				$this->category_ids( 'category', $assoc_args['category'] ?? null ),
				$this->category_ids( 'product_cat', $assoc_args['product-category'] ?? null )
			)
		);

		$this->save( [ 'terms' => $terms ] );
	}

	/**
	 * Disable random redirects for the site, keeping the saved archive selections.
	 *
	 * ## EXAMPLES
	 *
	 *     wp random-content disable
	 */
	public function disable(): void {
		$this->save( array_merge( Settings::get(), [ 'mode' => 'disabled' ] ) );
	}

	/**
	 * Resolve category slugs before changing the site option.
	 *
	 * @param string      $taxonomy Category taxonomy.
	 * @param string|null $slugs    Comma-separated slugs, if supplied.
	 * @return int[] Category IDs.
	 */
	private function category_ids( string $taxonomy, ?string $slugs ): array {
		if ( null === $slugs ) {
			return [];
		}

		$object = get_taxonomy( $taxonomy );
		if ( ! $object || ! Settings::supports_taxonomy( $object ) ) {
			WP_CLI::error( sprintf( 'Random redirects are unavailable for the "%s" taxonomy on this site.', $taxonomy ) );
		}

		$ids = [];
		foreach ( array_map( 'trim', explode( ',', $slugs ) ) as $slug ) {
			$term = get_term_by( 'slug', $slug, $taxonomy );
			if ( ! $term ) {
				WP_CLI::error( sprintf( 'Category slug "%s" was not found in "%s".', $slug, $taxonomy ) );
			}
			$ids[] = $term->term_id;
		}

		return $ids;
	}

	/**
	 * Save one complete policy so a failed category lookup changes nothing.
	 *
	 * @param array $settings Requested settings.
	 */
	private function save( array $settings ): void {
		$value = ( new Settings() )->sanitize( $settings );
		update_option( Settings::OPTION, $value );
		if ( Settings::get() !== $value ) {
			WP_CLI::error( 'Could not save the random redirect settings.' );
		}

		$status = Diagnostics::status();
		WP_CLI::success( 'Random redirect mode saved: ' . $status['configured_mode'] . '.' );

		if ( 'unsupported' === $status['effective_mode'] ) {
			WP_CLI::warning( 'This setting takes effect on WordPress 7.2 or later.' );
		} elseif ( $status['filter_conflict'] ) {
			WP_CLI::warning( 'The effective WordPress mode differs. A filter from another plugin or custom code may be overriding it.' );
		}
	}
}
