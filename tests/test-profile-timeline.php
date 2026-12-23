<?php
/** Zeitleiste im Profil. · @author Walter Färber <https://wdmin.com> */
function fm_timeline_row($field, $label, array $items) {
    return array('field' => $field, 'label' => $label, 'value' => implode(', ', array_column($items, 'label')), 'values' => array_column($items, 'label'), 'items' => $items);
}

return array(
    'Zeitleiste: Reihenfolge, Lehrgänge und Frist' => static function () {
        $plugin = fm_test_instance('Feuer_Mannschaft_Plugin');
        $result = fm_test_call($plugin, 'get_single_timeline', array(
            array('field' => 'entry_date', 'label' => 'Eintrittsjahr', 'value' => '2004', 'values' => array(), 'items' => array()),
            fm_timeline_row('rank_options', 'Dienstgrad', array(array('label' => 'Brandinspektor', 'url' => ''))),
            fm_timeline_row('function_options', 'Funktion', array(array('label' => 'Wehrführer-Vertreter', 'url' => 'https://example.test/f'))),
            fm_timeline_row('education_options', 'Ausbildung', array(array('label' => 'Zugführer', 'url' => ''), array('label' => 'Lehrgang: Funk', 'url' => ''))),
            fm_timeline_row('custom_field_grouplehrgang', 'Lehrgang', array(array('label' => 'Funk', 'url' => 'https://example.test/l'), array('label' => 'Jugend', 'url' => ''))),
            fm_timeline_row('qualifications', 'Befristete Qualifikationen', array(
                array('label' => 'Jugend (gültig bis 2028)', 'url' => '', 'title' => 'Jugend', 'note' => 'gültig bis 2028'),
                array('label' => 'Erste Hilfe (gültig bis 2027)', 'url' => '', 'title' => 'Erste Hilfe', 'note' => 'gültig bis 2027'),
            )),
        ));
        fm_assert_same(array('entry', 'training', 'courses', 'qualifications', 'today'), array_column($result['steps'], 'type'));
        fm_assert_same(array('Zugführer'), array_column($result['steps'][1]['items'], 'label'));
        fm_assert_same(array('Funk', 'Jugend'), array_column($result['steps'][2]['items'], 'label'), 'ohne Doppelte');
        fm_assert_same('https://example.test/l', $result['steps'][2]['items'][0]['url'], 'Link bleibt erhalten');
        fm_assert_same('gültig bis 2028', $result['steps'][2]['items'][1]['note']);
        fm_assert_same(array('Erste Hilfe'), array_column($result['steps'][3]['items'], 'label'));
        fm_assert_same(array('Funktion', 'Dienstgrad'), array_column($result['steps'][4]['items'], 'kind'));
        fm_assert_same('https://example.test/f', $result['steps'][4]['items'][0]['url'], 'Heute verlinkt die Funktion');
        fm_assert_same(array('Wehrführer-Vertreter', 'Brandinspektor'), array_column($result['roles'], 'label'));
    },
    'Zeitleiste: ohne Funktion, ausgeschieden, leer' => static function () {
        $plugin = fm_test_instance('Feuer_Mannschaft_Plugin');
        $rank   = fm_timeline_row('rank_options', 'Dienstgrad', array(array('label' => 'Feuerwehrmann', 'url' => '')));
        $result = fm_test_call($plugin, 'get_single_timeline', array($rank));
        fm_assert_same(array('Feuerwehrmann'), array_column($result['steps'][0]['items'], 'label'), 'Heute zeigt den Dienstgrad');
        $result = fm_test_call($plugin, 'get_single_timeline', array(
            array('field' => 'entry_date', 'label' => 'Dienstzeit', 'value' => '2004 – 2023', 'values' => array(), 'items' => array()), $rank,
        ));
        fm_assert_same(array('entry'), array_column($result['steps'], 'type'), 'kein Heute nach dem Ausscheiden');
        fm_assert_same(array('roles' => array(), 'steps' => array()), fm_test_call($plugin, 'get_single_timeline', array()));
    },
);
