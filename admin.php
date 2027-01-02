<?php
namespace MaintenanceStatusForLibreNMS;

defined( 'ABSPATH' ) || exit;

function sanitize_interval( $input ): int {
	return is_scalar( $input ) && in_array( (string) $input, array_map( 'strval', INTERVALS ), true ) ? (int) $input : 60;
}

function sanitize_feed( $input ): string {
	$url = is_string( $input ) ? trim( $input ) : '';
	if ( '' !== $url && ! allowed( $url ) ) {
		add_settings_error( OPTION, 'url', __( 'Enter a valid public HTTPS URL without credentials or query parameters.', 'dpeterson-maintenance-status-for-librenms' ) );
		return get_option( OPTION, '' );
	}
	delete_transient( CACHE );
	return $url;
}

add_action(
	'admin_init',
	function () {
		register_setting(
			'drp_maint',
			OPTION,
			array(
				'type'              => 'string',
				'sanitize_callback' => __NAMESPACE__ . '\sanitize_feed',
			)
		);
		register_setting(
			'drp_maint',
			DISPLAY,
			array(
				'type'              => 'array',
				'sanitize_callback' => __NAMESPACE__ . '\display_options',
			)
		);
		register_setting(
			'drp_maint',
			INTERVAL,
			array(
				'type'              => 'integer',
				'sanitize_callback' => __NAMESPACE__ . '\sanitize_interval',
			)
		);
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __DIR__ . '/dpeterson-maintenance-status-for-librenms.php' ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=dpeterson-maintenance-status-for-librenms' ) ) . '">' . esc_html__( 'Settings', 'dpeterson-maintenance-status-for-librenms' ) . '</a>' );
		return $links;
	}
);

add_action(
	'admin_menu',
	function () {
		$title  = __( 'Dpeterson Maintenance Status for LibreNMS', 'dpeterson-maintenance-status-for-librenms' );
		$screen = add_options_page( $title, $title, 'manage_options', 'dpeterson-maintenance-status-for-librenms', __NAMESPACE__ . '\settings_page' );
		add_action(
			'admin_print_styles-' . $screen,
			function () {
				enqueue_styles();
				wp_enqueue_style( 'drp-maint-admin', plugins_url( 'admin.css', __FILE__ ), array(), VERSION );
				wp_enqueue_script( 'drp-maint-test', plugins_url( 'admin.js', __FILE__ ), array(), VERSION, true );
			}
		);
	}
);

add_action( 'wp_ajax_drp_maint_check', __NAMESPACE__ . '\test_connection' );

