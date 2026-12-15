<?php
/** Automatic backups and single-profile restore: pure helpers and the archive screen. · @author Walter Färber <https://wdmin.com> */
function fm_render_archives(array $vars) {
    extract($vars, EXTR_SKIP);
    ob_start();
    try {
        include FEUER_MANNSCHAFT_TEST_ROOT . '/templates/admin/settings/archives.php';
    } finally {
        $html = ob_get_clean();
    }
    return $html;
}

return array(
    'Autosicherung: Standardwerte und Grenzen' => static function () {
        $defaults = Feuer_Mannschaft_Backup_Manager::normalize_auto_backup_settings(array());
        fm_assert_same(array('enabled' => true, 'interval_days' => 7, 'keep' => 8), $defaults);
        $custom = Feuer_Mannschaft_Backup_Manager::normalize_auto_backup_settings(array('enabled' => 0, 'interval_days' => '14', 'keep' => 500));
        fm_assert_same(array('enabled' => false, 'interval_days' => 14, 'keep' => 50), $custom);
        fm_assert_same(7, Feuer_Mannschaft_Backup_Manager::normalize_auto_backup_settings(array('interval_days' => 3))['interval_days'], 'unbekanntes Intervall');
    },
    'Archivart wird am Dateinamen erkannt' => static function () {
        fm_assert_same('auto', Feuer_Mannschaft_Backup_Manager::get_archive_type('feuer-mannschaft-auto-20261211-010000-abc.zip'));
        fm_assert_same('safety', Feuer_Mannschaft_Backup_Manager::get_archive_type('feuer-mannschaft-safety-20261211-010000-abc.zip'));
        fm_assert_same('upload', Feuer_Mannschaft_Backup_Manager::get_archive_type('feuer-mannschaft-upload-20261211-010000-abc.zip'));
        fm_assert_same('manual', Feuer_Mannschaft_Backup_Manager::get_archive_type('feuer-mannschaft-backup-20261211-010000-abc.zip'));
        fm_assert_same('manual', Feuer_Mannschaft_Backup_Manager::get_archive_type('irgendwas.zip'));
    },
    'Rotation löscht nur ältere Archive derselben Art' => static function () {
        $archives = array(
            array('name' => 'feuer-mannschaft-auto-3.zip'),
            array('name' => 'feuer-mannschaft-backup-1.zip'),
            array('name' => 'feuer-mannschaft-auto-2.zip'),
            array('name' => 'feuer-mannschaft-upload-1.zip'),
            array('name' => 'feuer-mannschaft-auto-1.zip'),
        );
        fm_assert_same(array('feuer-mannschaft-auto-1.zip'), Feuer_Mannschaft_Backup_Manager::select_archives_to_prune($archives, 'auto', 2));
        fm_assert_same(array(), Feuer_Mannschaft_Backup_Manager::select_archives_to_prune($archives, 'safety', 1));
        fm_assert_same(array('feuer-mannschaft-auto-2.zip', 'feuer-mannschaft-auto-1.zip'), Feuer_Mannschaft_Backup_Manager::select_archives_to_prune($archives, 'auto', 0), 'mindestens eines bleibt');
    },
    'Einzelwiederherstellung filtert die Profile' => static function () {
        $records = array(array('old_id' => 5, 'post' => array()), array('old_id' => '7', 'post' => array()), 'kaputt', array('post' => array()));
        $result  = Feuer_Mannschaft_Backup_Manager::filter_member_records($records, array(7, 99));
        fm_assert_same(1, count($result));
        fm_assert_same('7', $result[0]['old_id']);
    },
    'Erwähnungen: ersetzen bei Komplett-, ergänzen bei Einzelwiederherstellung' => static function () {
        $map = array(7 => 70);
        fm_assert_same(array('70'), Feuer_Mannschaft_Backup_Manager::merge_mention_ids(array('12', '13'), array(7, 8), $map, false));
        fm_assert_same(array('12', '13', '70'), Feuer_Mannschaft_Backup_Manager::merge_mention_ids(array('12', '13'), array(7, 8), $map, true));
        fm_assert_same(array('12', '70'), Feuer_Mannschaft_Backup_Manager::merge_mention_ids(array('12', '70'), array(7), $map, true), 'keine Doppelten');
    },
    'Archivseite rendert Autosicherung und Profilauswahl' => static function () {
        $now  = time();
        $html = fm_render_archives(array(
            'archives' => array(
                array('name' => 'feuer-mannschaft-auto-1.zip', 'type' => 'auto', 'type_label' => 'Automatisch', 'size' => '2 MB', 'modified_human' => 'heute'),
            ),
            'auto_backup' => array(
                'settings' => array('enabled' => true, 'interval_days' => 7, 'keep' => 8),
                'last_success' => $now - DAY_IN_SECONDS, 'last_archive' => 'feuer-mannschaft-auto-1.zip',
                'last_error' => '', 'last_error_at' => 0, 'next_check' => $now + HOUR_IN_SECONDS,
                'next_due' => $now + 6 * DAY_IN_SECONDS, 'overdue' => false, 'cron_disabled' => false,
            ),
            'preview_archive' => array(
                'name' => 'feuer-mannschaft-auto-1.zip', 'members' => 2, 'photos' => 1, 'private_documents' => 0, 'mentions' => 0, 'logs' => 0, 'settings' => true,
                'member_list' => array(
                    array('old_id' => 5, 'title' => 'Anna <b>Beispiel</b>', 'status' => 'publish', 'photos' => 1, 'documents' => 0, 'existing_id' => 12),
                    array('old_id' => 6, 'title' => 'Jörg Müßig', 'status' => 'feuer_archived', 'photos' => 0, 'documents' => 0, 'existing_id' => 0),
                ),
            ),
        ));
        fm_assert_true(false !== strpos($html, 'Automatische Sicherung'), 'Abschnitt Autosicherung');
        fm_assert_true(false !== strpos($html, 'Wöchentlich'), 'Intervall angezeigt');
        fm_assert_true(false !== strpos($html, 'Einzelne Profile wiederherstellen'), 'Profilauswahl');
        fm_assert_true(false !== strpos($html, 'name="members[]" value="6"'), 'Checkbox je Profil');
        fm_assert_true(false !== strpos($html, 'fehlt – wird neu angelegt'), 'gelöschtes Profil markiert');
        fm_assert_true(false === strpos($html, '<b>Beispiel</b>'), 'Name wird escaped');
        fm_assert_true(false !== strpos($html, 'Komplett wiederherstellen'), 'Komplett-Wiederherstellung bleibt');
    },
    'Archivseite rendert ohne Archive und ohne Autosicherungsdaten' => static function () {
        $html = fm_render_archives(array('archives' => array(), 'preview_archive' => array()));
        fm_assert_true(false !== strpos($html, 'Noch kein Archiv vorhanden'));
        fm_assert_true(false !== strpos($html, 'Automatisch sichern'));
    },
);
