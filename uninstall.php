<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
$maintenance_status_for_librenms_cleanup = static function () {
	$url = get_option( 'drp_maint_feed', '' );
	delete_transient( 'drp_maint_v2_' . md5( $url ) );
	delete_transient( 'drp_maint_public_v1' );
	delete_option( 'drp_maint_feed' );
	delete_option( 'drp_maint_display' );
	delete_option( 'drp_maint_interval' );
};
if ( is_multisite() ) {
	$maintenance_status_for_librenms_offset = 0;
	do {
		$maintenance_status_for_librenms_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 100,
				'offset' => $maintenance_status_for_librenms_offset,
			)
		);
		foreach ( $maintenance_status_for_librenms_ids as $maintenance_status_for_librenms_site_id ) {
			switch_to_blog( $maintenance_status_for_librenms_site_id );
			$maintenance_status_for_librenms_cleanup();
			restore_current_blog();
		}
		$maintenance_status_for_librenms_offset += 100;
	} while ( count( $maintenance_status_for_librenms_ids ) === 100 );
} else {
	$maintenance_status_for_librenms_cleanup();
}
