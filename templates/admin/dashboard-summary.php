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

$d = isset($dashboard_summary) && is_array($dashboard_summary) ? $dashboard_summary : array();

$fm_value = static function ($key, $default = '') use ($d) {
    return isset($d[$key]) ? $d[$key] : $default;
};

$fm_ago = static function ($timestamp) {
    $timestamp = (int) $timestamp;
    if ($timestamp <= 0) {
        return '';
    }

    return sprintf('vor %s', human_time_diff($timestamp, time()));
};

$active_count   = (int) $fm_value('active_count', 0);
$archived_count = (int) $fm_value('archived_count', 0);
$draft_count    = (int) $fm_value('draft_count', 0);
$total_count    = (int) $fm_value('total_count', 0);
$can_manage     = ! empty($d['can_manage']);
$can_settings   = ! empty($d['can_settings']);
$audit          = isset($d['audit']) && is_array($d['audit']) ? $d['audit'] : array();
$has_audit      = isset($audit['score']);
$score          = $has_audit ? max(0, min(100, (int) $audit['score'])) : 0;
$issue_counts   = isset($d['issue_counts']) && is_array($d['issue_counts']) ? $d['issue_counts'] : array();
$attention      = isset($d['attention']) && is_array($d['attention']) ? $d['attention'] : array();
$departments    = isset($d['departments']) && is_array($d['departments']) ? $d['departments'] : array();
$recent         = isset($d['recent']) && is_array($d['recent']) ? $d['recent'] : array();
$activity       = isset($d['activity']) && is_array($d['activity']) ? $d['activity'] : array();
$last_archive   = isset($d['last_archive']) && is_array($d['last_archive']) ? $d['last_archive'] : array();
$has_archive    = ! empty($last_archive['name']);
$archive_age    = $has_archive && ! empty($last_archive['modified']) ? time() - (int) $last_archive['modified'] : 0;
$archive_stale  = ! $has_archive || $archive_age > 14 * DAY_IN_SECONDS;
$has_update     = ! empty($d['has_update']);
$auto_updates   = ! empty($d['automatic_updates']);
?>
<h1 class="wp-heading-inline">Mannschaft</h1>
<a class="page-title-action" href="<?php echo esc_url($fm_value('add_new_url', '#')); ?>">Neues Profil</a>
<a class="page-title-action" href="<?php echo esc_url($fm_value('list_url', '#')); ?>">Alle Profile</a>
<?php if ($can_manage) : ?>
    <a class="page-title-action" href="<?php echo esc_url($fm_value('import_url', '#')); ?>">Import / Export</a>
<?php endif; ?>
<hr class="wp-header-end">
<h2 class="screen-reader-text">Übersicht</h2>

