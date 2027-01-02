<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
$dpeterson_maintenance_status_for_librenms_cleanup = static function () {
	$url = get_option( 'drp_maint_feed', '' );
	delete_transient( 'drp_maint_v2_' . md5( $url ) );
	delete_transient( 'drp_maint_public_v1' );
	delete_option( 'drp_maint_feed' );
	delete_option( 'drp_maint_display' );
	delete_option( 'drp_maint_interval' );
};
if ( is_multisite() ) {
	$dpeterson_maintenance_status_for_librenms_offset = 0;
	do {
		$dpeterson_maintenance_status_for_librenms_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 100,
				'offset' => $dpeterson_maintenance_status_for_librenms_offset,
			)
		);
		foreach ( $dpeterson_maintenance_status_for_librenms_ids as $dpeterson_maintenance_status_for_librenms_site_id ) {
			switch_to_blog( $dpeterson_maintenance_status_for_librenms_site_id );
			$dpeterson_maintenance_status_for_librenms_cleanup();
			restore_current_blog();
		}
		$dpeterson_maintenance_status_for_librenms_offset += 100;
	} while ( count( $dpeterson_maintenance_status_for_librenms_ids ) === 100 );
} else {
	$dpeterson_maintenance_status_for_librenms_cleanup();
}
