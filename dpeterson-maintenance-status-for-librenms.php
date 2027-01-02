<?php
/**
 * Plugin Name: Dpeterson Maintenance Status for LibreNMS
 * Description: Display public LibreNMS maintenance windows and progress updates with [librenms_maintenance].
 * Version: 1.4.2
 * Author: Daryl Peterson
 * Author URI: https://github.com/daryl-peterson
 * Requires PHP: 8.1
 * Requires at least: 6.3
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: dpeterson-maintenance-status-for-librenms
 * Domain Path: /languages
 */

namespace MaintenanceStatusForLibreNMS;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/branding.php';
require_once __DIR__ . '/calendar.php';
require_once __DIR__ . '/notices.php';

const VERSION   = '1.4.2';
const OPTION    = 'drp_maint_feed';
const INTERVAL  = 'drp_maint_interval';
const CACHE     = 'drp_maint_public_v1';
const INTERVALS = array( 0, 30, 60, 120, 300, 600, 900 );

function interval(): int {
	$seconds = (int) get_option( INTERVAL, 60 );
	return in_array( $seconds, INTERVALS, true ) ? $seconds : 60;
}

function states(): array {
	return array(
		'working'   => __( 'In progress', 'dpeterson-maintenance-status-for-librenms' ),
		'delayed'   => __( 'Delayed', 'dpeterson-maintenance-status-for-librenms' ),
		'checking'  => __( 'Verifying service', 'dpeterson-maintenance-status-for-librenms' ),
		'scheduled' => __( 'Scheduled', 'dpeterson-maintenance-status-for-librenms' ),
		'completed' => __( 'Completed', 'dpeterson-maintenance-status-for-librenms' ),
	);
}

function allowed( string $url ): bool {
	$scheme = wp_parse_url( $url, PHP_URL_SCHEME );
	return ( 'https' === $scheme || ( 'http' === $scheme && apply_filters( 'dpeterson_maintenance_status_for_librenms_allow_http', false, $url ) ) )
		&& null === wp_parse_url( $url, PHP_URL_USER ) && null === wp_parse_url( $url, PHP_URL_PASS )
		&& null === wp_parse_url( $url, PHP_URL_QUERY ) && null === wp_parse_url( $url, PHP_URL_FRAGMENT )
		&& wp_http_validate_url( $url );
}

if ( is_admin() ) {
	require_once __DIR__ . '/admin.php';
}

function valid_date( mixed $date ): bool {
	$parsed = is_string( $date ) && ! str_contains( $date, "\0" ) ? \DateTimeImmutable::createFromFormat( DATE_ATOM, $date ) : false;
	return $parsed && $parsed->format( DATE_ATOM ) === $date;
}

function parse_feed( string $json ): array|false {
	$data = json_decode( $json, true, 16 );
	if ( ( $data['version'] ?? null ) !== 1 || ! is_string( $data['timezone'] ?? null )
		|| ! in_array( $data['timezone'], timezone_identifiers_list( \DateTimeZone::ALL_WITH_BC ), true )
		|| ! is_array( $data['notices'] ?? null ) || array_values( $data['notices'] ) !== $data['notices'] ) {
		return false;
	}
	foreach ( $data['notices'] as $notice ) {
		if ( ! is_int( $notice['id'] ?? null ) || ! is_string( $notice['title'] ?? null )
			|| ! is_string( $notice['status'] ?? null ) || ! isset( states()[ $notice['status'] ] )
			|| ! valid_date( $notice['starts_at'] ?? null ) || ! valid_date( $notice['ends_at'] ?? null )
			|| ( 'completed' === $notice['status'] && ! valid_date( $notice['completed_at'] ?? null ) )
			|| empty( $notice['updates'] ) || ! is_array( $notice['updates'] ) || array_values( $notice['updates'] ) !== $notice['updates'] ) {
			return false;
		}
		foreach ( $notice['updates'] as $update ) {
			if ( ! is_string( $update['message'] ?? null ) || ! valid_date( $update['created_at'] ?? null )
				|| ! is_string( $update['status'] ?? null ) || ! isset( states()[ $update['status'] ] ) ) {
				return false;
			}
		}
	}
	return array(
		'timezone' => $data['timezone'],
		'notices'  => $data['notices'],
		'branding' => branding( $data['branding'] ?? array() ),
	);
}

