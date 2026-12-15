<?php
/**
 * Search diagnostics settings and event table.
 *
 * @package Alynt_Enhanced_Search
 * @since   1.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<section id="alynt-es-diagnostics" aria-labelledby="alynt-es-diagnostics-title">
	<h2 id="alynt-es-diagnostics-title"><?php esc_html_e( 'Search diagnostics', 'alynt-enhanced-search' ); ?></h2>
	<?php if ( isset( $clear_notices[ $clear_result ] ) ) : ?>
		<div class="notice notice-<?php echo 'failed' === $clear_result ? 'error' : 'success'; ?> inline is-dismissible">
			<p><?php echo esc_html( $clear_notices[ $clear_result ] ); ?></p>
		</div>
	<?php endif; ?>
	<p>
		<?php
		printf(
			/* translators: 1: Maximum number of events. 2: Number of days. */
			esc_html__( 'Records up to %1$d recent search failures for %2$d days. Search terms and request details are excluded.', 'alynt-enhanced-search' ),
			(int) Alynt_ES_Diagnostics::MAX_EVENTS,
			(int) Alynt_ES_Diagnostics::RETENTION_DAYS
		);
		?>
	</p>
	<p>
		<?php
		printf(
			/* translators: 1: Plugin version. 2: WordPress version. 3: PHP version. */
			esc_html__( 'Alynt Enhanced Search %1$s · WordPress %2$s · PHP %3$s', 'alynt-enhanced-search' ),
			esc_html( ALYNT_ES_VERSION ),
			esc_html( get_bloginfo( 'version' ) ),
			esc_html( PHP_VERSION )
		);
		?>
	</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" class="alynt-es-diagnostics-save">
		<?php settings_fields( $settings_group ); ?>
		<input type="hidden" name="<?php echo esc_attr( Alynt_ES_Diagnostics::ENABLED_OPTION ); ?>" value="0">
		<label>
			<input type="checkbox" name="<?php echo esc_attr( Alynt_ES_Diagnostics::ENABLED_OPTION ); ?>" value="1" <?php checked( $enabled ); ?>>
			<?php esc_html_e( 'Record search diagnostics', 'alynt-enhanced-search' ); ?>
		</label>
		<?php submit_button( __( 'Save diagnostics setting', 'alynt-enhanced-search' ), 'secondary' ); ?>
	</form>

	<?php if ( empty( $events ) ) : ?>
		<p><?php esc_html_e( 'There are no recent diagnostic events.', 'alynt-enhanced-search' ); ?></p>
	<?php else : ?>
		<table class="widefat striped">
			<caption class="screen-reader-text"><?php esc_html_e( 'Recent search diagnostic events', 'alynt-enhanced-search' ); ?></caption>
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Date and time (UTC)', 'alynt-enhanced-search' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Severity', 'alynt-enhanced-search' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Event', 'alynt-enhanced-search' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $events as $event ) : ?>
					<tr>
						<td><?php echo esc_html( $event['timestamp'] ); ?></td>
						<td><?php echo 'error' === $event['level'] ? esc_html_x( 'Error', 'diagnostic severity', 'alynt-enhanced-search' ) : esc_html_x( 'Warning', 'diagnostic severity', 'alynt-enhanced-search' ); ?></td>
						<td><?php echo esc_html( $event['message'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( $export_action ); ?>">
			<?php wp_nonce_field( $export_action ); ?>
			<?php submit_button( __( 'Download diagnostic events (JSON)', 'alynt-enhanced-search' ), 'secondary' ); ?>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="alynt-es-diagnostics-clear">
			<input type="hidden" name="action" value="<?php echo esc_attr( $clear_action ); ?>">
			<?php wp_nonce_field( $clear_action ); ?>
			<label>
				<input type="checkbox" name="alynt_es_confirm_clear" value="1" required>
				<?php esc_html_e( 'Clear all recorded search diagnostic events', 'alynt-enhanced-search' ); ?>
			</label>
			<?php submit_button( __( 'Clear diagnostic events', 'alynt-enhanced-search' ), 'delete' ); ?>
		</form>
	<?php endif; ?>
</section>
