<?php
namespace MaintenanceStatusForLibreNMS;

defined( 'ABSPATH' ) || exit;

function impact_label( mixed $impact ): string {
	return match ( $impact ) {
		'none'         => __( 'No impact', 'maintenance-status-for-librenms' ),
		'degraded'     => __( 'Degraded service', 'maintenance-status-for-librenms' ),
		'intermittent' => __( 'Intermittent connectivity', 'maintenance-status-for-librenms' ),
		'outage'       => __( 'Outage', 'maintenance-status-for-librenms' ),
		default        => '',
	};
}

function print_notices( array|false $feed ): void {
	if ( false === $feed ) {
		echo '<p class="dm-error" role="status">' . esc_html__( 'Maintenance status is temporarily unavailable. Please check back shortly.', 'maintenance-status-for-librenms' ) . '</p>';
		return;
	}
	[$company, $logo, $style] = display_brand( $feed );
	$zone                     = new \DateTimeZone( $feed['timezone'] );
	$groups                   = array(
		'active'    => array(),
		'scheduled' => array(),
		'completed' => array(),
	);
	foreach ( $feed['notices'] as $notice ) {
		$group              = in_array( $notice['status'], array( 'scheduled', 'completed' ), true ) ? $notice['status'] : 'active';
		$groups[ $group ][] = $notice;
	}
	?>
<div class="dm-surface<?php echo $style ? ' dm-themed' : ''; ?>" style="<?php echo esc_attr( $style ); ?>">
	<?php if ( '' !== $company || $logo ) : ?>
	<div class="dm-brand">
		<?php if ( $logo ) : ?>
			<img src="<?php echo esc_attr( $logo ); ?>" alt="<?php echo '' === $company ? esc_attr__( 'Company logo', 'maintenance-status-for-librenms' ) : ''; ?>">
		<?php endif; ?>
		<?php if ( '' !== $company ) : ?>
			<strong><?php echo esc_html( $company ); ?></strong>
		<?php endif; ?>
	</div>
<?php endif; ?>
	<?php if ( ! $groups['active'] && ! $groups['scheduled'] ) : ?>
	<div class="dm-empty">
		<svg width="34" height="34" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
			<rect x="4" y="6" width="24" height="22" rx="4"/><path d="M10 3v6m12-6v6M4 13h24M11 20l3 3 7-7"/>
		</svg>
		<div><strong><?php esc_html_e( 'No maintenance scheduled', 'maintenance-status-for-librenms' ); ?></strong><p><?php esc_html_e( 'There are no active or upcoming maintenance notices.', 'maintenance-status-for-librenms' ); ?></p></div>
	</div>
<?php endif; ?>
	<?php
	foreach ( array(
		'active'    => __( 'In progress', 'maintenance-status-for-librenms' ),
		'scheduled' => __( 'Upcoming maintenance', 'maintenance-status-for-librenms' ),
		'completed' => __( 'Recently completed', 'maintenance-status-for-librenms' ),
	) as $group => $title ) :
		?>
		<?php
		if ( ! $groups[ $group ] ) {
			continue; }
		?>
	<section class="dm-group">
		<h2><?php echo esc_html( $title ); ?></h2>
		<?php
		foreach ( $groups[ $group ] as $notice ) :
			$latest   = $notice['updates'][0];
			$impact   = impact_label( $notice['impact'] ?? null );
			$overdue  = 'completed' !== $group && strtotime( $notice['ends_at'] ) < time();
			$previous = array_slice( $notice['updates'], 1 );
			?>
			<article class="dm-card">
				<div class="dm-head">
					<h3><?php echo esc_html( $notice['title'] ); ?></h3>
					<span class="dm-badge dm-<?php echo esc_attr( $notice['status'] ); ?>"><?php echo esc_html( states()[ $notice['status'] ] ); ?></span>
				</div>
				<?php if ( $overdue ) : ?>
					<p class="dm-overdue"><?php esc_html_e( 'Overdue · The planned finish has passed. Completion has not been confirmed.', 'maintenance-status-for-librenms' ); ?></p>
				<?php endif; ?>
				<dl>
					<?php if ( $impact ) : ?>
						<dt><?php esc_html_e( 'Service impact', 'maintenance-status-for-librenms' ); ?></dt><dd><?php echo esc_html( $impact ); ?></dd>
					<?php endif; ?>
					<dt><?php esc_html_e( 'Starts', 'maintenance-status-for-librenms' ); ?></dt><dd><?php echo wp_kses( timestamp( $notice['starts_at'], $zone ), array( 'time' => array( 'datetime' => true ) ) ); ?></dd>
					<?php if ( 'completed' === $group ) : ?>
						<dt><?php esc_html_e( 'Completed', 'maintenance-status-for-librenms' ); ?></dt><dd><?php echo wp_kses( timestamp( $notice['completed_at'], $zone ), array( 'time' => array( 'datetime' => true ) ) ); ?></dd>
					<?php else : ?>
						<dt><?php esc_html_e( 'Expected finish', 'maintenance-status-for-librenms' ); ?></dt><dd><?php echo wp_kses( timestamp( $notice['ends_at'], $zone ), array( 'time' => array( 'datetime' => true ) ) ); ?></dd>
					<?php endif; ?>
				</dl>
				<div class="dm-progress" data-state="<?php echo esc_attr( $latest['status'] ); ?>">
					<small><?php esc_html_e( 'Latest update', 'maintenance-status-for-librenms' ); ?> · <?php echo esc_html( states()[ $latest['status'] ] ); ?> · <?php echo wp_kses( timestamp( $latest['created_at'], $zone ), array( 'time' => array( 'datetime' => true ) ) ); ?></small>
					<p><?php echo esc_html( $latest['message'] ); ?></p>
				</div>
				<?php if ( $previous ) : ?>
					<details data-notice="<?php echo (int) $notice['id']; ?>">
						<summary><?php esc_html_e( 'Earlier updates', 'maintenance-status-for-librenms' ); ?> (<?php echo (int) count( $previous ); ?>)</summary>
						<?php foreach ( $previous as $update ) : ?>
							<div class="dm-progress" data-state="<?php echo esc_attr( $update['status'] ); ?>">
								<small><?php echo esc_html( implode( ' · ', array_filter( array( states()[ $update['status'] ], impact_label( $update['impact'] ?? null ) ) ) ) ); ?> · <?php echo wp_kses( timestamp( $update['created_at'], $zone ), array( 'time' => array( 'datetime' => true ) ) ); ?></small>
								<p><?php echo esc_html( $update['message'] ); ?></p>
							</div>
						<?php endforeach; ?>
					</details>
				<?php endif; ?>
			</article>
		<?php endforeach; ?>
	</section>
	<?php endforeach; ?>
<p class="dm-meta"><?php esc_html_e( 'All times in', 'maintenance-status-for-librenms' ); ?> <?php echo esc_html( $feed['timezone'] ); ?>
	<?php
	if ( interval() ) :
		?>
	<span hidden> ·
		<?php
		/* translators: %d is the refresh interval in seconds. */
		echo esc_html( sprintf( __( 'Refreshes every %d seconds', 'maintenance-status-for-librenms' ), interval() ) );
		?>
	</span><?php endif; ?></p>
</div>

	<?php
}
