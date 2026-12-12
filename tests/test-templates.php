<?php
/** Renders admin templates with sample data and fails on any PHP notice or warning. · @author Walter Färber <https://wdmin.com> */
function fm_render_template($file, array $vars) {
    extract($vars, EXTR_SKIP);
    ob_start();
    try {
        include FEUER_MANNSCHAFT_TEST_ROOT . '/templates/admin/' . $file;
    } finally {
        $html = ob_get_clean();
    }
    return $html;
}

function fm_sample_summary(array $overrides = array()) {
    $now = time();
    return array_merge(array(
        'active_count' => 42, 'archived_count' => 9, 'draft_count' => 3, 'private_count' => 0, 'total_count' => 54,
        'can_manage' => true, 'can_settings' => true,
        'audit' => array('time' => $now - 3600, 'score' => 78, 'issues' => 4, 'rows' => array()),
        'issue_counts' => array('Foto fehlt' => 3, 'Abteilung fehlt' => 1),
        'attention' => array(array('name' => 'Erik <b>Platzhalter</b>', 'score' => 55, 'issues' => array('Foto fehlt'), 'edit_url' => '#')),
        'departments' => array(array('name' => 'Einsatzabteilung', 'count' => 31, 'url' => '#')),
        'recent' => array(array('name' => 'Anna Beispiel', 'status' => 'publish', 'status_label' => 'Veröffentlicht', 'modified' => $now - 60, 'edit_url' => '#', 'thumb' => '')),
        'activity' => array(array('label' => 'Profil aktualisiert', 'entity' => 'Anna', 'user' => 'Walter', 'time' => $now - 60)),
        'last_archive' => array('name' => 'a.zip', 'modified' => $now - DAY_IN_SECONDS), 'archive_count' => 2,
        'has_update' => false, 'remote_version' => '', 'installed_version' => '2.7.17', 'automatic_updates' => true,
    ), $overrides);
}

return array(
    'Übersicht rendert mit Daten und escapt Namen' => static function () {
        $html = fm_render_template('dashboard-summary.php', array('dashboard_summary' => fm_sample_summary()));
        fm_assert_true(false !== strpos($html, 'Handlungsbedarf'), 'Abschnitt Handlungsbedarf');
        fm_assert_true(false === strpos($html, '<b>Platzhalter</b>'), 'HTML im Namen wird escaped');
        fm_assert_true(false !== strpos($html, 'Walter Färber') && false !== strpos($html, 'https://wdmin.com/'), 'Entwickler-Hinweis in der Übersicht');
    },
    'Übersicht rendert ohne Daten und ohne Rechte' => static function () {
        $html = fm_render_template('dashboard-summary.php', array('dashboard_summary' => array()));
        fm_assert_true(false !== strpos($html, 'Übersicht'));
        fm_assert_true(false === strpos($html, 'Systemstatus'), 'Systemstatus nur für Administratoren');
    },
    'Dashboard-Widget rendert' => static function () {
        $html = fm_render_template('dashboard-widget.php', array('dashboard_summary' => fm_sample_summary(array('last_archive' => array()))));
        fm_assert_true(false !== strpos($html, 'noch keins'), 'fehlendes Backup wird gezeigt');
        fm_assert_true(false !== strpos($html, 'Walter Färber'), 'Entwickler-Hinweis im Widget');
    },
);
