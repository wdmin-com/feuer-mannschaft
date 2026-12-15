<?php
/** Löschbestätigung: Einstellungen, PDF-Aufbau und PDF-Schreiber. · @author Walter Färber <https://wdmin.com> */

function fm_test_deletion_record() {
    return array(
        'id'         => 'abc123def456',
        'member_id'  => 42,
        'name'       => 'Jürgen Weiß',
        'permalink'  => 'https://beispiel.de/mannschaft/juergen-weiss/',
        'deleted_at' => gmmktime(14, 30, 0, 12, 11, 2026),
        'deleted_by' => 'Admin',
        'items'      => array(
            array('label' => 'Profileintrag mit Name', 'detail' => 'Vorname, Nachname'),
            array('label' => 'Profilfoto', 'detail' => ''),
            array('label' => 'Kontaktdaten', 'detail' => 'E-Mail-Adresse, WhatsApp'),
        ),
        'notes'      => array('1 Bild wurde nicht gelöscht, weil es zusätzlich an anderer Stelle der Website verwendet wird.'),
    );
}

function fm_test_deletion_settings() {
    return Feuer_Mannschaft_Deletion_Report::normalize_settings(array(
        'site_url'     => 'beispiel.de',
        'section_name' => 'Unsere Mannschaft',
        'section_url'  => 'https://beispiel.de/mannschaft/',
        'sender'       => "Freiwillige Feuerwehr Musterstadt\nHauptstraße 1\n12345 Musterstadt",
        'contact'      => 'datenschutz@beispiel.de',
        'signer'       => 'Max Mustermann, Kommandant',
    ));
}

