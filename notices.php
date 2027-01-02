<?php
namespace MaintenanceStatusForLibreNMS;

defined( 'ABSPATH' ) || exit;

function impact_label( mixed $impact ): string {
	return match ( $impact ) {
		'none'         => __( 'No impact', 'dpeterson-maintenance-status-for-librenms' ),
		'degraded'     => __( 'Degraded service', 'dpeterson-maintenance-status-for-librenms' ),
		'intermittent' => __( 'Intermittent connectivity', 'dpeterson-maintenance-status-for-librenms' ),
		'outage'       => __( 'Outage', 'dpeterson-maintenance-status-for-librenms' ),
		default        => '',
	};
}

function print_notices( array|false $feed, string $view ): void {
	if ( false === $feed ) {
		echo '<p class="dm-error" role="status">' . esc_html__( 'Maintenance status is temporarily unavailable. Please check back shortly.', 'dpeterson-maintenance-status-for-librenms' ) . '</p>';
		return;
	}
	[$company, $logo, $style] = display_brand( $feed );
	$permalink                = get_permalink();
	$permalink                = $permalink ?: '?';
	$zone                     = new \DateTimeZone( $feed['timezone'] );
	$calendar                 = calendar_view( $feed['notices'], $view, $zone );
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
			<img src="<?php echo esc_attr( $logo ); ?>" alt="<?php echo '' === $company ? esc_attr__( 'Company logo', 'dpeterson-maintenance-status-for-librenms' ) : ''; ?>">
		<?php endif; ?>
		<?php if ( '' !== $company ) : ?>
			<strong><?php echo esc_html( $company ); ?></strong>
		<?php endif; ?>
	</div>
<?php endif; ?>
	<?php if ( $calendar ) : ?>
		<?php print_calendar( $calendar, $permalink ); ?>
		<?php if ( ! $calendar['monthly'] && ! $feed['notices'] ) : ?>
			<p class="dm-empty"><?php esc_html_e( 'No events scheduled.', 'dpeterson-maintenance-status-for-librenms' ); ?></p>
		<?php endif; ?>
	<?php else : ?>
		<div class="dm-views">
			<?php
			if ( ! empty( $feed['single'] ) ) {
				calendar_link( $permalink, 'list', __( 'All maintenance', 'dpeterson-maintenance-status-for-librenms' ) );
			}
			calendar_link( $permalink, 'month', __( 'Maintenance calendar', 'dpeterson-maintenance-status-for-librenms' ) );
			?>
		</div>
	<?php endif; ?>
	<?php if ( ! empty( $feed['single'] ) ) : ?>
		<?php if ( ! $feed['notices'] ) : ?>
			<p><?php esc_html_e( 'This maintenance notice is no longer available.', 'dpeterson-maintenance-status-for-librenms' ); ?></p>
		<?php endif; ?>
	<?php elseif ( ! $calendar && ! $groups['active'] && ! $groups['scheduled'] ) : ?>
	<div class="dm-empty">
		<svg width="34" height="34" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
			<rect x="4" y="6" width="24" height="22" rx="4"/><path d="M10 3v6m12-6v6M4 13h24M11 20l3 3 7-7"/>
		</svg>
		<div><strong><?php esc_html_e( 'No maintenance scheduled', 'dpeterson-maintenance-status-for-librenms' ); ?></strong><p><?php esc_html_e( 'There are no active or upcoming maintenance notices.', 'dpeterson-maintenance-status-for-librenms' ); ?></p></div>
	</div>
<?php endif; ?>
	<?php
	foreach ( array(
		'active'    => __( 'In progress', 'dpeterson-maintenance-status-for-librenms' ),
		'scheduled' => __( 'Upcoming maintenance', 'dpeterson-maintenance-status-for-librenms' ),
		'completed' => __( 'Recently completed', 'dpeterson-maintenance-status-for-librenms' ),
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
					<p class="dm-overdue"><?php esc_html_e( 'Overdue · The planned finish has passed. Completion has not been confirmed.', 'dpeterson-maintenance-status-for-librenms' ); ?></p>
				<?php endif; ?>
				<dl>
					<?php if ( is_string( $notice['service'] ?? null ) && '' !== $notice['service'] ) : ?>
						<dt><?php esc_html_e( 'Affected service', 'dpeterson-maintenance-status-for-librenms' ); ?></dt><dd><?php echo esc_html( $notice['service'] ); ?></dd>
					<?php endif; ?>
					<?php if ( is_string( $notice['area'] ?? null ) && '' !== $notice['area'] ) : ?>
						<dt><?php esc_html_e( 'Affected area', 'dpeterson-maintenance-status-for-librenms' ); ?></dt><dd><?php echo esc_html( $notice['area'] ); ?></dd>
					<?php endif; ?>
					<?php if ( 'completed' !== $group && valid_date( $notice['restoration_at'] ?? null ) ) : ?>
						<dt><?php esc_html_e( 'Estimated restoration', 'dpeterson-maintenance-status-for-librenms' ); ?></dt><dd><?php echo wp_kses( timestamp( $notice['restoration_at'], $zone ), array( 'time' => array( 'datetime' => true ) ) ); ?></dd>
					<?php endif; ?>
					<?php if ( $impact ) : ?>
						<dt><?php esc_html_e( 'Service impact', 'dpeterson-maintenance-status-for-librenms' ); ?></dt><dd><?php echo esc_html( $impact ); ?></dd>
					<?php endif; ?>
					<dt><?php esc_html_e( 'Starts', 'dpeterson-maintenance-status-for-librenms' ); ?></dt><dd><?php echo wp_kses( timestamp( $notice['starts_at'], $zone ), array( 'time' => array( 'datetime' => true ) ) ); ?></dd>
					<?php if ( 'completed' === $group ) : ?>
						<dt><?php esc_html_e( 'Completed', 'dpeterson-maintenance-status-for-librenms' ); ?></dt><dd><?php echo wp_kses( timestamp( $notice['completed_at'], $zone ), array( 'time' => array( 'datetime' => true ) ) ); ?></dd>
					<?php else : ?>
						<dt><?php esc_html_e( 'Expected finish', 'dpeterson-maintenance-status-for-librenms' ); ?></dt><dd><?php echo wp_kses( timestamp( $notice['ends_at'], $zone ), array( 'time' => array( 'datetime' => true ) ) ); ?></dd>
					<?php endif; ?>
				</dl>
				<div class="dm-progress" data-state="<?php echo esc_attr( $latest['status'] ); ?>">
					<small><?php esc_html_e( 'Latest update', 'dpeterson-maintenance-status-for-librenms' ); ?> · <?php echo esc_html( states()[ $latest['status'] ] ); ?> · <?php echo wp_kses( timestamp( $latest['created_at'], $zone ), array( 'time' => array( 'datetime' => true ) ) ); ?></small>
					<p><?php echo esc_html( $latest['message'] ); ?></p>
				</div>
				<?php if ( $previous ) : ?>
					<details data-notice="<?php echo (int) $notice['id']; ?>">
						<summary><?php esc_html_e( 'Earlier updates', 'dpeterson-maintenance-status-for-librenms' ); ?> (<?php echo (int) count( $previous ); ?>)</summary>
						<?php foreach ( $previous as $update ) : ?>
							<div class="dm-progress" data-state="<?php echo esc_attr( $update['status'] ); ?>">
								<small><?php echo esc_html( implode( ' · ', array_filter( array( states()[ $update['status'] ], impact_label( $update['impact'] ?? null ) ) ) ) ); ?> · <?php echo wp_kses( timestamp( $update['created_at'], $zone ), array( 'time' => array( 'datetime' => true ) ) ); ?></small>
								<p><?php echo esc_html( $update['message'] ); ?></p>
							</div>
						<?php endforeach; ?>
					</details>
				<?php endif; ?>
				<div class="dm-tools" data-start="<?php echo esc_attr( $notice['starts_at'] ); ?>" data-stop="<?php echo esc_attr( $notice['ends_at'] ); ?>">
					<?php if ( 'completed' !== $group ) : ?>
						<strong data-dm-start="<?php esc_attr_e( 'Starts in', 'dpeterson-maintenance-status-for-librenms' ); ?>" data-dm-end="<?php esc_attr_e( 'Planned finish in', 'dpeterson-maintenance-status-for-librenms' ); ?>"></strong>
					<?php endif; ?>
					<a data-dm-event="<?php echo (int) $notice['id']; ?>" href="<?php echo esc_url( add_query_arg( 'maintenance_event', (int) $notice['id'], $permalink ) ); ?>"><?php esc_html_e( 'View event', 'dpeterson-maintenance-status-for-librenms' ); ?></a>
					<button type="button" hidden data-dm-ics><?php esc_html_e( 'Add to calendar', 'dpeterson-maintenance-status-for-librenms' ); ?></button>
					<button type="button" hidden data-dm-copy="<?php esc_attr_e( 'Copied', 'dpeterson-maintenance-status-for-librenms' ); ?>"><?php esc_html_e( 'Copy link', 'dpeterson-maintenance-status-for-librenms' ); ?></button>
				</div>
			</article>
		<?php endforeach; ?>
	</section>
	<?php endforeach; ?>
<p class="dm-meta"><?php esc_html_e( 'All times in', 'dpeterson-maintenance-status-for-librenms' ); ?> <?php echo esc_html( $feed['timezone'] ); ?>
	<?php
	if ( interval() ) :
		?>
	<span hidden> ·
		<?php
		/* translators: %d is the refresh interval in seconds. */
		echo esc_html( sprintf( __( 'Refreshes every %d seconds', 'dpeterson-maintenance-status-for-librenms' ), interval() ) );
		?>
	</span><?php endif; ?></p>
</div>

	<?php
}
