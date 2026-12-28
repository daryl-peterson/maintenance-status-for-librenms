<?php
namespace MaintenanceStatusForLibreNMS;

defined( 'ABSPATH' ) || exit;

const DISPLAY  = 'drp_maint_display';
const FEATURES = array(
	'name'   => true,
	'logo'   => true,
	'colors' => true,
);
const COLORS   = array( 'background', 'card', 'text', 'secondary', 'accent', 'company', 'border', 'link', 'timeline' );

function display_options( mixed $input ): array {
	$result = array();
	foreach ( FEATURES as $key => $label ) {
		$result[ $key ] = is_array( $input ) && ! empty( $input[ $key ] );
	}
	return $result;
}

function branding( mixed $source ): array {
	$name   = $source['company_name'] ?? '';
	$logo   = $source['logo'] ?? '';
	$prefix = 'data:image/png;base64,';
	$image  = '';
	if ( is_string( $logo ) && strlen( $logo ) <= 524288 && str_starts_with( $logo, $prefix ) ) {
		$bytes = base64_decode( substr( $logo, strlen( $prefix ) ), true );
		$size  = $bytes && strlen( $bytes ) >= 33 && str_starts_with( $bytes, "\x89PNG\r\n\x1a\n" ) ? getimagesizefromstring( $bytes ) : false;
		if ( $size && IMAGETYPE_PNG === $size[2] && $size[0] <= 480 && $size[1] <= 160 ) {
			$image = $prefix . base64_encode( $bytes );
		}
	}
	$colors = array();
	foreach ( COLORS as $key ) {
		$value = $source['colors'][ $key ] ?? null;
		if ( is_string( $value ) && preg_match( '/^#[0-9a-f]{6}$/iD', $value ) ) {
			$colors[ $key ] = $value;
		}
	}

	return array(
		'name'   => is_string( $name ) ? trim( $name ) : '',
		'logo'   => $image,
		'colors' => $colors,
	);
}

function display_brand( array $feed ): array {
	$brand   = $feed['branding'] ?? branding( array() );
	$options = display_options( get_option( DISPLAY, FEATURES ) );
	$style   = '';
	if ( $options['colors'] ) {
		foreach ( $brand['colors'] as $key => $color ) {
			$style .= '--dm-' . $key . ':' . $color . ';';
		}
	}

	return array( $options['name'] ? $brand['name'] : '', $options['logo'] ? $brand['logo'] : '', $style );
}
