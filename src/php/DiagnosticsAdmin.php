<?php
/**
 * Redirect checks on the plugin settings screen.
 *
 * @package DisableRandomContent
 */

namespace KAGG\DisableRandomContent;

/**
 * Runs administrator-requested checks and displays the recent result.
 */
final class DiagnosticsAdmin {
	/** Form action and nonce name. */
	public const ACTION = 'disable_random_content_check';

	/** Short-lived site-specific result. */
	private const RESULT = 'disable_random_content_check_result';

	/** Handle the diagnostic form and return to the settings screen.
	 *
	 * @noinspection ForgottenDebugOutputInspection
	 */
	public static function run(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to check this site’s redirects.', 'disable-random-content' ), '', [ 'response' => 403 ] );
		}

		if ( ! isset( $_POST['_wpnonce'] ) ) {
			wp_die( esc_html__( 'Submit the check from the plugin settings screen.', 'disable-random-content' ), '', [ 'response' => 405 ] );
		}

		check_admin_referer( self::ACTION );

		if ( ! Settings::is_demo() ) {
			$status = Diagnostics::status();
			set_transient(
				self::RESULT,
				[
					'status' => $status,
					'checks' => Diagnostics::check( $status ),
					'time'   => time(),
				],
				15 * MINUTE_IN_SECONDS
			);
		}

		wp_safe_redirect( Settings::page_url( true ) );
		exit;
	}

	/** Render the redirect check panel on the settings screen. */
	public static function render(): void {
		$status    = Diagnostics::status();
		$supported = 'unsupported' !== $status['effective_mode'];
		$demo      = Settings::is_demo();
		$result    = $supported && ! $demo ? get_transient( self::RESULT ) : false;
		$current   = $result && $status === $result['status'];
		$labels    = [
			'unsupported' => __( 'Requires WordPress 7.2', 'disable-random-content' ),
			'disabled'    => __( 'Disabled', 'disable-random-content' ),
			'selected'    => __( 'Selected archives only', 'disable-random-content' ),
			'enabled'     => __( 'Enabled site-wide', 'disable-random-content' ),
		];
		?>
		<section class="drc-settings-panel" id="drc-diagnostics" aria-labelledby="drc-diagnostics-title">
			<h2 id="drc-diagnostics-title"><?php esc_html_e( 'Check', 'disable-random-content' ); ?></h2>
			<dl class="drc-status">
				<div><dt><?php esc_html_e( 'Saved mode', 'disable-random-content' ); ?></dt><dd><?php echo esc_html( $labels[ $status['configured_mode'] ] ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Effective WordPress mode', 'disable-random-content' ); ?></dt><dd><?php echo esc_html( $labels[ $status['effective_mode'] ] ); ?></dd></div>
			</dl>
			<?php if ( $status['filter_conflict'] ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'WordPress is using a different mode from the saved setting. A filter from another plugin or custom code may be overriding it.', 'disable-random-content' ); ?></p></div>
			<?php endif; ?>
			<?php if ( $supported && $demo ) : ?>
				<p><?php esc_html_e( 'Playground cannot run the HTTP check for this demo. Use Open demo homepage above to try the redirect links in your browser.', 'disable-random-content' ); ?></p>
			<?php elseif ( $supported ) : ?>
				<p><?php esc_html_e( 'Check the site-wide random URLs and one allowed archive on this domain, when available, as a logged-out visitor.', 'disable-random-content' ); ?></p>
				<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
					<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
					<?php wp_nonce_field( self::ACTION ); ?>
					<?php submit_button( __( 'Check random redirects', 'disable-random-content' ), 'secondary', 'drc_check', false ); ?>
				</form>
			<?php endif; ?>
			<?php if ( $current ) : ?>
				<?php self::render_results( $result['checks'], $result['time'] ); ?>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * Show each HTTP response and explain unexpected results.
	 *
	 * @param array $checks     HTTP results.
	 * @param int   $checked_at Check time as a Unix timestamp.
	 */
	private static function render_results( array $checks, int $checked_at ): void {
		$labels = [
			'random_redirect' => __( 'WordPress random redirect detected', 'disable-random-content' ),
			'no_redirect'     => __( 'No redirect', 'disable-random-content' ),
			'redirect'        => __( 'Redirect with an unconfirmed source', 'disable-random-content' ),
			'unverified'      => __( 'Could not verify', 'disable-random-content' ),
		];
		?>
		<h3><?php esc_html_e( 'HTTP results', 'disable-random-content' ); ?></h3>
		<p class="description">
			<?php
			printf(
				/* translators: %s: Date and time of the check. */
				esc_html__( 'Checked %s.', 'disable-random-content' ),
				esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $checked_at ) )
			);
			?>
		</p>
		<?php if ( in_array( true, array_column( $checks, 'unexpected' ), true ) ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'A public response differs from the saved mode. A filter from another plugin or custom code, cached redirects, or the site’s routing can affect the result. Check that the site or archive has eligible published posts.', 'disable-random-content' ); ?></p></div>
		<?php endif; ?>
		<?php if ( in_array( 'certificate', array_column( $checks, 'error_type' ), true ) ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'WordPress could not verify this site’s HTTPS certificate. If this is a local site, configure WordPress to trust its local certificate, then run the check again.', 'disable-random-content' ); ?></p></div>
		<?php endif; ?>
		<table class="widefat striped drc-check-results">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'URL', 'disable-random-content' ); ?></th>
				<th scope="col"><?php esc_html_e( 'HTTP status', 'disable-random-content' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Result', 'disable-random-content' ); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $checks as $check ) : ?>
				<tr>
					<th scope="row"><code><?php echo esc_html( $check['path'] ); ?></code></th>
					<td><?php echo esc_html( $check['status'] ?: '—' ); ?></td>
					<td>
						<?php echo esc_html( $labels[ $check['result'] ] ); ?>
						<?php if ( $check['location'] || $check['error'] ) : ?>
							<div class="description"><?php echo esc_html( $check['location'] ?: $check['error'] ); ?></div>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}
}
