<?php
// Run against a WordPress installation with the plugin active. No fixtures are saved.
namespace MaintenanceStatusForLibreNMS;

if (PHP_SAPI !== 'cli') {
    exit;
}
require (getenv('WP_ROOT') ?: '/opt/wordpress') . '/wp-load.php';

function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new \RuntimeException($message);
    }
    echo "PASS $message\n";
}

check(shortcode_exists('librenms_maintenance'), 'Shortcode registered');
$sample = ['version' => 1, 'timezone' => 'America/Chicago', 'notices' => []];
$encode = static fn ($data) => json_encode($data, JSON_THROW_ON_ERROR);
check(str_contains(render(parse_feed($encode($sample))), 'No maintenance scheduled'), 'Empty feed');
check(str_contains(render(parse_feed('invalid')), 'temporarily unavailable'), 'Invalid feed');
check(!allowed('http://127.0.0.1/status'), 'Untrusted local destination rejected');
$at = '2026-12-28T10:00:00-06:00';
foreach (['scheduled', 'working', 'checking', 'delayed', 'completed'] as $index => $status) {
    $sample['notices'][] = [
        'id' => $index + 1, 'status' => $status, 'title' => 'Test <service>',
        'starts_at' => $at, 'ends_at' => '2026-12-28T11:00:00-06:00',
        'completed_at' => 'completed' === $status ? $at : null,
        'updates' => [
            ['status' => 'working', 'message' => 'Latest <script>alert(1)</script>', 'created_at' => $at],
            ['status' => 'scheduled', 'message' => 'First note', 'created_at' => '2026-12-28T09:00:00-06:00'],
        ],
    ];
}
$html = render(parse_feed($encode($sample)));
check(substr_count($html, '<article') === 5, 'All statuses displayed');
check(str_contains($html, 'Recently completed') && str_contains($html, 'Upcoming maintenance'), 'Section grouping');
check(str_contains($html, 'Earlier updates (1)') && str_contains($html, 'First note'), 'Progress history');
check(str_contains($html, '&lt;service&gt;') && !str_contains($html, '<script>'), 'Untrusted HTML escaped');
check(str_contains($html, 'America/Chicago') && str_contains($html, $at), 'Feed time zone and timestamps');
$sample['notices'][0]['starts_at'] = 'bad date';
check(parse_feed($encode($sample)) === false, 'Malformed timestamp rejected');

$logo = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
$branded = [
    'version' => 1, 'timezone' => 'UTC', 'notices' => [],
    'branding' => ['company_name' => 'Example & <Co>', 'logo' => $logo, 'colors' => array_fill_keys(COLORS, '#123456')],
];
$features = FEATURES;
$filter = static function () use (&$features) { return $features; };
add_filter('pre_option_' . DISPLAY, $filter);
$feed = parse_feed($encode($branded));
$html = render($feed);
check(str_contains($html, 'Example &amp; &lt;Co&gt;'), 'Company name escaped');
check(str_contains($html, $logo), 'Embedded PNG displayed');
check(substr_count($html, '#123456') === 9, 'All nine color settings imported');
$features = ['name' => '1'];
$html = render($feed);
check(str_contains($html, 'Example') && !str_contains($html, $logo) && !str_contains($html, '#123456'), 'Individual branding switches');
$features = [];
check(!str_contains(render($feed), 'dm-brand'), 'All branding disabled');
$features = FEATURES;
$branded['branding']['logo'] = 'data:image/svg+xml;base64,PHN2Zy8+';
$branded['branding']['colors'] = ['text' => 'red;display:none', 'unknown' => '#abcdef'];
$html = render(parse_feed($encode($branded)));
check(!str_contains($html, 'data:image') && !str_contains($html, 'dm-themed'), 'Invalid logo and palette ignored');
remove_filter('pre_option_' . DISPLAY, $filter);

check(!str_contains($html, 'buymeacoffee.com') && !str_contains($html, 'github.com/sponsors/') && !str_contains($html, 'github.com/daryl-peterson'), 'Support links excluded from public notices');

