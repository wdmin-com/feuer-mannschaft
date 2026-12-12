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
?>
<div class="feuer-mannschaft-settings-section">
    <h2 class="feuer-admin-icon-heading"><span class="dashicons dashicons-archive feuer-admin-section-icon" aria-hidden="true"></span>Datenarchiv</h2>
    <p>Hier können Sie pluginbezogene Daten sichern und wiederherstellen. Gesichert werden Einstellungen, Teilnehmer, Galerie-Dateien, Erwähnungs-Verknüpfungen und Protokolle. Wiederherstellen lässt sich das ganze Archiv oder – über „Vorschau / Profile wählen“ – jedes Profil einzeln.</p>

    <?php
    $fm_auto          = isset($auto_backup) && is_array($auto_backup) ? $auto_backup : array();
    $fm_auto_settings = isset($fm_auto['settings']) && is_array($fm_auto['settings']) ? $fm_auto['settings'] : Feuer_Mannschaft_Backup_Manager::normalize_auto_backup_settings(array());
    $fm_date_format   = get_option('date_format') . ' ' . get_option('time_format');
    $fm_intervals     = array(1 => 'Täglich', 7 => 'Wöchentlich', 14 => 'Alle 14 Tage', 30 => 'Monatlich (alle 30 Tage)');
    ?>
    <div class="feuer-mannschaft-auto-backup">
        <h3 class="feuer-admin-icon-heading"><span class="dashicons dashicons-backup feuer-admin-section-icon" aria-hidden="true"></span>Automatische Sicherung</h3>
        <p class="feuer-mannschaft-auto-backup-status">
            <?php if (empty($fm_auto_settings['enabled'])) : ?>
                <span class="feuer-mannschaft-badge is-warning">Ausgeschaltet</span>
                Es werden keine Archive automatisch erstellt.
            <?php else : ?>
                <span class="feuer-mannschaft-badge <?php echo ! empty($fm_auto['overdue']) || ! empty($fm_auto['last_error']) ? 'is-warning' : 'is-ok'; ?>"><?php echo esc_html($fm_intervals[(int) $fm_auto_settings['interval_days']] ?? 'Aktiv'); ?></span>
                <?php if (! empty($fm_auto['last_success'])) : ?>
                    <?php echo esc_html(sprintf('Letzte automatische Sicherung: %1$s (vor %2$s).', wp_date($fm_date_format, (int) $fm_auto['last_success']), human_time_diff((int) $fm_auto['last_success'], time()))); ?>
                    <?php if (! empty($fm_auto['next_due'])) : ?>
                        <?php echo esc_html(sprintf('Nächste fällig ab %s.', wp_date($fm_date_format, (int) $fm_auto['next_due']))); ?>
                    <?php endif; ?>
                <?php else : ?>
                    <?php echo esc_html(! empty($fm_auto['next_check']) ? sprintf('Die erste automatische Sicherung folgt bei der nächsten Prüfung am %s.', wp_date($fm_date_format, (int) $fm_auto['next_check'])) : 'Die erste automatische Sicherung folgt bei der nächsten geplanten Prüfung.'); ?>
                <?php endif; ?>
                <?php echo esc_html(sprintf('Aufbewahrt werden die letzten %d automatischen Archive; manuelle und hochgeladene Archive bleiben immer erhalten.', (int) $fm_auto_settings['keep'])); ?>
            <?php endif; ?>
        </p>
        <?php if (! empty($fm_auto['last_error'])) : ?>
            <div class="notice notice-error inline"><p><?php echo esc_html(sprintf('Letzter Fehler (%1$s): %2$s', wp_date($fm_date_format, (int) $fm_auto['last_error_at']), $fm_auto['last_error'])); ?></p></div>
        <?php endif; ?>
        <?php if (! empty($fm_auto_settings['enabled']) && ! empty($fm_auto['cron_disabled'])) : ?>
            <div class="notice notice-warning inline"><p>WP-Cron ist auf dieser Website deaktiviert (DISABLE_WP_CRON). Die automatische Sicherung läuft nur, wenn ein Server-Cronjob wp-cron.php regelmäßig aufruft.</p></div>
        <?php elseif (! empty($fm_auto['overdue'])) : ?>
            <div class="notice notice-warning inline"><p>Die automatische Sicherung ist überfällig. WP-Cron läuft nur bei Seitenaufrufen – prüfen Sie den Cron der Website oder sichern Sie jetzt manuell.</p></div>
        <?php endif; ?>

        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="feuer-mannschaft-auto-backup-form">
            <input type="hidden" name="action" value="feuer_mannschaft_save_auto_backup">
            <?php wp_nonce_field('feuer_mannschaft_save_auto_backup'); ?>
            <label><input type="checkbox" name="auto_backup_enabled" value="1" <?php checked(! empty($fm_auto_settings['enabled'])); ?>> Automatisch sichern</label>
            <label for="fm-auto-backup-interval">Intervall</label>
            <select id="fm-auto-backup-interval" name="auto_backup_interval">
                <?php foreach ($fm_intervals as $fm_days => $fm_label) : ?>
                    <option value="<?php echo esc_attr($fm_days); ?>" <?php selected((int) $fm_auto_settings['interval_days'], $fm_days); ?>><?php echo esc_html($fm_label); ?></option>
                <?php endforeach; ?>
            </select>
            <label for="fm-auto-backup-keep">Behalten</label>
            <input type="number" id="fm-auto-backup-keep" name="auto_backup_keep" min="<?php echo esc_attr(Feuer_Mannschaft_Backup_Manager::AUTO_KEEP_MIN); ?>" max="<?php echo esc_attr(Feuer_Mannschaft_Backup_Manager::AUTO_KEEP_MAX); ?>" value="<?php echo esc_attr((int) $fm_auto_settings['keep']); ?>" class="small-text">
            <span class="description">Archive</span>
            <?php submit_button('Speichern', 'secondary', 'submit', false); ?>
            <?php submit_button('Speichern und jetzt sichern', 'secondary', 'auto_backup_run_now', false); ?>
        </form>
    </div>

    <div class="feuer-mannschaft-settings-actions">
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="feuer_mannschaft_create_backup">
            <?php wp_nonce_field('feuer_mannschaft_create_backup'); ?>
            <?php submit_button('Archiv erstellen', 'primary', 'submit', false); ?>
        </form>

        <form method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="feuer_mannschaft_upload_backup">
            <?php wp_nonce_field('feuer_mannschaft_upload_backup'); ?>
            <input type="file" name="feuer_mannschaft_backup_upload" accept=".zip" required>
            <?php submit_button('Archiv hochladen', 'secondary', 'submit', false); ?>
        </form>
    </div>

    <?php if (! empty($preview_archive)) : ?>
        <div class="notice <?php echo empty($preview_archive['error']) ? 'notice-info' : 'notice-error'; ?>">
            <?php if (! empty($preview_archive['error'])) : ?>
                <p><?php echo esc_html($preview_archive['error']); ?></p>
            <?php else : ?>
                <p><strong><?php echo esc_html(sprintf('Vorschau: %s', $preview_archive['name'])); ?></strong></p>
                <p><?php echo esc_html(sprintf('%1$d Profile, %2$d Fotos, %3$d interne Nachweise, %4$d Erwähnungs-Datensätze, %5$d Logeinträge; Einstellungen: %6$s', (int) $preview_archive['members'], (int) $preview_archive['photos'], (int) ($preview_archive['private_documents'] ?? 0), (int) $preview_archive['mentions'], (int) $preview_archive['logs'], ! empty($preview_archive['settings']) ? 'enthalten' : 'nicht enthalten')); ?></p>
            <?php endif; ?>
        </div>

        <?php if (empty($preview_archive['error']) && ! empty($preview_archive['member_list'])) : ?>
            <?php
            $fm_status_labels = array(
                'publish'        => 'Veröffentlicht',
                'private'        => 'Privat',
                'draft'          => 'Entwurf',
                'pending'        => 'Ausstehend',
                'future'         => 'Geplant',
                'feuer_archived' => 'Archiviert',
            );
            ?>
            <div class="feuer-mannschaft-member-restore">
                <h3>Einzelne Profile wiederherstellen</h3>
                <p>Wählen Sie die Profile aus, die aus <code><?php echo esc_html($preview_archive['name']); ?></code> zurückgeholt werden sollen. Andere Profile, Einstellungen und das Protokoll bleiben unverändert. Gelöschte Profile werden neu angelegt; vorhandene Profile werden mit dem Stand aus dem Archiv überschrieben. Vorher wird automatisch ein Sicherheitsarchiv erstellt.</p>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="if (!this.querySelector('input[name=&quot;members[]&quot;]:checked')) { alert('<?php echo esc_js(__('Bitte mindestens ein Profil auswählen.', 'feuer-mannschaft')); ?>'); return false; } return confirm('<?php echo esc_js(__('Ausgewählte Profile aus dem Archiv wiederherstellen? Vorher wird ein Sicherheitsarchiv erstellt.', 'feuer-mannschaft')); ?>');">
                    <input type="hidden" name="action" value="feuer_mannschaft_restore_backup">
                    <input type="hidden" name="restore_mode" value="members">
                    <input type="hidden" name="archive" value="<?php echo esc_attr($preview_archive['name']); ?>">
                    <?php wp_nonce_field('feuer_mannschaft_restore_backup'); ?>
                    <p>
                        <label for="fm-member-restore-filter" class="screen-reader-text">Profile filtern</label>
                        <input type="search" id="fm-member-restore-filter" class="regular-text" placeholder="Name filtern …" oninput="var q=this.value.toLowerCase();this.form.querySelectorAll('tbody tr').forEach(function(r){r.hidden=q!==''&&r.getAttribute('data-name').indexOf(q)===-1;});">
                    </p>
                    <table class="widefat striped feuer-mannschaft-member-restore-table">
                        <thead>
                            <tr>
                                <td class="check-column"><input type="checkbox" aria-label="Alle sichtbaren Profile auswählen" onclick="var c=this.checked;this.closest('table').querySelectorAll('tbody tr:not([hidden]) input[type=checkbox]').forEach(function(i){i.checked=c;});"></td>
                                <th>Name</th>
                                <th>Status im Archiv</th>
                                <th>Fotos</th>
                                <th>Nachweise</th>
                                <th>Auf der Website</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($preview_archive['member_list'] as $fm_member) : ?>
                                <?php $fm_field_id = 'fm-restore-member-' . (int) $fm_member['old_id']; ?>
                                <tr data-name="<?php echo esc_attr(function_exists('mb_strtolower') ? mb_strtolower((string) $fm_member['title']) : strtolower((string) $fm_member['title'])); ?>">
                                    <th scope="row" class="check-column"><input type="checkbox" id="<?php echo esc_attr($fm_field_id); ?>" name="members[]" value="<?php echo esc_attr((int) $fm_member['old_id']); ?>"></th>
                                    <td><label for="<?php echo esc_attr($fm_field_id); ?>"><strong><?php echo esc_html('' !== $fm_member['title'] ? $fm_member['title'] : '(ohne Namen)'); ?></strong></label></td>
                                    <td><?php echo esc_html($fm_status_labels[$fm_member['status']] ?? $fm_member['status']); ?></td>
                                    <td><?php echo esc_html(number_format_i18n((int) $fm_member['photos'])); ?></td>
                                    <td><?php echo esc_html(number_format_i18n((int) $fm_member['documents'])); ?></td>
                                    <td>
                                        <?php if (! empty($fm_member['existing_id'])) : ?>
                                            <span class="feuer-mannschaft-badge is-ok">vorhanden</span>
                                            <a href="<?php echo esc_url(admin_url('post.php?post=' . (int) $fm_member['existing_id'] . '&action=edit')); ?>">öffnen</a>
                                        <?php else : ?>
                                            <span class="feuer-mannschaft-badge is-warning">fehlt – wird neu angelegt</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <fieldset class="feuer-mannschaft-member-restore-components">
                        <legend><?php echo esc_html__('Was soll zurückgeholt werden?', 'feuer-mannschaft'); ?></legend>
                        <label><input type="checkbox" name="components[]" value="members" checked> <?php echo esc_html__('Profildaten', 'feuer-mannschaft'); ?></label>
                        <label><input type="checkbox" name="components[]" value="gallery" checked> <?php echo esc_html__('Fotos', 'feuer-mannschaft'); ?></label>
                        <label><input type="checkbox" name="components[]" value="private_documents" checked> <?php echo esc_html__('Interne Nachweise', 'feuer-mannschaft'); ?></label>
                        <label><input type="checkbox" name="components[]" value="mentions" checked> <?php echo esc_html__('Erwähnungen in Beiträgen', 'feuer-mannschaft'); ?></label>
                    </fieldset>
                    <?php submit_button(__('Ausgewählte Profile wiederherstellen', 'feuer-mannschaft'), 'primary', 'submit', false); ?>
                </form>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (empty($archives)) : ?>
        <div class="feuer-mannschaft-empty-state">
            <strong>Noch kein Archiv vorhanden</strong>
            <p>Erstellen Sie vor größeren Änderungen ein Backup, damit Profile, Bilder, Einstellungen und Logs wiederhergestellt werden können.</p>
        </div>
    <?php else : ?>
        <table class="widefat striped">
            <thead>
                <tr>
                    <th>Datei</th>
                    <th>Art</th>
                    <th>Geändert</th>
                    <th>Größe</th>
                    <th>Aktionen</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($archives as $archive) : ?>
                    <tr>
                        <td><code><?php echo esc_html($archive['name']); ?></code></td>
                        <td><span class="feuer-mannschaft-badge <?php echo 'auto' === ($archive['type'] ?? '') ? 'is-ok' : 'is-muted'; ?>"><?php echo esc_html($archive['type_label'] ?? 'Manuell'); ?></span></td>
                        <td><?php echo esc_html($archive['modified_human']); ?></td>
                        <td><span class="feuer-mannschaft-badge is-muted"><?php echo esc_html($archive['size']); ?></span></td>
                        <td class="feuer-mannschaft-archive-actions">
                            <a class="button button-secondary" href="<?php echo esc_url(wp_nonce_url(add_query_arg(array('action' => 'feuer_mannschaft_download_backup', 'archive' => $archive['name']), admin_url('admin-post.php')), 'feuer_mannschaft_download_backup')); ?>">
                                Download
                            </a>
                            <a class="button button-secondary" href="<?php echo esc_url(add_query_arg(array('page' => 'feuer-mannschaft-settings', 'tab' => 'archives', 'preview_archive' => $archive['name']), admin_url('admin.php'))); ?>">
                                Vorschau / Profile wählen
                            </a>
                            <details class="feuer-mannschaft-restore-options">
                                <summary><?php echo esc_html__('Komplett wiederherstellen', 'feuer-mannschaft'); ?></summary>
                                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return confirm('<?php echo esc_js(__('Ausgewählte Archivdaten wiederherstellen? Vorher wird ein Sicherheitsarchiv erstellt.', 'feuer-mannschaft')); ?>');">
                                    <input type="hidden" name="action" value="feuer_mannschaft_restore_backup">
                                    <input type="hidden" name="restore_mode" value="all">
                                    <input type="hidden" name="archive" value="<?php echo esc_attr($archive['name']); ?>">
                                    <?php wp_nonce_field('feuer_mannschaft_restore_backup'); ?>
                                    <fieldset>
                                        <legend><?php echo esc_html__('Zu importierende Bereiche', 'feuer-mannschaft'); ?></legend>
                                        <label><input type="checkbox" name="components[]" value="members" checked> <?php echo esc_html__('Profile', 'feuer-mannschaft'); ?></label><br>
                                        <label><input type="checkbox" name="components[]" value="gallery" checked> <?php echo esc_html__('Fotos', 'feuer-mannschaft'); ?></label><br>
                                        <label><input type="checkbox" name="components[]" value="private_documents" checked> <?php echo esc_html__('Interne Nachweise', 'feuer-mannschaft'); ?></label><br>
                                        <label><input type="checkbox" name="components[]" value="mentions" checked> <?php echo esc_html__('Erwähnungen', 'feuer-mannschaft'); ?></label><br>
                                        <label><input type="checkbox" name="components[]" value="settings" checked> <?php echo esc_html__('Einstellungen', 'feuer-mannschaft'); ?></label><br>
                                        <label><input type="checkbox" name="components[]" value="logs" checked> <?php echo esc_html__('Protokoll', 'feuer-mannschaft'); ?></label>
                                    </fieldset>
                                    <?php submit_button(__('Auswahl wiederherstellen', 'feuer-mannschaft'), 'secondary', 'submit', false); ?>
                                </form>
                            </details>
                            <a class="button button-link-delete" href="<?php echo esc_url(wp_nonce_url(add_query_arg(array('action' => 'feuer_mannschaft_delete_backup', 'archive' => $archive['name']), admin_url('admin-post.php')), 'feuer_mannschaft_delete_backup')); ?>" onclick="return confirm('<?php echo esc_js(__('Archiv wirklich löschen?', 'feuer-mannschaft')); ?>');">
                                Löschen
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
