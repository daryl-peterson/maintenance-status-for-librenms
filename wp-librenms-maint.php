<?php
/**
 * Plugin Name: LibreNMS Maintenance
 * Description: Display public LibreNMS maintenance windows and progress updates with [librenms_maintenance].
 * Version: 0.0.1
 * Author: Daryl Peterson
 * Author URI: https://github.com/daryl-peterson
 * Requires PHP: 8.1
 * Requires at least: 6.3
 * License: GPL-2.0-or-later
 * Text Domain: wp-librenms-maint
 */

namespace DRP\WPMaint;

defined('ABSPATH') || exit;

require_once __DIR__ . '/branding.php';

const VERSION = '0.0.1';
const OPTION = 'drp_maint_feed';
const LOCAL_FEED = 'http://local-libre.org/maintenance-status/json';
const STATES = [
    'working' => 'In progress', 'delayed' => 'Delayed', 'checking' => 'Verifying service',
    'scheduled' => 'Scheduled', 'completed' => 'Completed',
];

function local_feed(string $url): bool
{
    return $url === LOCAL_FEED && wp_parse_url(home_url(), PHP_URL_HOST) === 'local-wp.org';
}

function allowed(string $url): bool
{
    return local_feed($url) || (str_starts_with($url, 'https://') && wp_http_validate_url($url));
}

function cache_key(string $url): string
{
    return 'drp_maint_v2_' . md5($url);
}

add_action('admin_init', function () {
    register_setting('drp_maint', DISPLAY, [
        'type' => 'array',
        'sanitize_callback' => __NAMESPACE__ . '\display_options',
    ]);
    register_setting('drp_maint', OPTION, [
        'type' => 'string',
        'sanitize_callback' => function ($value) {
            $url = is_string($value) ? trim($value) : '';
            if ($url !== '' && !allowed($url)) {
                add_settings_error(OPTION, 'url', 'Enter a public HTTPS feed URL or the supported local development URL.');
                return get_option(OPTION, '');
            }
            delete_transient(cache_key($url));
            return $url;
        },
    ]);
});

add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
    array_unshift($links, '<a href="' . esc_url(admin_url('options-general.php?page=wp-librenms-maint')) . '">Settings</a>');
    return $links;
});

add_action('admin_menu', function () {
    $screen = add_options_page('LibreNMS Maintenance', 'LibreNMS Maintenance', 'manage_options', 'wp-librenms-maint', __NAMESPACE__ . '\settings_page');
    add_action('admin_print_styles-' . $screen, __NAMESPACE__ . '\enqueue_styles');
});

function settings_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    $url = get_option(OPTION, '');
    $feed = load_feed();
    $display = display_options(get_option(DISPLAY, FEATURES));
    ?>
    <div class="wrap">
        <h1>LibreNMS Maintenance</h1>
        <aside class="card" aria-label="Plugin author and support" style="display:flex;align-items:flex-start;flex-wrap:wrap;gap:16px">
            <img src="https://github.com/daryl-peterson.png?size=150" alt="" width="75" height="75"
                 style="border-radius:50%" referrerpolicy="no-referrer">
            <div>
                <strong>Author</strong> · <a href="https://github.com/daryl-peterson" target="_blank" rel="noopener noreferrer">Daryl Peterson</a><br>
                <strong>Version</strong> · v<?php echo esc_html(VERSION); ?>
                <div style="margin:8px 0">
                    <a href="https://buymeacoffee.com/daryl.peterson" target="_blank" rel="noopener noreferrer">
                        <img src="https://cdn.buymeacoffee.com/buttons/default-orange.png" width="174" height="41"
                             alt="Buy Me a Coffee" referrerpolicy="no-referrer" style="display:block">
                    </a>
                </div>
                <a href="https://github.com/daryl-peterson/wp-librenms-maint" target="_blank" rel="noopener noreferrer">Source on GitHub</a>
                · <a href="https://github.com/sponsors/daryl-peterson" target="_blank" rel="noopener noreferrer">GitHub Sponsors</a>
            </div>
        </aside>
        <p>Copy the JSON feed URL from <strong>Maintenance → Branding</strong> in LibreNMS. Only published updates are shown.</p>
        <form method="post" action="options.php">
            <?php settings_fields('drp_maint'); ?>
            <label for="drp-maint-url"><strong>Public JSON feed URL</strong></label><br>
            <input type="url" id="drp-maint-url" name="<?php echo esc_attr(OPTION); ?>" class="large-text code"
                placeholder="https://status.example.org/maintenance-status/json" value="<?php echo esc_attr($url); ?>">
            <p class="description">Use a public HTTPS endpoint without passwords or API tokens. Leave blank to disconnect.</p>
            <h2>Branding from LibreNMS</h2>
            <fieldset>
                <legend class="screen-reader-text">Show these elements in the maintenance shortcode</legend>
                <?php foreach (FEATURES as $key => $label): ?>
                    <p><label>
                        <input type="checkbox" name="<?php echo esc_attr(DISPLAY . '[' . $key . ']'); ?>" value="1" <?php checked($display[$key]); ?>>
                        <?php echo esc_html($label); ?>
                    </label></p>
                <?php endforeach; ?>
            </fieldset>
            <p class="description">Colors apply only to the maintenance block. Set the company name, logo and palette in LibreNMS under Maintenance → Branding.</p>
            <?php submit_button('Save and check feed'); ?>
        </form>
        <h2>Connection</h2>
        <p><?php echo esc_html($url === '' ? 'Not configured.' : ($feed === false ? 'Unable to load the version 1 feed. Check the URL and server access.' :
            sprintf('Connected · %d public notices · %s', count($feed['notices']), $feed['timezone']))); ?></p>
        <?php if ($feed !== false): ?>
            <?php if (($display['name'] && $feed['branding']['name'] === '') || ($display['logo'] && !$feed['branding']['logo'])): ?>
                <p class="description">The feed is missing a selected company name or logo. Missing elements are hidden.</p>
            <?php endif; ?>
            <h2>Saved appearance</h2>
            <div class="drp-maint" style="max-width:760px"><?php echo render($feed); ?></div>
        <?php endif; ?>
        <h2>Display on your site</h2>
        <p>Insert a Shortcode block containing <code>[librenms_maintenance]</code>. The list refreshes every minute.</p>
    </div>
    <?php
}