foreach ([0, 30, 60, 120, 300, 600, 900, 17] as $seconds) {
    $override = static fn () => (string) $seconds;
    add_filter('pre_option_' . INTERVAL, $override);
    $expected = 17 === $seconds ? 60 : $seconds;
    check(interval() === $expected && str_contains(render($feed), 'Refreshes every') === ($expected > 0), "Refresh setting $seconds");
    remove_filter('pre_option_' . INTERVAL, $override);
}
check(!allowed('https://admin:password@example.org/feed'), 'Reject credentials');
check(!allowed('https://example.org/feed?key=123'), 'Reject URL tokens');
check(false === parse_feed('{"version":2,"timezone":"UTC","notices":[]}'), 'Reject unsupported feed versions');

$sample['notices'] = [$sample['notices'][1]];
$notice = &$sample['notices'][0];
$notice['starts_at'] = '2020-01-01T10:00:00+00:00';
$notice['ends_at'] = '2020-01-01T11:00:00+00:00';
$notice['impact'] = 'intermittent';
$notice['updates'][1]['impact'] = 'outage';
$html = render(parse_feed($encode($sample)));
check(str_contains($html, 'Overdue') && str_contains($html, 'Intermittent connectivity'), 'Late work and current impact');
check(str_contains($html, 'Outage') && str_contains($html, 'data-state="scheduled"'), 'Historical impact and status marker');
$notice['status'] = 'completed';
$notice['completed_at'] = $at;
$notice['updates'][0]['status'] = 'completed';
$notice['updates'][0]['message'] = 'All services restored';
$notice['impact'] = 'none';
$html = render(parse_feed($encode($sample)));
check(!str_contains($html, 'Overdue') && str_contains($html, 'No impact') && str_contains($html, 'All services restored'), 'Final message clears overdue warning');
$notice['impact'] = '<script>bad</script>';
check(!str_contains(render(parse_feed($encode($sample))), '<script>'), 'Unknown impact ignored');

$notice['status'] = 'working';
$notice['completed_at'] = null;
check(!str_contains(render(parse_feed($encode($sample))), 'Affected service'), 'Legacy feed omits the optional service line');
$notice['service'] = 'FTP <transfer>';
$notice['area'] = 'West <district>';
$notice['restoration_at'] = '2020-01-01T11:30:00+00:00';
$sample['notices'][] = ['id' => 72, 'title' => 'Unrelated'] + $notice;
$detail = render(parse_feed($encode($sample)), $notice['id']);
foreach ([render(parse_feed($encode($sample))), $detail] as $view) {
    check(str_contains($view, 'Test &lt;service&gt;') && str_contains($view, 'FTP &lt;transfer&gt;')
        && !str_contains($view, 'FTP <transfer>'), 'Separate escaped maintenance title and service');
}
check(str_contains($detail, 'West &lt;district&gt;') && !str_contains($detail, 'Unrelated'), 'Single public event and escaped area');
check(str_contains($detail, 'Estimated restoration') && str_contains($detail, 'data-dm-start'), 'Restoration estimate and countdown');
check(str_contains($detail, 'data-dm-ics') && str_contains($detail, 'Copy link'), 'Calendar and copy controls');
check(str_contains(render(parse_feed($encode($sample)), 88), 'no longer available'), 'Missing or withdrawn event');

