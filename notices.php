<?php
namespace DRP\WPMaint;

defined('ABSPATH') || exit;

if ($feed === false) {
    echo '<p class="dm-error" role="status">Maintenance status is temporarily unavailable. Please check back shortly.</p>';
    return;
}
$zone = new \DateTimeZone($feed['timezone']);
$groups = ['active' => [], 'scheduled' => [], 'completed' => []];
foreach ($feed['notices'] as $notice) {
    $group = in_array($notice['status'], ['scheduled', 'completed'], true) ? $notice['status'] : 'active';
    $groups[$group][] = $notice;
}
?>
<?php if (!$groups['active'] && !$groups['scheduled']): ?>
    <div class="dm-empty">
        <svg width="34" height="34" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="4" y="6" width="24" height="22" rx="4"/><path d="M10 3v6m12-6v6M4 13h24M11 20l3 3 7-7"/>
        </svg>
        <div><strong>No maintenance scheduled</strong><p>There are no active or upcoming maintenance notices.</p></div>
    </div>
<?php endif; ?>
<?php foreach (['active' => 'In progress', 'scheduled' => 'Upcoming maintenance', 'completed' => 'Recently completed'] as $group => $title): ?>
    <?php if (!$groups[$group]) { continue; } ?>
    <section class="dm-group">
        <h2><?php echo esc_html($title); ?></h2>
        <?php foreach ($groups[$group] as $notice):
            $latest = $notice['updates'][0];
            $previous = array_slice($notice['updates'], 1);
            ?>
            <article class="dm-card">
                <div class="dm-head">
                    <h3><?php echo esc_html($notice['title']); ?></h3>
                    <span class="dm-badge dm-<?php echo esc_attr($notice['status']); ?>"><?php echo esc_html(STATES[$notice['status']]); ?></span>
                </div>
                <dl>
                    <dt>Starts</dt><dd><?php echo timestamp($notice['starts_at'], $zone); ?></dd>
                    <?php if ($group === 'completed'): ?>
                        <dt>Completed</dt><dd><?php echo timestamp($notice['completed_at'], $zone); ?></dd>
                    <?php else: ?>
                        <dt>Expected finish</dt><dd><?php echo timestamp($notice['ends_at'], $zone); ?></dd>
                    <?php endif; ?>
                </dl>
                <div class="dm-progress">
                    <small>Latest update · <?php echo timestamp($latest['created_at'], $zone); ?></small>
                    <p><?php echo esc_html($latest['message']); ?></p>
                </div>
                <?php if ($previous): ?>
                    <details data-notice="<?php echo (int) $notice['id']; ?>">
                        <summary>Earlier updates (<?php echo count($previous); ?>)</summary>
                        <?php foreach ($previous as $update): ?>
                            <div class="dm-progress">
                                <small><?php echo esc_html(STATES[$update['status']]); ?> · <?php echo timestamp($update['created_at'], $zone); ?></small>
                                <p><?php echo esc_html($update['message']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </details>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>
<?php endforeach; ?>
<p class="dm-meta">All times in <?php echo esc_html($feed['timezone']); ?><span hidden> · Refreshes every minute</span></p>
