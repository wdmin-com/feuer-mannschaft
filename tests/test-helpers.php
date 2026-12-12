<?php
/** Pure helpers of the main plugin class and the import layer. · @author Walter Färber <https://wdmin.com> */
return array(
    'Name aus Titel: Vor- und Nachname' => static function () {
        $plugin = fm_test_instance('Feuer_Mannschaft_Plugin');
        $parts  = fm_test_call($plugin, 'parse_member_name_from_title', '  Anna   Maria  Beispiel ');
        fm_assert_same('Beispiel', $parts['last_name']);
        fm_assert_true(0 === strpos($parts['first_name'], 'Anna'), 'Vorname beginnt mit Anna');
    },
    'Name aus Titel: leer und einteilig' => static function () {
        $plugin = fm_test_instance('Feuer_Mannschaft_Plugin');
        fm_assert_same(array('first_name' => '', 'last_name' => ''), fm_test_call($plugin, 'parse_member_name_from_title', ''));
        fm_assert_same(array('first_name' => 'Leon', 'last_name' => ''), fm_test_call($plugin, 'parse_member_name_from_title', 'Leon'));
    },
    'Eintrittsjahr wird erkannt' => static function () {
        $plugin = fm_test_instance('Feuer_Mannschaft_Plugin');
        fm_assert_same('1998', fm_test_call($plugin, 'normalize_entry_year', 'seit 1998'));
        fm_assert_same('2004', fm_test_call($plugin, 'normalize_entry_year', '2004'));
        fm_assert_same('', fm_test_call($plugin, 'normalize_entry_year', ''));
    },
    'Zahlen werden begrenzt' => static function () {
        $plugin = fm_test_instance('Feuer_Mannschaft_Plugin');
        fm_assert_same(5, fm_test_call($plugin, 'clamp_int', 2, 5, 10));
        fm_assert_same(10, fm_test_call($plugin, 'clamp_int', 99, 5, 10));
        fm_assert_same(7, fm_test_call($plugin, 'clamp_int', '7', 5, 10));
    },
    'Suchwerte werden normalisiert (Umlaute)' => static function () {
        $plugin = fm_test_instance('Feuer_Mannschaft_Plugin');
        fm_assert_same(
            fm_test_call($plugin, 'normalize_member_lookup_value', 'Wehrführer'),
            fm_test_call($plugin, 'normalize_member_lookup_value', 'WEHRFUEHRER')
        );
    },
    'Import: alte Archivstatus werden umgeschrieben' => static function () {
        $complete = fm_test_instance('Feuer_Mannschaft_Complete');
        fm_assert_same(Feuer_Mannschaft_Plugin::ARCHIVED_STATUS, fm_test_call($complete, 'normalize_import_status', 'feuer_mannschaft_archived'));
        fm_assert_same('draft', fm_test_call($complete, 'normalize_import_status', 'Draft'));
    },
    'Import: Spalten werden automatisch zugeordnet' => static function () {
        $complete = fm_test_instance('Feuer_Mannschaft_Complete');
        $header   = array('ID', 'Name', 'Dienstgrad', 'Funktion');
        fm_assert_same('Name', fm_test_call($complete, 'auto_map_column', 'name', $header));
        fm_assert_same('Dienstgrad', fm_test_call($complete, 'auto_map_column', 'rank', $header));
        fm_assert_same('Funktion', fm_test_call($complete, 'auto_map_column', 'function', $header));
        fm_assert_same('', fm_test_call($complete, 'auto_map_column', 'department', $header));
    },
    'Rechte sind zentral definiert' => static function () {
        fm_assert_same('edit_feuer_members', Feuer_Mannschaft_Plugin::CAP_EDIT);
        fm_assert_same('manage_feuer_members', Feuer_Mannschaft_Plugin::CAP_MANAGE);
        fm_assert_same('manage_options', Feuer_Mannschaft_Plugin::CAP_SETTINGS);
    },
    'Hauptklasse ist vollständig aus den Teilen zusammengesetzt' => static function () {
        $reflection = new ReflectionClass('Feuer_Mannschaft_Plugin');
        fm_assert_true(count($reflection->getMethods()) >= 300, 'mindestens 300 Methoden');
        foreach (array('register_admin_menu', 'render_settings_page', 'shortcode_profile', 'handle_gallery_uploads', 'maybe_migrate_legacy_members', 'save_member') as $method) {
            fm_assert_true($reflection->hasMethod($method), $method . ' fehlt');
        }
    },
);