// The calendar uses only the public feed and its time zone, never the server's default zone.
$calendar = ['version' => 1, 'timezone' => 'America/Chicago', 'notices' => []];
$calendar['notices'][] = [
    'id' => 101, 'title' => 'Overnight fiber', 'starts_at' => '2027-02-01T04:00:00+00:00',
    'ends_at' => '2027-02-02T06:00:00+00:00', 'private_note' => 'INTERNAL',
] + $notice;
$calendar['notices'][] = [
    'id' => 102, 'title' => 'January only', 'starts_at' => '2027-01-31T18:00:00-06:00',
    'ends_at' => '2027-02-01T00:00:00-06:00',
] + $notice;
$calendar['notices'][] = [
    'id' => 103, 'title' => 'Spring change', 'starts_at' => '2027-03-14T01:30:00-06:00',
    'ends_at' => '2027-03-15T00:15:00-05:00',
] + $notice;
$parsed = parse_feed($encode($calendar));
$month = render($parsed, 0, '2027-01');
check(str_contains($month, 'January 31, 2027 · 2 events') && substr_count($month, 'aria-label="Sunday,') === 5, 'Calendar counts notices once and uses the feed time zone');
check(!str_contains($month, 'Overnight fiber') && !str_contains($month, '<article') && !str_contains($month, 'First note'), 'Month shows counts without details');
check(str_contains($month, 'maintenance_calendar=2027-01-31') && str_contains($month, 'maintenance_calendar=2026-12'), 'Day and previous year links');
$feb = render($parsed, 0, '2027-02');
check(str_contains($feb, 'February 1, 2027 · 1 event') && str_contains($feb, 'February 2, 2027 · 0 events'), 'Exclusive midnight boundary across months');
check(str_contains(render($parsed, 0, '2027-03'), 'March 15, 2027 · 1 event'), 'Daylight saving change uses local days');
$day = render($parsed, 0, '2027-02-01');
check(str_contains($day, 'Overnight fiber') && str_contains($day, 'First note') && !str_contains($day, 'January only') && !str_contains($day, 'INTERNAL'), 'Day shows only matching public details and progress');
check(str_contains(render($parsed, 0, '2027-02-02'), 'No events scheduled.'), 'Empty calendar day');
check(!valid_calendar_view('2027-02-29') && valid_calendar_view('2028-02-29') && !valid_calendar_view(['bad']), 'Validate calendar queries');
check(str_contains(render(false, 0, 'month'), 'temporarily unavailable'), 'Unavailable calendar is not an empty schedule');

$fixture = static fn () => ['url' => 'https://example.org/maintenance-status/json', 'feed' => $parsed];
$source = static fn () => 'https://example.org/maintenance-status/json';
add_filter('pre_option_' . OPTION, $source);
add_filter('pre_transient_' . CACHE, $fixture);
$block = do_shortcode('[librenms_maintenance view="calendar"]');
check(str_contains($block, 'dm-month') && str_contains($block, 'maintenance_calendar=month'), 'Calendar-first shortcode and refresh URL');
$refresh = new \WP_REST_Request('GET', '/dpeterson-maintenance-status-for-librenms/v1/notices');
$refresh->set_param('maintenance_calendar', '2027-02-01');
$response = rest_do_request($refresh);
check($response->get_status() === 200 && str_contains($response->get_data()['html'], 'Overnight fiber') && !str_contains($response->get_data()['html'], 'January only'), 'REST refresh preserves the selected day');
$refresh->set_param('maintenance_calendar', '2027-02-30');
check(rest_do_request($refresh)->get_status() === 400, 'REST rejects invalid day');
remove_filter('pre_transient_' . CACHE, $fixture);
remove_filter('pre_option_' . OPTION, $source);

require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once dirname((new \ReflectionFunction(__NAMESPACE__ . '\\render'))->getFileName()) . '/admin.php';
wp_set_current_user(get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID'])[0]);
add_filter('pre_option_' . OPTION, $source);
foreach (['Overnight fiber' => $parsed, 'temporarily unavailable' => false] as $expected => $data) {
    $preview = static fn () => ['url' => $source(), 'feed' => $data];
    add_filter('pre_transient_' . CACHE, $preview);
    ob_start();
    settings_page();
    $page = ob_get_clean();
    remove_filter('pre_transient_' . CACHE, $preview);
    check(str_contains($page, $expected) && str_contains($page, '[librenms_maintenance]'), "Saved preview: $expected");
}
remove_filter('pre_option_' . OPTION, $source);