function valid_date(mixed $date): bool
{
    $parsed = is_string($date) && !str_contains($date, "\0") ? \DateTimeImmutable::createFromFormat(DATE_ATOM, $date) : false;
    return $parsed && $parsed->format(DATE_ATOM) === $date;
}

function parse_feed(string $json): array|false
{
    $data = json_decode($json, true, 16);
    if (($data['version'] ?? null) !== 1 || !is_string($data['timezone'] ?? null)
        || !in_array($data['timezone'], timezone_identifiers_list(\DateTimeZone::ALL_WITH_BC), true)
        || !is_array($data['notices'] ?? null) || !array_is_list($data['notices'])) {
        return false;
    }
    foreach ($data['notices'] as $notice) {
        if (!is_int($notice['id'] ?? null) || !is_string($notice['title'] ?? null)
            || !is_string($notice['status'] ?? null) || !isset(STATES[$notice['status']])
            || !valid_date($notice['starts_at'] ?? null) || !valid_date($notice['ends_at'] ?? null)
            || ($notice['status'] === 'completed' && !valid_date($notice['completed_at'] ?? null))
            || empty($notice['updates']) || !is_array($notice['updates']) || !array_is_list($notice['updates'])) {
            return false;
        }
        foreach ($notice['updates'] as $update) {
            if (!is_string($update['message'] ?? null) || !valid_date($update['created_at'] ?? null)
                || !is_string($update['status'] ?? null) || !isset(STATES[$update['status']])) {
                return false;
            }
        }
    }
    return [
        'timezone' => $data['timezone'],
        'notices' => $data['notices'],
        'branding' => branding($data['branding'] ?? []),
    ];
}

function load_feed(): array|false
{
    $url = get_option(OPTION, '');
    if (!$url) {
        return false;
    }
    $key = cache_key($url);
    $cached = get_transient($key);
    if (is_array($cached)) {
        return $cached['feed'];
    }
    if (!allowed($url)) {
        return false;
    }
    $args = [
        'timeout' => 5, 'redirection' => 0, 'limit_response_size' => 2097152,
        'headers' => ['Accept' => 'application/json'],
    ];
    $response = local_feed($url) ? wp_remote_get($url, $args) : wp_safe_remote_get($url, $args);
    $feed = !is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200
        ? parse_feed(wp_remote_retrieve_body($response)) : false;
    set_transient($key, ['feed' => $feed], $feed === false ? 15 : 55);
    return $feed;
}

function timestamp(string $iso, \DateTimeZone $zone): string
{
    return sprintf('<time datetime="%s">%s</time>', esc_attr($iso), esc_html(wp_date(
        get_option('date_format') . ' · ' . get_option('time_format'), strtotime($iso), $zone
    )));
}

function render(array|false $feed): string
{
    ob_start();
    require __DIR__ . '/notices.php';
    return ob_get_clean();
}

add_action('rest_api_init', function () {
    register_rest_route('wp-librenms-maint/v1', '/notices', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => function () {
            $feed = load_feed();
            return new \WP_REST_Response(['html' => render($feed)], $feed === false ? 503 : 200,
                ['Cache-Control' => 'no-store']);
        },
    ]);
});

function enqueue_styles(): void
{
    wp_enqueue_style('wp-librenms-maint', plugins_url('maintenance.css', __FILE__), [], (string) filemtime(__DIR__ . '/maintenance.css'));
}

add_action('wp_enqueue_scripts', function () {
    if (is_singular() && has_shortcode((string) get_post_field('post_content', get_queried_object_id()), 'librenms_maintenance')) {
        enqueue_styles();
    }
});

add_shortcode('librenms_maintenance', function () {
    enqueue_styles();
    wp_enqueue_script('wp-librenms-maint', plugins_url('maintenance.js', __FILE__), [], VERSION, true);
    return '<div class="drp-maint" data-feed="' . esc_url(rest_url('wp-librenms-maint/v1/notices')) . '">'
        . render(load_feed()) . '</div>';
});
