<?php
/** Filter für [feuer_mannschaft_gruppe] und [feuer_mannschaft_anzahl]. · @author Walter Färber <https://wdmin.com> */
return array(
    'Gruppenfilter: Werte werden getrennt und normalisiert' => static function () {
        $plugin = fm_test_instance('Feuer_Mannschaft_Plugin');
        fm_assert_same(array('gruppenfuhrer', 'zugfuhrer'), fm_test_call($plugin, 'parse_member_filter_patterns', 'Gruppenführer, Zugführer'));
        fm_assert_same(array('wehrfuhrer vertreter', 'jugendwart'), fm_test_call($plugin, 'parse_member_filter_patterns', 'Wehrführer-Vertreter | Jugendwart'));
        fm_assert_same(array(), fm_test_call($plugin, 'parse_member_filter_patterns', '  '));
    },
    'Gruppenfilter: genaue Treffer ohne Teilwörter' => static function () {
        $plugin   = fm_test_instance('Feuer_Mannschaft_Plugin');
        $patterns = fm_test_call($plugin, 'parse_member_filter_patterns', 'Zugführer');
        fm_assert_true(fm_test_call($plugin, 'member_filter_value_matches', 'ZUGFÜHRER', $patterns), 'Großschreibung');
        fm_assert_true(! fm_test_call($plugin, 'member_filter_value_matches', 'Zugführer-Assistent', $patterns), 'kein Teilwort');
        fm_assert_true(! fm_test_call($plugin, 'member_filter_value_matches', '', $patterns), 'leer');
    },
    'Gruppenfilter: Platzhalter *' => static function () {
        $plugin   = fm_test_instance('Feuer_Mannschaft_Plugin');
        $patterns = fm_test_call($plugin, 'parse_member_filter_patterns', '*Förderverein*');
        fm_assert_true(fm_test_call($plugin, 'member_filter_value_matches', 'Kassierer Förderverein', $patterns), 'enthält');
        fm_assert_true(fm_test_call($plugin, 'member_filter_value_matches', 'Förderverein', $patterns), 'genau');
        fm_assert_true(! fm_test_call($plugin, 'member_filter_value_matches', 'Gerätewart', $patterns), 'anderes');
    },
);