function load_feed(): array|false {
	$url = get_option( OPTION, '' );
	if ( ! $url ) {
		return false;
	}
	$cached = get_transient( CACHE );
	if ( is_array( $cached ) && ( $cached['url'] ?? null ) === $url ) {
		return $cached['feed'];
	}
	$feed = request_feed( $url );
	set_transient(
		CACHE,
		array(
			'feed' => $feed,
			'url'  => $url,
		),
		false === $feed ? 15 : ( interval() ? interval() : 60 ) - 5
	);
	return $feed;
}

function request_feed( string $url ): array|false {
	if ( ! allowed( $url ) ) {
		return false;
	}
	$args     = array(
		'timeout'             => 5,
		'redirection'         => 0,
		'limit_response_size' => 2097152,
		'headers'             => array( 'Accept' => 'application/json' ),
	);
	$response = wp_safe_remote_get( $url, $args );
	$feed     = ! is_wp_error( $response ) && wp_remote_retrieve_response_code( $response ) === 200
		? parse_feed( wp_remote_retrieve_body( $response ) ) : false;
	return $feed;
}

function timestamp( string $iso, \DateTimeZone $zone ): string {
	return sprintf(
		'<time datetime="%s">%s</time>',
		esc_attr( $iso ),
		esc_html(
			wp_date(
				get_option( 'date_format' ) . ' · ' . get_option( 'time_format' ),
				strtotime( $iso ),
				$zone
			)
		)
	);
}

function render( array|false $feed, int $event = 0, string $view = '' ): string {
	if ( $event && $feed ) {
		$feed['notices'] = array_filter( $feed['notices'], static fn ( $notice ) => $notice['id'] === $event );
		$feed['single']  = true;
	}
	ob_start();
	print_notices( $feed, $event ? '' : $view );
	return ob_get_clean();
}

add_action(
	'rest_api_init',
	function () {
		$args = array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'args'                => array(
				'maintenance_calendar' => array(
					'type'              => 'string',
					'default'           => '',
					'validate_callback' => __NAMESPACE__ . '\\valid_calendar_view',
				),
				'maintenance_event'    => array(
					'type'    => 'integer',
					'minimum' => 0,
					'default' => 0,
				),
			),
			'callback'            => function ( $request ) {
				$feed = load_feed();
				return new \WP_REST_Response(
					array( 'html' => render( $feed, (int) $request['maintenance_event'], $request['maintenance_calendar'] ) ),
					false === $feed ? 503 : 200,
					array( 'Cache-Control' => 'no-store' )
				);
			},
		);
		register_rest_route( 'dpeterson-maintenance-status-for-librenms/v1', '/notices', $args );
		// Keep refresh working on pages cached before the repository rename.
		register_rest_route( 'wp-librenms-maint/v1', '/notices', $args );
	}
);

function enqueue_styles(): void {
	wp_enqueue_style( 'dpeterson-maintenance-status-for-librenms', plugins_url( 'maintenance.css', __FILE__ ), array(), (string) filemtime( __DIR__ . '/maintenance.css' ) );
}

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( is_singular() && has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'librenms_maintenance' ) ) {
			enqueue_styles();
		}
	}
);

add_filter(
	'query_vars',
	static function ( $vars ) {
		$vars[] = 'maintenance_event';
		$vars[] = 'maintenance_calendar';
		return $vars;
	}
);

add_shortcode(
	'librenms_maintenance',
	function ( $attributes ) {
		enqueue_styles();
		wp_enqueue_script( 'dpeterson-maintenance-status-for-librenms', plugins_url( 'maintenance.js', __FILE__ ), array(), (string) filemtime( __DIR__ . '/maintenance.js' ), true );
		$default = 'calendar' === ( $attributes['view'] ?? '' ) ? 'month' : '';
		$view    = get_query_var( 'maintenance_calendar', $default );
		$view    = valid_calendar_view( $view ) ? $view : $default;
		$event   = absint( get_query_var( 'maintenance_event', 0 ) );
		$url     = rest_url( 'dpeterson-maintenance-status-for-librenms/v1/notices' );
		if ( $event ) {
			$url = add_query_arg( 'maintenance_event', $event, $url );
		} elseif ( $view ) {
			$url = add_query_arg( 'maintenance_calendar', $view, $url );
		}
		return '<div class="drp-maint" data-interval="' . interval() . '" data-error="' . esc_attr__( 'Maintenance status is temporarily unavailable. Please check back shortly.', 'dpeterson-maintenance-status-for-librenms' ) . '" data-feed="' . esc_url( $url ) . '">'
		. render( load_feed(), $event, $view ) . '</div>';
	}
);
