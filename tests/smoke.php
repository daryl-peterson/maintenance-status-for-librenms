<?php
// Run against a WordPress installation with the plugin active. No fixtures are saved.
namespace DRP\WPMaint;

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
        'completed_at' => $status === 'completed' ? $at : null,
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
