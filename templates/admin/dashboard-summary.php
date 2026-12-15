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
$score_state    = $score >= 85 ? 'is-good' : ($score >= 60 ? 'is-fair' : 'is-poor');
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
$max_issue      = $issue_counts ? max($issue_counts) : 0;
$max_department = 0;
foreach ($departments as $department) {
    $max_department = max($max_department, (int) $department['count']);
}
$active_share = $total_count > 0 ? (int) round($active_count / $total_count * 100) : 0;
?>
<div class="fm-dash">
    <header class="fm-dash-head">
        <div class="fm-dash-head-copy">
            <p class="fm-dash-eyebrow"><span class="dashicons dashicons-groups" aria-hidden="true"></span>Mannschaft</p>
            <h1>Übersicht</h1>
            <p class="fm-dash-lede"><?php echo esc_html(sprintf('%1$d Profile insgesamt · Stand %2$s', $total_count, wp_date(get_option('date_format') . ', ' . get_option('time_format')))); ?></p>
        </div>
        <div class="fm-dash-head-actions">
            <?php if ($can_manage) : ?>
                <a class="button" href="<?php echo esc_url($fm_value('import_url', '#')); ?>"><span class="dashicons dashicons-database-import" aria-hidden="true"></span>Import / Export</a>
            <?php endif; ?>
            <a class="button" href="<?php echo esc_url($fm_value('list_url', '#')); ?>"><span class="dashicons dashicons-list-view" aria-hidden="true"></span>Alle Profile</a>
            <a class="button button-primary" href="<?php echo esc_url($fm_value('add_new_url', '#')); ?>"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>Neues Profil</a>
        </div>
    </header>

    <section class="fm-dash-kpis" aria-label="Kennzahlen">
        <a class="fm-kpi is-blue" href="<?php echo esc_url($fm_value('list_url', '#')); ?>">
            <span class="fm-kpi-icon dashicons dashicons-id-alt" aria-hidden="true"></span>
            <span class="fm-kpi-label">Aktive Profile</span>
            <strong class="fm-kpi-value"><?php echo esc_html(number_format_i18n($active_count)); ?></strong>
            <span class="fm-kpi-meter" aria-hidden="true"><span style="width: <?php echo esc_attr($active_share); ?>%"></span></span>
            <span class="fm-kpi-note"><?php echo esc_html(sprintf('%d %% aller Profile öffentlich', $active_share)); ?></span>
        </a>

        <a class="fm-kpi <?php echo $draft_count ? 'is-amber' : 'is-neutral'; ?>" href="<?php echo esc_url($fm_value('drafts_url', '#')); ?>">
            <span class="fm-kpi-icon dashicons dashicons-edit-page" aria-hidden="true"></span>
            <span class="fm-kpi-label">Entwürfe &amp; Prüfung</span>
            <strong class="fm-kpi-value"><?php echo esc_html(number_format_i18n($draft_count)); ?></strong>
            <span class="fm-kpi-note"><?php echo $draft_count ? 'warten auf Freigabe' : 'nichts offen'; ?></span>
        </a>

        <a class="fm-kpi is-neutral" href="<?php echo esc_url($fm_value('archived_url', '#')); ?>">
            <span class="fm-kpi-icon dashicons dashicons-archive" aria-hidden="true"></span>
            <span class="fm-kpi-label">Archiviert</span>
            <strong class="fm-kpi-value"><?php echo esc_html(number_format_i18n($archived_count)); ?></strong>
            <span class="fm-kpi-note">ehemalige Mitglieder</span>
        </a>

        <?php if ($can_manage) : ?>
            <a class="fm-kpi fm-kpi-score <?php echo esc_attr($score_state); ?>" href="<?php echo esc_url($fm_value('quality_url', '#')); ?>">
                <span class="fm-ring" style="--fm-score: <?php echo esc_attr($score); ?>" aria-hidden="true"><span><?php echo esc_html($has_audit ? $score : '–'); ?></span></span>
                <span class="fm-kpi-label">Datenqualität</span>
                <strong class="fm-kpi-value"><?php echo $has_audit ? esc_html($score) . '<small>/100</small>' : '–'; ?></strong>
                <span class="fm-kpi-note"><?php echo esc_html($has_audit ? sprintf('%d Hinweise', (int) $audit['issues']) : 'noch nicht geprüft'); ?></span>
            </a>
        <?php endif; ?>
    </section>

    <div class="fm-dash-grid">
        <div class="fm-dash-main">
            <?php if ($can_manage) : ?>
                <section class="fm-panel" aria-labelledby="fm-panel-attention">
                    <header class="fm-panel-head">
                        <h2 id="fm-panel-attention">Handlungsbedarf</h2>
                        <div class="fm-panel-tools">
                            <?php if ($has_audit && ! empty($audit['time'])) : ?>
                                <span class="fm-muted"><?php echo esc_html('Geprüft ' . $fm_ago($audit['time'])); ?></span>
                            <?php endif; ?>
                            <a class="button button-small" href="<?php echo esc_url($fm_value('run_audit_url', '#')); ?>">Jetzt prüfen</a>
                        </div>
                    </header>

                    <?php if ($issue_counts) : ?>
                        <ul class="fm-bars" aria-label="Hinweise nach Art">
                            <?php foreach (array_slice($issue_counts, 0, 5, true) as $issue => $count) : ?>
                                <li>
                                    <span class="fm-bar-label"><?php echo esc_html($issue); ?></span>
                                    <span class="fm-bar-track" aria-hidden="true"><span class="fm-bar-fill is-amber" style="width: <?php echo esc_attr($max_issue ? max(4, (int) round($count / $max_issue * 100)) : 0); ?>%"></span></span>
                                    <span class="fm-bar-value"><?php echo esc_html(number_format_i18n($count)); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if ($attention) : ?>
                        <ul class="fm-list">
                            <?php foreach ($attention as $item) : ?>
                                <li class="fm-list-row">
                                    <span class="fm-score-dot <?php echo esc_attr($item['score'] >= 85 ? 'is-good' : ($item['score'] >= 60 ? 'is-fair' : 'is-poor')); ?>"><?php echo esc_html((int) $item['score']); ?></span>
                                    <span class="fm-list-main">
                                        <a class="fm-list-title" href="<?php echo esc_url($item['edit_url']); ?>"><?php echo esc_html($item['name']); ?></a>
                                        <span class="fm-chips">
                                            <?php foreach ($item['issues'] as $issue) : ?>
                                                <span class="fm-chip"><?php echo esc_html($issue); ?></span>
                                            <?php endforeach; ?>
                                        </span>
                                    </span>
                                    <a class="fm-list-action" href="<?php echo esc_url($item['edit_url']); ?>">Bearbeiten<span class="screen-reader-text"> <?php echo esc_html($item['name']); ?></span></a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <p class="fm-panel-foot"><a href="<?php echo esc_url($fm_value('quality_url', '#')); ?>">Alle Hinweise in der Datenqualität ansehen <span aria-hidden="true">&rarr;</span></a></p>
                    <?php elseif ($has_audit) : ?>
                        <div class="fm-empty is-good">
                            <span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
                            <p><strong>Alles gepflegt.</strong> Kein Profil braucht gerade Aufmerksamkeit.</p>
                        </div>
                    <?php else : ?>
                        <div class="fm-empty">
                            <span class="dashicons dashicons-search" aria-hidden="true"></span>
                            <p>Noch keine Prüfung vorhanden. Starten Sie die Prüfung, um fehlende Fotos, Dienstgrade und Abteilungen zu finden.</p>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <section class="fm-panel" aria-labelledby="fm-panel-recent">
                <header class="fm-panel-head">
                    <h2 id="fm-panel-recent">Zuletzt bearbeitet</h2>
                    <a class="fm-panel-link" href="<?php echo esc_url($fm_value('list_url', '#')); ?>">Alle Profile <span aria-hidden="true">&rarr;</span></a>
                </header>

                <?php if ($recent) : ?>
                    <ul class="fm-list">
                        <?php foreach ($recent as $item) : ?>
                            <li class="fm-list-row">
                                <?php if (! empty($item['thumb'])) : ?>
                                    <img class="fm-avatar" src="<?php echo esc_url($item['thumb']); ?>" alt="" loading="lazy" width="36" height="36">
                                <?php else : ?>
                                    <span class="fm-avatar is-initials" aria-hidden="true"><?php echo esc_html(function_exists('mb_substr') ? mb_strtoupper(mb_substr((string) $item['name'], 0, 1)) : strtoupper(substr((string) $item['name'], 0, 1))); ?></span>
                                <?php endif; ?>
                                <span class="fm-list-main">
                                    <a class="fm-list-title" href="<?php echo esc_url($item['edit_url']); ?>"><?php echo esc_html($item['name']); ?></a>
                                    <span class="fm-muted"><?php echo esc_html($fm_ago($item['modified'])); ?></span>
                                </span>
                                <span class="fm-badge is-<?php echo esc_attr(sanitize_html_class($item['status'])); ?>"><?php echo esc_html($item['status_label']); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else : ?>
                    <div class="fm-empty">
                        <span class="dashicons dashicons-groups" aria-hidden="true"></span>
                        <p>Noch keine Profile angelegt. <a href="<?php echo esc_url($fm_value('add_new_url', '#')); ?>">Erstes Profil erstellen</a></p>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <aside class="fm-dash-side">
            <?php if ($can_settings) : ?>
                <section class="fm-panel" aria-labelledby="fm-panel-system">
                    <header class="fm-panel-head">
                        <h2 id="fm-panel-system">Systemstatus</h2>
                    </header>
                    <ul class="fm-status">
                        <li>
                            <span class="fm-status-dot <?php echo $archive_stale ? 'is-warning' : 'is-ok'; ?>" aria-hidden="true"></span>
                            <span class="fm-status-main">
                                <a href="<?php echo esc_url($fm_value('archives_url', '#')); ?>">Backup</a>
                                <span class="fm-muted"><?php echo $has_archive ? esc_html(sprintf('Letztes Archiv %s · %d gesamt', $fm_ago($last_archive['modified'] ?? 0), (int) $fm_value('archive_count', 0))) : 'Noch kein Archiv erstellt'; ?></span>
                            </span>
                        </li>
                        <li>
                            <span class="fm-status-dot <?php echo $has_update ? 'is-warning' : 'is-ok'; ?>" aria-hidden="true"></span>
                            <span class="fm-status-main">
                                <a href="<?php echo esc_url($fm_value('updates_url', '#')); ?>">Plugin-Version <?php echo esc_html($fm_value('installed_version', '')); ?></a>
                                <span class="fm-muted"><?php echo $has_update ? esc_html(sprintf('Update auf %s verfügbar', $fm_value('remote_version', ''))) : 'Aktuell'; ?></span>
                            </span>
                        </li>
                        <li>
                            <span class="fm-status-dot <?php echo $auto_updates ? 'is-ok' : 'is-muted'; ?>" aria-hidden="true"></span>
                            <span class="fm-status-main">
                                <a href="<?php echo esc_url($fm_value('updates_url', '#')); ?>">Automatische Updates</a>
                                <span class="fm-muted"><?php echo $auto_updates ? 'Aktiv' : 'Manuell'; ?></span>
                            </span>
                        </li>
                    </ul>
                </section>
            <?php endif; ?>

            <section class="fm-panel" aria-labelledby="fm-panel-departments">
                <header class="fm-panel-head">
                    <h2 id="fm-panel-departments">Abteilungen</h2>
                </header>
                <?php if ($departments) : ?>
                    <ul class="fm-bars">
                        <?php foreach ($departments as $department) : ?>
                            <li>
                                <a class="fm-bar-label" href="<?php echo esc_url($department['url']); ?>"><?php echo esc_html($department['name']); ?></a>
                                <span class="fm-bar-track" aria-hidden="true"><span class="fm-bar-fill" style="width: <?php echo esc_attr($max_department ? max(4, (int) round($department['count'] / $max_department * 100)) : 0); ?>%"></span></span>
                                <span class="fm-bar-value"><?php echo esc_html(number_format_i18n((int) $department['count'])); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else : ?>
                    <p class="fm-muted">Noch keine Abteilungen zugeordnet.</p>
                <?php endif; ?>
            </section>

            <?php if ($can_settings) : ?>
                <section class="fm-panel" aria-labelledby="fm-panel-activity">
                    <header class="fm-panel-head">
                        <h2 id="fm-panel-activity">Letzte Aktivitäten</h2>
                        <a class="fm-panel-link" href="<?php echo esc_url($fm_value('logs_url', '#')); ?>">Protokoll <span aria-hidden="true">&rarr;</span></a>
                    </header>
                    <?php if ($activity) : ?>
                        <ol class="fm-timeline">
                            <?php foreach ($activity as $entry) : ?>
                                <li>
                                    <strong><?php echo esc_html($entry['label']); ?></strong>
                                    <?php if ('' !== $entry['entity']) : ?>
                                        <span><?php echo esc_html($entry['entity']); ?></span>
                                    <?php endif; ?>
                                    <span class="fm-muted"><?php echo esc_html(trim($entry['user'] . ' · ' . $fm_ago($entry['time']), ' ·')); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php else : ?>
                        <p class="fm-muted">Noch keine Einträge im Protokoll.</p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </aside>
    </div>
    <footer class="fm-dash-credit">
        <span class="dashicons dashicons-admin-users" aria-hidden="true"></span>
        <?php echo wp_kses_post(sprintf('Feuer-Mannschaft %1$s · entwickelt von <a href="%2$s" target="_blank" rel="noopener noreferrer">%3$s</a> · <a href="%2$s" target="_blank" rel="noopener noreferrer">wdmin.com</a>', esc_html(FEUER_MANNSCHAFT_VERSION), esc_url(Feuer_Mannschaft_Plugin::AUTHOR_URI), esc_html(Feuer_Mannschaft_Plugin::AUTHOR_NAME))); ?>
    </footer>
</div>