<div class="metabox-holder fm-dash">
    <div class="fm-dash-col">
        <div class="postbox">
            <div class="postbox-header"><h2>Auf einen Blick</h2></div>
            <div class="inside">
                <ul class="fm-glance">
                    <li><a href="<?php echo esc_url($fm_value('list_url', '#')); ?>"><strong><?php echo esc_html(number_format_i18n($active_count)); ?></strong> aktive Profile</a></li>
                    <li><a href="<?php echo esc_url($fm_value('drafts_url', '#')); ?>"><strong><?php echo esc_html(number_format_i18n($draft_count)); ?></strong> Entwürfe / in Prüfung</a></li>
                    <li><a href="<?php echo esc_url($fm_value('archived_url', '#')); ?>"><strong><?php echo esc_html(number_format_i18n($archived_count)); ?></strong> archiviert</a></li>
                    <?php if ($can_manage) : ?>
                        <li><a href="<?php echo esc_url($fm_value('quality_url', '#')); ?>">Datenqualität: <strong><?php echo $has_audit ? esc_html($score . '/100') : '–'; ?></strong></a></li>
                    <?php endif; ?>
                </ul>
                <p class="description"><?php echo esc_html(sprintf('%1$d Profile insgesamt · Stand %2$s', $total_count, wp_date(get_option('date_format') . ', ' . get_option('time_format')))); ?></p>
            </div>
        </div>

        <?php if ($can_manage) : ?>
            <div class="postbox">
                <div class="postbox-header">
                    <h2>Handlungsbedarf</h2>
                    <div class="fm-postbox-actions">
                        <?php if ($has_audit && ! empty($audit['time'])) : ?>
                            <span class="description"><?php echo esc_html('Geprüft ' . $fm_ago($audit['time'])); ?></span>
                        <?php endif; ?>
                        <a class="button button-small" href="<?php echo esc_url($fm_value('run_audit_url', '#')); ?>">Jetzt prüfen</a>
                    </div>
                </div>
                <div class="inside">
                    <?php if ($issue_counts) : ?>
                        <p>
                            <?php
                            $issue_parts = array();
                            foreach (array_slice($issue_counts, 0, 5, true) as $issue => $count) {
                                $issue_parts[] = esc_html($issue) . ': <strong>' . esc_html(number_format_i18n($count)) . '</strong>';
                            }
                            echo implode(' &nbsp;·&nbsp; ', $issue_parts); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                            ?>
                        </p>
                    <?php endif; ?>

                    <?php if ($attention) : ?>
                        <table class="widefat striped fm-table">
                            <thead><tr><th>Profil</th><th>Hinweise</th><th class="num">Wert</th></tr></thead>
                            <tbody>
                                <?php foreach ($attention as $item) : ?>
                                    <tr>
                                        <td><a href="<?php echo esc_url($item['edit_url']); ?>"><strong><?php echo esc_html($item['name']); ?></strong></a></td>
                                        <td><?php echo esc_html(implode(', ', array_map('strval', (array) $item['issues']))); ?></td>
                                        <td class="num"><?php echo esc_html((int) $item['score']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <p><a href="<?php echo esc_url($fm_value('quality_url', '#')); ?>">Alle Hinweise in der Datenqualität ansehen</a></p>
                    <?php elseif ($has_audit) : ?>
                        <p>Alles gepflegt. Kein Profil braucht gerade Aufmerksamkeit.</p>
                    <?php else : ?>
                        <p>Noch keine Prüfung vorhanden. Die Prüfung findet fehlende Fotos, Dienstgrade und Abteilungen.</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="postbox">
            <div class="postbox-header"><h2>Zuletzt bearbeitet</h2></div>
            <div class="inside">
                <?php if ($recent) : ?>
                    <table class="widefat striped fm-table">
                        <tbody>
                            <?php foreach ($recent as $item) : ?>
                                <tr>
                                    <td><a href="<?php echo esc_url($item['edit_url']); ?>"><strong><?php echo esc_html($item['name']); ?></strong></a></td>
                                    <td><?php echo esc_html($item['status_label']); ?></td>
                                    <td class="num"><?php echo esc_html($fm_ago($item['modified'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else : ?>
                    <p>Noch keine Profile angelegt. <a href="<?php echo esc_url($fm_value('add_new_url', '#')); ?>">Erstes Profil erstellen</a></p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="fm-dash-col">
        <?php if ($can_settings) : ?>
            <div class="postbox">
                <div class="postbox-header"><h2>Systemstatus</h2></div>
                <div class="inside">
                    <table class="widefat striped fm-table">
                        <tbody>
                            <tr>
                                <td><a href="<?php echo esc_url($fm_value('archives_url', '#')); ?>">Backup</a></td>
                                <td class="<?php echo $archive_stale ? 'fm-warn' : ''; ?>"><?php echo $has_archive ? esc_html(sprintf('Letztes Archiv %s · %d gesamt', $fm_ago($last_archive['modified'] ?? 0), (int) $fm_value('archive_count', 0))) : 'Noch kein Archiv erstellt'; ?></td>
                            </tr>
                            <tr>
                                <td><a href="<?php echo esc_url($fm_value('updates_url', '#')); ?>">Version <?php echo esc_html($fm_value('installed_version', '')); ?></a></td>
                                <td class="<?php echo $has_update ? 'fm-warn' : ''; ?>"><?php echo $has_update ? esc_html(sprintf('Update auf %s verfügbar', $fm_value('remote_version', ''))) : 'Aktuell'; ?></td>
                            </tr>
                            <tr>
                                <td><a href="<?php echo esc_url($fm_value('updates_url', '#')); ?>">Automatische Updates</a></td>
                                <td><?php echo $auto_updates ? 'Aktiv' : 'Manuell'; ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <div class="postbox">
            <div class="postbox-header"><h2>Abteilungen</h2></div>
            <div class="inside">
                <?php if ($departments) : ?>
                    <table class="widefat striped fm-table">
                        <tbody>
                            <?php foreach ($departments as $department) : ?>
                                <tr>
                                    <td><a href="<?php echo esc_url($department['url']); ?>"><?php echo esc_html($department['name']); ?></a></td>
                                    <td class="num"><?php echo esc_html(number_format_i18n((int) $department['count'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else : ?>
                    <p>Noch keine Abteilungen zugeordnet.</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($can_settings) : ?>
            <div class="postbox">
                <div class="postbox-header">
                    <h2>Letzte Aktivitäten</h2>
                    <div class="fm-postbox-actions"><a href="<?php echo esc_url($fm_value('logs_url', '#')); ?>">Protokoll</a></div>
                </div>
                <div class="inside">
                    <?php if ($activity) : ?>
                        <ul class="fm-activity">
                            <?php foreach ($activity as $entry) : ?>
                                <li>
                                    <strong><?php echo esc_html($entry['label']); ?></strong><?php echo '' !== $entry['entity'] ? ' – ' . esc_html($entry['entity']) : ''; ?>
                                    <br><span class="description"><?php echo esc_html(trim($entry['user'] . ' · ' . $fm_ago($entry['time']), ' ·')); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else : ?>
                        <p>Noch keine Einträge im Protokoll.</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<p class="description fm-credit">
    <?php echo wp_kses_post(sprintf('Feuer-Mannschaft %1$s · entwickelt von <a href="%2$s" target="_blank" rel="noopener noreferrer">%3$s</a> · <a href="%2$s" target="_blank" rel="noopener noreferrer">wdmin.com</a>', esc_html(FEUER_MANNSCHAFT_VERSION), esc_url(Feuer_Mannschaft_Plugin::AUTHOR_URI), esc_html(Feuer_Mannschaft_Plugin::AUTHOR_NAME))); ?>
</p>