return array(
    'Löschbestätigung: Einstellungen werden bereinigt' => static function () {
        $settings = fm_test_deletion_settings();
        fm_assert_same('https://beispiel.de', $settings['site_url'], 'Schema wird ergänzt');
        fm_assert_same('Unsere Mannschaft', $settings['section_name']);
        fm_assert_same("Freiwillige Feuerwehr Musterstadt\nHauptstraße 1\n12345 Musterstadt", $settings['sender'], 'Zeilen bleiben erhalten');
        fm_assert_true('' !== $settings['backup_note'], 'Standardhinweis zu Sicherungen');
        $fallback = Feuer_Mannschaft_Deletion_Report::normalize_settings(array('section_name' => '   '));
        fm_assert_same('Mannschaft', $fallback['section_name'], 'leerer Bereich nutzt Standard');
    },
    'Löschbestätigung: Antragsdatum und Dateiname' => static function () {
        fm_assert_same('03.12.2026', Feuer_Mannschaft_Deletion_Report::format_request_date('2026-12-03'));
        fm_assert_same('', Feuer_Mannschaft_Deletion_Report::format_request_date('2026-02-30'), 'ungültiges Datum');
        fm_assert_same('', Feuer_Mannschaft_Deletion_Report::format_request_date('gestern'));
        fm_assert_same('Loeschbestaetigung-jurgen-weiss-2026-12-11.pdf', Feuer_Mannschaft_Deletion_Report::pdf_filename(fm_test_deletion_record()));
    },
    'Löschbestätigung: PDF enthält Website, Bereich, Link und Datenkategorien' => static function () {
        $pdf = Feuer_Mannschaft_Deletion_Report::build_pdf(fm_test_deletion_record(), fm_test_deletion_settings(), array('request_date' => '2026-12-03'));
        fm_assert_true(0 === strpos($pdf, '%PDF-1.4'), 'PDF-Kopf');
        fm_assert_true(false !== strpos($pdf, '/URI (https://beispiel.de/mannschaft/)'), 'Link zum Bereich ist anklickbar');
        fm_assert_true(false !== strpos($pdf, '/URI (https://beispiel.de)'), 'Website ist anklickbar');
        $latin = Feuer_Mannschaft_Pdf::to_win1252('Unsere Mannschaft');
        fm_assert_true(false !== strpos($pdf, $latin), 'Bereichsname');
        fm_assert_true(false !== strpos($pdf, Feuer_Mannschaft_Pdf::to_win1252('Jürgen Weiß')), 'Name mit Umlaut und ß');
        fm_assert_true(false !== strpos($pdf, 'Kontaktdaten'), 'Datenkategorie');
        fm_assert_true(false !== strpos($pdf, 'Antrag vom 03.12.2026'), 'Antragsdatum');
        fm_assert_true(false !== strpos($pdf, '11.12.2026'), 'Löschdatum');
        fm_assert_true(false === strpos($pdf, "\xC3"), 'kein UTF-8 im Text, nur WinAnsi');
    },
    'Löschbestätigung: Unterzeichner fällt auf die löschende Person zurück' => static function () {
        $record   = fm_test_deletion_record();
        $settings = fm_test_deletion_settings();
        fm_assert_same('Max Mustermann, Kommandant', Feuer_Mannschaft_Deletion_Report::resolve_signer($record, $settings), 'Einstellung hat Vorrang');
        $settings['signer'] = '';
        $record['deleted_by'] = 'Jörg Müßig';
        fm_assert_same('Jörg Müßig', Feuer_Mannschaft_Deletion_Report::resolve_signer($record, $settings), 'löschende Person');
        $pdf = Feuer_Mannschaft_Deletion_Report::build_pdf($record, $settings);
        fm_assert_true(false !== strpos($pdf, Feuer_Mannschaft_Pdf::to_win1252('(Jörg Müßig)')), 'Name im PDF');
        $record['deleted_by'] = '';
        fm_assert_same('', Feuer_Mannschaft_Deletion_Report::resolve_signer($record, $settings), 'ohne Namen keine Zeile');
    },
    'PDF-Schreiber: Querverweistabelle stimmt' => static function () {
        $pdf = Feuer_Mannschaft_Deletion_Report::build_pdf(fm_test_deletion_record(), fm_test_deletion_settings());
        fm_assert_true(1 === preg_match('/startxref\n(\d+)\n%%EOF\n$/', $pdf, $match), 'startxref');
        fm_assert_same("xref\n", substr($pdf, (int) $match[1], 5), 'startxref zeigt auf xref');
        preg_match_all('/^(\d{10}) 00000 n $/m', $pdf, $offsets);
        foreach ($offsets[1] as $index => $offset) {
            fm_assert_same(($index + 1) . ' 0 obj', substr($pdf, (int) $offset, strlen(($index + 1) . ' 0 obj')), 'Objekt ' . ($index + 1));
        }
    },
    'PDF-Schreiber: Umbruch und Folgeseiten' => static function () {
        $pdf = new Feuer_Mannschaft_Pdf('Test');
        $lines = $pdf->wrap(str_repeat('Löschbestätigung ', 40), 'F1', 10.5, 200);
        fm_assert_true(count($lines) > 5, 'langer Text wird umbrochen');
        foreach ($lines as $line) {
            fm_assert_true($pdf->string_width($line, 'F1', 10.5) <= 200, 'Zeile passt in die Breite');
        }
        $pdf->set_footer('Seite {page} von {pages}');
        for ($i = 0; $i < 80; $i++) {
            $pdf->text('Zeile ' . $i);
        }
        $out = $pdf->output();
        fm_assert_true(false !== strpos($out, '/Count 2'), 'zwei Seiten');
        fm_assert_true(false !== strpos($out, '(Seite 2 von 2)'), 'Seitenzahl im Fuß');
    },
    'Löschbestätigungen: Seite rendert' => static function () {
        $report   = fm_test_instance('Feuer_Mannschaft_Deletion_Report');
        $records  = array(fm_test_deletion_record());
        $settings = fm_test_deletion_settings();
        $notice   = 'saved';
        $render   = function () use ($records, $settings, $notice) {
            ob_start();
            include FEUER_MANNSCHAFT_TEST_ROOT . '/templates/admin/deletion-confirmations.php';
            return ob_get_clean();
        };
        $html = Closure::bind($render, $report, Feuer_Mannschaft_Deletion_Report::class)();
        fm_assert_true(false !== strpos($html, 'Jürgen Weiß'), 'Name in der Liste');
        fm_assert_true(false !== strpos($html, 'feuer_mannschaft_deletion_pdf'), 'PDF-Aktion');
        fm_assert_true(false !== strpos($html, 'name="feuer_privacy[section_name]" value="Unsere Mannschaft"'), 'Bereich in den Einstellungen');
        fm_assert_true(false !== strpos($html, 'Angaben für die Löschbestätigung gespeichert.'), 'Hinweis');
    },
);
