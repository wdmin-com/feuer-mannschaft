<?php
/**
 * Feuer-Mannschaft · Entwickelt von Walter Färber · https://wdmin.com
 *
 * @package Feuer_Mannschaft
 * @author  Walter Färber <https://wdmin.com>
 */

if (! defined('ABSPATH')) {
    exit;
}

$d            = isset($dashboard_summary) && is_array($dashboard_summary) ? $dashboard_summary : array();
$audit        = isset($d['audit']) && is_array($d['audit']) ? $d['audit'] : array();
$last_archive = isset($d['last_archive']) && is_array($d['last_archive']) ? $d['last_archive'] : array();
$backup_age   = ! empty($last_archive['modified']) ? time() - (int) $last_archive['modified'] : null;
$items        = array(
    array('Aktiv', (int) ($d['active_count'] ?? 0), $d['list_url'] ?? ''),
    array('Entwürfe', (int) ($d['draft_count'] ?? 0), $d['drafts_url'] ?? ''),
    array('Archiviert', (int) ($d['archived_count'] ?? 0), $d['archived_url'] ?? ''),
);
?>
<style>
    .fm-widget-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:0 0 12px}
    .fm-widget-stats a{display:grid;gap:2px;padding:10px;border:1px solid #dcdcde;border-radius:6px;color:#1d2327;text-decoration:none}
    .fm-widget-stats a:hover,.fm-widget-stats a:focus{border-color:#2271b1}
    .fm-widget-stats strong{font-size:22px;line-height:1.2;font-variant-numeric:tabular-nums}
    .fm-widget-stats span{color:#646970;font-size:12px}
    .fm-widget-list{margin:0 0 12px}
    .fm-widget-list li{display:flex;justify-content:space-between;gap:12px;margin:0;padding:6px 0;border-top:1px solid #f0f0f1}
    .fm-widget-list li:first-child{border-top:0}
    .fm-widget-warn{color:#996800;font-weight:600}
    #feuer_mannschaft_dashboard_widget .fm-widget-credit { margin: 12px -12px -12px; padding: 8px 12px; border-top: 1px solid #f0f0f1; color: #646970; font-size: 12px; }
</style>
<div class="fm-widget-stats">
    <?php foreach ($items as $item) : ?>
        <a href="<?php echo esc_url($item[2]); ?>"><strong><?php echo esc_html(number_format_i18n($item[1])); ?></strong><span><?php echo esc_html($item[0]); ?></span></a>
    <?php endforeach; ?>
</div>
<ul class="fm-widget-list">
    <?php if (! empty($d['can_manage'])) : ?>
        <li>
            <a href="<?php echo esc_url($d['quality_url'] ?? ''); ?>">Datenqualität</a>
            <span class="<?php echo isset($audit['score']) && (int) $audit['score'] < 60 ? 'fm-widget-warn' : ''; ?>"><?php echo isset($audit['score']) ? esc_html(sprintf('%d/100 · %d Hinweise', (int) $audit['score'], (int) $audit['issues'])) : 'noch nicht geprüft'; ?></span>
        </li>
    <?php endif; ?>
    <?php if (! empty($d['can_settings'])) : ?>
        <li>
            <a href="<?php echo esc_url($d['archives_url'] ?? ''); ?>">Backup</a>
            <span class="<?php echo null === $backup_age || $backup_age > 14 * DAY_IN_SECONDS ? 'fm-widget-warn' : ''; ?>"><?php echo null === $backup_age ? 'noch keins' : esc_html('vor ' . human_time_diff((int) $last_archive['modified'], time())); ?></span>
        </li>
        <?php if (! empty($d['has_update'])) : ?>
            <li>
                <a href="<?php echo esc_url($d['updates_url'] ?? ''); ?>">Update</a>
                <span class="fm-widget-warn"><?php echo esc_html(sprintf('Version %s verfügbar', $d['remote_version'] ?? '')); ?></span>
            </li>
        <?php endif; ?>
    <?php endif; ?>
</ul>
<p>
    <a class="button button-primary" href="<?php echo esc_url(admin_url('admin.php?page=feuer-mannschaft')); ?>">Zur Übersicht</a>
    <a class="button" href="<?php echo esc_url($d['add_new_url'] ?? ''); ?>">Neues Profil</a>
</p>
<p class="fm-widget-credit"><?php echo wp_kses_post(sprintf('Feuer-Mannschaft %1$s · entwickelt von <a href="%2$s" target="_blank" rel="noopener noreferrer">%3$s</a> · <a href="%2$s" target="_blank" rel="noopener noreferrer">wdmin.com</a>', esc_html(FEUER_MANNSCHAFT_VERSION), esc_url(Feuer_Mannschaft_Plugin::AUTHOR_URI), esc_html(Feuer_Mannschaft_Plugin::AUTHOR_NAME))); ?></p>
