<?php
namespace MaintenanceStatusForLibreNMS;

defined( 'ABSPATH' ) || exit;

function valid_calendar_view( mixed $value ): bool {
	if ( ! is_string( $value ) ) {
		return false;
	}
	if ( in_array( $value, array( '', 'list', 'month' ), true ) ) {
		return true;
	}
	return preg_match( '/^([1-9]\d{3})-(\d{2})(?:-(\d{2}))?$/D', $value, $parts )
		&& checkdate( (int) $parts[2], (int) ( $parts[3] ?? 1 ), (int) $parts[1] );
}

/** Use local midnight boundaries, including across daylight saving changes. */
function calendar_view( array &$notices, string $view, \DateTimeZone $zone ): array {
	if ( ! valid_calendar_view( $view ) || '' === $view || 'list' === $view ) {
		return array();
	}
	$today   = new \DateTimeImmutable( 'today', $zone );
	$monthly = 10 !== strlen( $view );
	$date    = 'month' === $view ? $today->modify( 'first day of this month' )
		: new \DateTimeImmutable( $monthly ? $view . '-01' : $view, $zone );
	$period  = $monthly ? 'month' : 'day';
	$until   = $date->modify( '+1 ' . $period );
	$counts  = array_fill( 1, (int) $date->format( 't' ), 0 );
	$matches = array();
	foreach ( $notices as $notice ) {
		$start = ( new \DateTimeImmutable( $notice['starts_at'] ) )->setTimezone( $zone );
		$end   = ( new \DateTimeImmutable( $notice['ends_at'] ) )->setTimezone( $zone );
		if ( $start >= $until || $end <= $date || $end <= $start ) {
			continue;
		}
		if ( ! $monthly ) {
			$matches[] = $notice;
			continue;
		}
		// One planned window per notice, regardless of its number of updates.
		$first = max( $date, $start->setTime( 0, 0 ) );
		$stop  = min( $until, $end );
		for ( $day = $first; $day < $stop; $day = $day->modify( '+1 day' ) ) {
			++$counts[ (int) $day->format( 'j' ) ];
		}
	}
	$notices = $matches;
	return compact( 'today', 'date', 'monthly', 'counts', 'period' );
}

function calendar_link( string $permalink, string $view, string $text, string $label = '' ): void {
	?>
	<a data-dm-calendar="<?php echo esc_attr( $view ); ?>" href="<?php echo esc_url( add_query_arg( 'maintenance_calendar', $view, $permalink ) ); ?>"
		<?php if ( $label ) : ?>aria-label="<?php echo esc_attr( $label ); ?>" title="<?php echo esc_attr( $label ); ?>"<?php endif; ?>><?php echo esc_html( $text ); ?></a>
	<?php
}

function print_calendar( array $calendar, string $permalink ): void {
	$date    = $calendar['date'];
	$monthly = $calendar['monthly'];
	$format  = $monthly ? 'Y-m' : 'Y-m-d';
	$period  = $calendar['period'];
	$zone    = $date->getTimezone();
	?>
	<nav class="dm-views" aria-label="<?php esc_attr_e( 'Maintenance views', 'dpeterson-maintenance-status-for-librenms' ); ?>">
		<?php
		calendar_link( $permalink, 'list', __( 'All maintenance', 'dpeterson-maintenance-status-for-librenms' ) );
		if ( ! $monthly ) {
			calendar_link( $permalink, $date->format( 'Y-m' ), __( 'Month view', 'dpeterson-maintenance-status-for-librenms' ) );
		}
		calendar_link( $permalink, $calendar['today']->format( 'Y-m-d' ), __( 'Today', 'dpeterson-maintenance-status-for-librenms' ) );
		?>
	</nav>
	<nav class="dm-period" aria-label="<?php esc_attr_e( 'Calendar navigation', 'dpeterson-maintenance-status-for-librenms' ); ?>">
		<?php calendar_link( $permalink, $date->modify( '-1 ' . $period )->format( $format ), '‹', $monthly ? __( 'Previous month', 'dpeterson-maintenance-status-for-librenms' ) : __( 'Previous day', 'dpeterson-maintenance-status-for-librenms' ) ); ?>
		<h2><?php echo esc_html( wp_date( $monthly ? 'F Y' : 'D, M j, Y', $date->getTimestamp(), $zone ) ); ?></h2>
		<?php calendar_link( $permalink, $date->modify( '+1 ' . $period )->format( $format ), '›', $monthly ? __( 'Next month', 'dpeterson-maintenance-status-for-librenms' ) : __( 'Next day', 'dpeterson-maintenance-status-for-librenms' ) ); ?>
	</nav>
	<?php
	if ( ! $monthly ) {
		return;
	}
	?>
	<div class="dm-month">
		<?php for ( $i = 0; $i < 7; ++$i ) : ?>
			<strong><?php echo esc_html( wp_date( 'D', $date->modify( 'monday this week' )->modify( "+$i days" )->getTimestamp(), $zone ) ); ?></strong>
		<?php endfor; ?>
		<?php
		foreach ( $calendar['counts'] as $number => $count ) :
			$day = $date->setDate( (int) $date->format( 'Y' ), (int) $date->format( 'm' ), $number );
			$key = $day->format( 'Y-m-d' );
			/* translators: %d is the number of public notices scheduled for a day. */
			$events = sprintf( _n( '%d event', '%d events', $count, 'dpeterson-maintenance-status-for-librenms' ), $count );
			?>
			<a data-dm-calendar="<?php echo esc_attr( $key ); ?>" href="<?php echo esc_url( add_query_arg( 'maintenance_calendar', $key, $permalink ) ); ?>"
				aria-label="<?php echo esc_attr( wp_date( 'l, F j, Y', $day->getTimestamp(), $zone ) . ' · ' . $events ); ?>"
				<?php if ( $day == $calendar['today'] ) : ?>aria-current="date"<?php endif; ?>
				<?php if ( 1 === $number ) : ?>style="grid-column:<?php echo (int) $day->format( 'N' ); ?>"<?php endif; ?>>
				<?php echo (int) $number; ?>
				<?php if ( $count ) : ?><b><?php echo (int) $count; ?></b><?php endif; ?>
			</a>
		<?php endforeach; ?>
	</div>
	<p class="dm-calendar-help"><?php esc_html_e( 'Badges count planned events. Select a day for details.', 'dpeterson-maintenance-status-for-librenms' ); ?></p>
	<?php
}
