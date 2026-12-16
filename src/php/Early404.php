<?php
/**
 * Short response for an unused random permalink.
 *
 * @package DisableRandomContent
 */

namespace KAGG\DisableRandomContent;

use WP;

/**
 * Leave real content and other routes to WordPress.
 */
final class Early404 {

	/**
	 * Finish a disabled random request before WordPress runs the main query.
	 *
	 * @param WP $wp Parsed request.
	 */
	public static function maybe_send( WP $wp ): void {
		if (
			! $wp->did_permalink || '' === $wp->request || $wp !== $GLOBALS['wp'] ||
			! isset( $_SERVER['REQUEST_METHOD'] ) ||
			( 'GET' !== $_SERVER['REQUEST_METHOD'] && 'HEAD' !== $_SERVER['REQUEST_METHOD'] ) ||
			! empty( $_SERVER['QUERY_STRING'] ) || ! empty( $wp->extra_query_vars ) ||
			is_admin() || ! self::is_unused_base( $wp )
		) {
			return;
		}

		status_header( 404 );
		// If another callback already started the response, let WordPress finish it.
		if ( headers_sent() ) {
			return;
		}
		nocache_headers();
		header( 'Content-Type: text/html; charset=UTF-8' );

		if ( 'GET' === $_SERVER['REQUEST_METHOD'] ) {
			$title = __( 'Page not found', 'disable-random-content' );
			?>
			<!doctype html>
			<html <?php language_attributes(); ?>>
			<head>
				<meta charset="utf-8">
				<meta name="viewport" content="width=device-width, initial-scale=1">
				<title><?php echo esc_html( $title ); ?></title>
			</head>
			<body>
				<h1><?php echo esc_html( $title ); ?></h1>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Go to the homepage', 'disable-random-content' ); ?></a>
			</body>
			</html>
			<?php
		}
		exit;
	}

	/**
	 * Only accept the standard WordPress post or page fallback, or an unmatched URL.
	 *
	 * @param WP $wp Parsed request.
	 * @return bool Whether the base can safely return a short 404.
	 */
	private static function is_unused_base( WP $wp ): bool {
		global $wp_rewrite;

		$vars = $wp->query_vars;
		if ( ! isset( $vars['name'] ) && ! isset( $vars['pagename'] ) && ! isset( $vars['error'] ) ) {
			return false;
		}

		$base = $wp_rewrite->get_random_base();
		$slug = rawurldecode( $base );
		if ( rawurldecode( $wp->request ) !== $wp_rewrite->root . $slug ) {
			return false;
		}

		// The standard permalink rules include an empty optional page number.
		if ( isset( $vars['page'] ) && '' === $vars['page'] ) {
			unset( $vars['page'] );
		}
		if ( [ 'name' => $slug ] !== $vars && [ 'pagename' => $slug ] !== $vars && [ 'error' => '404' ] !== $vars ) {
			return false;
		}
		if ( 'disabled' !== Settings::mode( Settings::get() ) || wp_is_random_content_redirect_enabled() ) {
			return false;
		}

		// A page or post can be published at this address without flushing the rules.
		return ! get_page_by_path( $base, OBJECT, [ 'page', 'post', 'attachment' ] );
	}
}
