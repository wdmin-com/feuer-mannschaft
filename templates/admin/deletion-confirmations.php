<?php
/**
 * Admin page "Löschbestätigungen": deletion protocols and the settings for the PDF letter.
 *
 * @package Feuer_Mannschaft
 * @author  Walter Färber <https://wdmin.com>
 *
 * @var Feuer_Mannschaft_Deletion_Report $this
 * @var array<int, array<string, mixed>> $records
 * @var array<string, string>            $settings
 * @var string                           $notice
 */

if (! defined('ABSPATH')) {
    exit;
}

$fm_date_format = 'd.m.Y';
$fm_notices     = array(
    'saved'   => 'Angaben für die Löschbestätigung gespeichert.',
    'removed' => 'Löschprotokoll entfernt.',
);
?>
<div class="wrap feuer-mannschaft-dashboard feuer-complete-admin">
    <div class="fm-dash">
        <header class="fm-dash-head">
            <div class="fm-dash-head-copy">
                <p class="fm-dash-eyebrow"><span class="dashicons dashicons-groups" aria-hidden="true"></span>Mannschaft</p>
                <h1>Löschbestätigungen</h1>
                <p class="fm-dash-lede">Wenn eine Person die Löschung ihrer Daten verlangt: Profil in den Papierkorb verschieben und dort endgültig löschen. Danach erscheint das Profil hier und Sie erstellen die schriftliche Bestätigung als PDF.</p>
            </div>
        </header>

        <?php if (isset($fm_notices[$notice])) : ?>
            <div class="notice notice-success is-dismissible"><p><?php echo esc_html($fm_notices[$notice]); ?></p></div>
        <?php endif; ?>

        <div class="fm-dash-grid">
            <section class="fm-panel" aria-labelledby="fm-deletion-records">
                <header class="fm-panel-head">
                    <h2 id="fm-deletion-records">Gelöschte Profile</h2>
                </header>
                <?php if (empty($records)) : ?>
                    <div class="fm-empty">
                        <span class="dashicons dashicons-privacy" aria-hidden="true"></span>
                        <p>Noch keine Löschprotokolle. Sie entstehen automatisch, sobald ein Profil endgültig gelöscht wird.</p>
                    </div>
                <?php else : ?>
                    <table class="widefat striped fm-table fm-deletion-table">
                        <thead>
                            <tr>
                                <th scope="col">Person</th>
                                <th scope="col">Gelöscht am</th>
                                <th scope="col">Gelöschte Daten</th>
                                <th scope="col">Bestätigung erstellen</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $fm_record) : ?>
                                <?php
                                $fm_id     = sanitize_key((string) $fm_record['id']);
                                $fm_labels = array();
                                foreach ((array) $fm_record['items'] as $fm_item) {
                                    if (is_array($fm_item) && ! empty($fm_item['label'])) {
                                        $fm_labels[] = (string) $fm_item['label'];
                                    }
                                }
                                $fm_remove = wp_nonce_url(
                                    add_query_arg(array('action' => 'feuer_mannschaft_remove_deletion_record', 'record' => $fm_id), admin_url('admin-post.php')),
                                    'feuer_mannschaft_remove_deletion_record_' . $fm_id
                                );
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo esc_html((string) $fm_record['name']); ?></strong>
                                        <br><span class="fm-muted">Profil-Nr. <?php echo esc_html((string) (int) $fm_record['member_id']); ?><?php echo ! empty($fm_record['deleted_by']) ? ' · gelöscht von ' . esc_html((string) $fm_record['deleted_by']) : ''; ?></span>
                                    </td>
                                    <td><?php echo esc_html(wp_date($fm_date_format . ', H:i', (int) $fm_record['deleted_at'])); ?> Uhr</td>
                                    <td>
                                        <details>
                                            <summary><?php echo esc_html(count($fm_labels) . (1 === count($fm_labels) ? ' Kategorie' : ' Kategorien')); ?></summary>
                                            <ul class="fm-deletion-items">
                                                <?php foreach ((array) $fm_record['items'] as $fm_item) : ?>
                                                    <?php if (is_array($fm_item) && ! empty($fm_item['label'])) : ?>
                                                        <li><?php echo esc_html((string) $fm_item['label']); ?><?php echo ! empty($fm_item['detail']) ? ' <span class="fm-muted">(' . esc_html((string) $fm_item['detail']) . ')</span>' : ''; ?></li>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </ul>
                                        </details>
                                    </td>
                                    <td>
                                        <form class="fm-deletion-form" method="get" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                            <input type="hidden" name="action" value="feuer_mannschaft_deletion_pdf">
                                            <input type="hidden" name="record" value="<?php echo esc_attr($fm_id); ?>">
                                            <?php wp_nonce_field('feuer_mannschaft_deletion_pdf_' . $fm_id, '_wpnonce', false); ?>
                                            <label>Empfänger
                                                <input type="text" name="recipient" value="<?php echo esc_attr((string) $fm_record['name']); ?>">
                                            </label>
                                            <label>Antrag vom (optional)
                                                <input type="date" name="request_date" value="">
                                            </label>
                                            <span class="fm-deletion-actions">
                                                <button type="submit" class="button button-primary"><span class="dashicons dashicons-pdf" aria-hidden="true"></span> PDF herunterladen</button>
                                                <a class="fm-link-danger" href="<?php echo esc_url($fm_remove); ?>" onclick="return confirm('<?php echo esc_js('Löschprotokoll wirklich entfernen? Danach kann keine Bestätigung mehr erstellt werden.'); ?>');">Protokoll entfernen</a>
                                            </span>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>

            <section class="fm-panel" aria-labelledby="fm-deletion-settings">
                <header class="fm-panel-head">
                    <h2 id="fm-deletion-settings">Angaben im PDF</h2>
                </header>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="feuer_mannschaft_save_privacy">
                    <?php wp_nonce_field('feuer_mannschaft_save_privacy'); ?>
                    <p class="fm-field">
                        <label for="fm-privacy-site">Website</label>
                        <input id="fm-privacy-site" type="url" name="feuer_privacy[site_url]" value="<?php echo esc_attr($settings['site_url']); ?>" placeholder="https://www.beispiel.de">
                    </p>
                    <p class="fm-field">
                        <label for="fm-privacy-section">Bereich der Website</label>
                        <input id="fm-privacy-section" type="text" name="feuer_privacy[section_name]" value="<?php echo esc_attr($settings['section_name']); ?>" placeholder="z. B. Mannschaft">
                    </p>
                    <p class="fm-field">
                        <label for="fm-privacy-section-url">Link zum Bereich</label>
                        <input id="fm-privacy-section-url" type="url" name="feuer_privacy[section_url]" value="<?php echo esc_attr($settings['section_url']); ?>">
                    </p>
                    <p class="fm-field">
                        <label for="fm-privacy-sender">Absender (Verantwortliche Stelle)</label>
                        <textarea id="fm-privacy-sender" name="feuer_privacy[sender]" rows="3"><?php echo esc_textarea($settings['sender']); ?></textarea>
                        <span class="fm-muted">Eine Angabe pro Zeile, z. B. Name, Straße, PLZ und Ort.</span>
                    </p>
                    <p class="fm-field">
                        <label for="fm-privacy-contact">Kontakt für Rückfragen</label>
                        <input id="fm-privacy-contact" type="text" name="feuer_privacy[contact]" value="<?php echo esc_attr($settings['contact']); ?>">
                    </p>
                    <p class="fm-field">
                        <label for="fm-privacy-signer">Unterzeichnet von</label>
                        <input id="fm-privacy-signer" type="text" name="feuer_privacy[signer]" value="<?php echo esc_attr($settings['signer']); ?>" placeholder="z. B. Max Mustermann, Kommandant">
                        <span class="fm-muted">Leer lassen: Im PDF steht dann der Name der angemeldeten Person, die das Profil gelöscht hat.</span>
                    </p>
                    <p class="fm-field">
                        <label for="fm-privacy-backup">Hinweis zu Sicherungskopien</label>
                        <textarea id="fm-privacy-backup" name="feuer_privacy[backup_note]" rows="4"><?php echo esc_textarea($settings['backup_note']); ?></textarea>
                    </p>
                    <p class="fm-form-actions"><?php submit_button('Angaben speichern', 'primary', 'submit', false); ?></p>
                </form>
            </section>
        </div>
    </div>
</div>
