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
