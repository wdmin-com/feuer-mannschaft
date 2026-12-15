<?php
/**
 * Feuer-Mannschaft · Entwickelt von Walter Färber · https://wdmin.com
 *
 * Meta-Box „Weitere Einstellungen“: Listenposition, eigener Link, Zähler, Archiv, interne Notiz.
 *
 * @package Feuer_Mannschaft
 * @author  Walter Färber <https://wdmin.com>
 */

if (! defined('ABSPATH')) {
    exit;
}
?>
<table class="form-table feuer-mannschaft-form-table" role="presentation">
    <tbody>
        <tr>
            <th scope="row"><label for="feuer_mannschaft_sort_order">Position in Listen</label></th>
            <td>
                <input type="number" class="small-text" id="feuer_mannschaft_sort_order" name="feuer_mannschaft_meta[sort_order]" min="0" step="1" value="<?php echo esc_attr($meta['sort_order']); ?>">
                <p class="description">Kleinere Werte stehen weiter oben.</p>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="feuer_mannschaft_custom_link">Eigener Link</label></th>
            <td>
                <input type="url" class="regular-text" id="feuer_mannschaft_custom_link" name="feuer_mannschaft_custom_link" value="<?php echo esc_attr($custom_link); ?>" placeholder="https://example.de/mitglied-werden/">
                <p class="description">Optional. Karten verweisen dann hierhin statt auf die Profilseite. Interne Pfade wie <code>/mitglied-werden/</code> sind möglich.</p>
            </td>
        </tr>
        <tr>
            <th scope="row">Zähler</th>
            <td>
                <label for="feuer_mannschaft_exclude_from_count">
                    <input type="checkbox" id="feuer_mannschaft_exclude_from_count" name="feuer_mannschaft_exclude_from_count" value="1" <?php checked($exclude_from_count); ?>>
                    Im Gesamtzähler nicht mitzählen (z. B. Platzhalter oder Link-Karte)
                </label>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="feuer_mannschaft_service_end_date">Dienstende</label></th>
            <td>
                <input type="date" id="feuer_mannschaft_service_end_date" name="feuer_mannschaft_service_end_date" value="<?php echo esc_attr($service_end_date); ?>" aria-describedby="feuer_mannschaft_service_end_date_help">
                <p class="description" id="feuer_mannschaft_service_end_date_help">Genaues Datum, falls bekannt. Für die Erinnerung „Dienstende prüfen“. Ist kein Endjahr eingetragen, gilt das Jahr dieses Datums.</p>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="feuer_mannschaft_archive_reason">Archivgrund</label></th>
            <td>
                <textarea class="large-text" id="feuer_mannschaft_archive_reason" name="feuer_mannschaft_archive_reason" rows="2" placeholder="z. B. Wechsel in die Ehrenabteilung"><?php echo esc_textarea($archive_reason); ?></textarea>
                <p class="description">Dienstende und Archivgrund erscheinen bei den ehemaligen Mitgliedern, Kontaktdaten dort nie.</p>
            </td>
        </tr>
        <?php if (! empty($show_admin_note)) : ?>
            <tr>
                <th scope="row"><label for="feuer_mannschaft_admin_note">Interne Notiz</label></th>
                <td>
                    <textarea class="large-text" id="feuer_mannschaft_admin_note" name="feuer_mannschaft_meta[admin_note]" rows="3"><?php echo esc_textarea(isset($meta['admin_note']) ? $meta['admin_note'] : ''); ?></textarea>
                    <p class="description">Nur für Administratoren sichtbar.</p>
                </td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