function test_connection(): void {
	check_ajax_referer( 'drp_maint_check' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( null, 403 );
	}
	$url = isset( $_POST['url'] ) && is_string( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';
	if ( ! $url || ! allowed( $url ) ) {
		wp_send_json_error( __( 'Check the URL. Enter a public HTTPS feed without credentials or query parameters.', 'dpeterson-maintenance-status-for-librenms' ) );
	}
	$feed = request_feed( $url );
	if ( false === $feed ) {
		wp_send_json_error( __( 'No valid version 1 feed was returned. Check the URL, certificate and server access.', 'dpeterson-maintenance-status-for-librenms' ) );
	}
	/* translators: 1: number of notices, 2: time zone. */
	wp_send_json_success( sprintf( __( 'Connected · %1$d public notices · %2$s', 'dpeterson-maintenance-status-for-librenms' ), count( $feed['notices'] ), $feed['timezone'] ) );
}

function settings_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$url     = get_option( OPTION, '' );
	$display = display_options( get_option( DISPLAY, FEATURES ) );
	$feed    = load_feed();
	?>
	<div class="wrap drp-maint-settings">
		<h1><?php esc_html_e( 'Dpeterson Maintenance Status for LibreNMS', 'dpeterson-maintenance-status-for-librenms' ); ?></h1>
		<div class="dm-settings-grid">
		<form method="post" action="options.php" class="dm-panel">
			<?php settings_fields( 'drp_maint' ); ?>
			<h2><?php esc_html_e( 'Feed connection', 'dpeterson-maintenance-status-for-librenms' ); ?></h2>
			<label for="drp-maint-url"><strong><?php esc_html_e( 'Public JSON feed URL', 'dpeterson-maintenance-status-for-librenms' ); ?></strong></label>
			<input type="url" id="drp-maint-url" name="<?php echo esc_attr( OPTION ); ?>" class="large-text code" placeholder="https://status.example.org/maintenance-status/json" value="<?php echo esc_attr( $url ); ?>">
			<p class="description"><?php esc_html_e( 'Copy the HTTPS URL from Maintenance → Branding in LibreNMS. Testing contacts that server once. Saving enables periodic requests. Leave blank to disconnect.', 'dpeterson-maintenance-status-for-librenms' ); ?></p>
			<button id="drp-maint-test" type="button" class="button" data-nonce="<?php echo esc_attr( wp_create_nonce( 'drp_maint_check' ) ); ?>" data-busy="<?php esc_attr_e( 'Checking connection…', 'dpeterson-maintenance-status-for-librenms' ); ?>" data-error="<?php esc_attr_e( 'Connection test failed. Reload the page and try again.', 'dpeterson-maintenance-status-for-librenms' ); ?>"><?php esc_html_e( 'Test Connection', 'dpeterson-maintenance-status-for-librenms' ); ?></button>
			<p role="status" id="drp-maint-result"></p>
			<label for="drp-maint-interval"><strong><?php esc_html_e( 'Refresh interval', 'dpeterson-maintenance-status-for-librenms' ); ?></strong></label>
			<select id="drp-maint-interval" name="<?php echo esc_attr( INTERVAL ); ?>">
				<?php foreach ( INTERVALS as $seconds ) : ?>
					<option value="<?php echo (int) $seconds; ?>" <?php selected( interval(), $seconds ); ?>>
					<?php
					if ( ! $seconds ) {
						esc_html_e( 'On page load only', 'dpeterson-maintenance-status-for-librenms' );
					} elseif ( 30 === $seconds ) {
						esc_html_e( '30 seconds', 'dpeterson-maintenance-status-for-librenms' );
					} else {
						/* translators: %d: interval in minutes. */
						echo esc_html( sprintf( _n( '%d minute', '%d minutes', $seconds / 60, 'dpeterson-maintenance-status-for-librenms' ), $seconds / 60 ) );
					}
					?>
					</option>
				<?php endforeach; ?>
			</select>
			<h2><?php esc_html_e( 'Branding from LibreNMS', 'dpeterson-maintenance-status-for-librenms' ); ?></h2>
			<?php
			foreach ( array(
				'name'   => __( 'Company name', 'dpeterson-maintenance-status-for-librenms' ),
				'logo'   => __( 'Company logo', 'dpeterson-maintenance-status-for-librenms' ),
				'colors' => __( 'LibreNMS colors', 'dpeterson-maintenance-status-for-librenms' ),
			) as $key => $label ) :
				?>
				<p><label><input type="checkbox" name="<?php echo esc_attr( DISPLAY . '[' . $key . ']' ); ?>" value="1" <?php checked( $display[ $key ] ); ?>> <?php echo esc_html( $label ); ?></label></p>
			<?php endforeach; ?>
			<?php submit_button(); ?>
		</form>
		<div>
			<section class="dm-panel">
				<h2><?php esc_html_e( 'Saved appearance', 'dpeterson-maintenance-status-for-librenms' ); ?></h2>
				<?php if ( ! $url ) : ?>
					<p><?php esc_html_e( 'Save a feed URL to see the preview.', 'dpeterson-maintenance-status-for-librenms' ); ?></p>
				<?php else : ?>
					<div class="drp-maint"><?php print_notices( $feed, '' ); ?></div>
				<?php endif; ?>
				<p><?php esc_html_e( 'Add this shortcode to a page or post.', 'dpeterson-maintenance-status-for-librenms' ); ?></p>
				<code>[librenms_maintenance]</code>
				<p><?php esc_html_e( 'To open on the public calendar instead, use this shortcode.', 'dpeterson-maintenance-status-for-librenms' ); ?></p>
				<code>[librenms_maintenance view="calendar"]</code>
			</section>
			<aside class="dm-panel dm-support">
				<img src="<?php echo esc_url( plugins_url( 'author.svg', __FILE__ ) ); ?>" width="56" height="56" alt="">
				<div><a href="https://github.com/daryl-peterson">Daryl Peterson</a> · v<?php echo esc_html( VERSION ); ?><br>
				<a href="https://github.com/daryl-peterson/maintenance-status-for-librenms"><?php esc_html_e( 'Source on GitHub', 'dpeterson-maintenance-status-for-librenms' ); ?></a> ·
				<a href="https://github.com/sponsors/daryl-peterson">GitHub Sponsors</a><br>
				<a class="dm-coffee" href="https://buymeacoffee.com/daryl.peterson"><?php esc_html_e( 'Buy Me a Coffee', 'dpeterson-maintenance-status-for-librenms' ); ?></a></div>
			</aside>
		</div>
		</div>
	</div>
	<?php
}
