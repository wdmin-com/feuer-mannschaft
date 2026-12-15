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
<div class="wrap feuer-mannschaft-settings">
    <?php
    $settings_help = array(
        'general' => array('title' => 'Listen und Profile', 'text' => 'Lege die Standardvorlagen fest und prüfe die Vorschau. Änderungen werden erst nach dem Speichern auf der Website verwendet.', 'link' => home_url('/mannschaft/'), 'link_label' => 'Mannschaftsseite ansehen'),
        'mentions' => array('title' => 'Erwähnungen', 'text' => 'Wähle, in welchen Beitragsarten Erwähnungen erkannt und auf Profilseiten angezeigt werden.', 'link' => 'https://wdmin.com/', 'link_label' => 'Dokumentation öffnen'),
        'fields' => array('title' => 'Profilfelder', 'text' => 'Listenwerte erscheinen in der Profilbearbeitung. Entfernte Werte, die noch verwendet werden, benötigen eine Ersetzung.', 'link' => admin_url('post-new.php?post_type=' . Feuer_Mannschaft_Plugin::POST_TYPE), 'link_label' => 'Neues Profil anlegen'),
        'archives' => array('title' => 'Datensicherung', 'text' => 'Erstelle regelmäßig ein Archiv. Beim Wiederherstellen kannst du die zu importierenden Bereiche auswählen.', 'link' => 'https://wdmin.com/', 'link_label' => 'Hinweise zur Sicherung'),
        'updates' => array('title' => 'Updates', 'text' => 'Automatische Updates werden von WordPress installiert. Die manuelle Prüfung aktualisiert den Update-Status dieses Plugins.', 'link' => 'https://wdmin.com/', 'link_label' => 'Versionshinweise ansehen'),
        'logs' => array('title' => 'Aktivitätsprotokoll', 'text' => 'Filtere die Ereignisse nach Administrator, Aktion und Zeitraum. Der CSV-Export übernimmt die aktuellen Filter.', 'link' => 'https://wdmin.com/', 'link_label' => 'Protokoll-Dokumentation'),
        'health' => array('title' => 'Systemdiagnose', 'text' => 'Die Prüfungen lesen den aktuellen Zustand aus und ändern keine Einstellungen oder Dateien.', 'link' => 'https://wdmin.com/', 'link_label' => 'Fehlerbehebung öffnen'),
        'media' => array('title' => 'Mitgliederfotos', 'text' => 'Jedes zugeordnete Foto öffnet direkt das Profil des jeweiligen Mitglieds. Nicht verwendete Dateien werden getrennt angezeigt.', 'link' => 'https://wdmin.com/', 'link_label' => 'Medienhinweise ansehen'),
    );
    if (class_exists('Feuer_Mannschaft_Api')) {
        $settings_help['api'] = array('title' => 'API und Synchronisierung', 'text' => 'API-Schlüssel erlauben Nextcloud, n8n oder einer zweiten Website den Zugriff auf die Profile. Schlüssel nur verschlüsselt weitergeben und nicht mehr benötigte sofort widerrufen.', 'link' => rest_url(Feuer_Mannschaft_Api::REST_NAMESPACE . '/status'), 'link_label' => 'API-Status aufrufen');
    }
    $settings_help = isset($settings_help[$current_tab]) ? $settings_help[$current_tab] : $settings_help['general'];
    $partial_context = get_defined_vars();
    unset($partial_context['this']);
    ?>
    <h1>Mannschaft-Einstellungen</h1>
    <?php settings_errors(Feuer_Mannschaft_Plugin::OPTION_KEY); ?>
    <?php settings_errors('general'); ?>

    <?php if (! empty($notice)) : ?>
        <div class="notice notice-<?php echo esc_attr($notice['type']); ?> is-dismissible">
            <p><?php echo esc_html($notice['message']); ?></p>
        </div>
    <?php endif; ?>

    <nav class="nav-tab-wrapper feuer-mannschaft-admin-tabs" aria-label="Einstellungsbereiche">
        <?php foreach ($tabs as $tab_key => $tab_label) : ?>
            <a class="nav-tab <?php echo $tab_key === $current_tab ? 'nav-tab-active' : ''; ?>" data-admin-tab="<?php echo esc_attr($tab_key); ?>" href="<?php echo esc_url(add_query_arg(array('page' => 'feuer-mannschaft-settings', 'tab' => $tab_key), admin_url('admin.php'))); ?>">
                <?php echo esc_html($tab_label); ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <p class="description feuer-settings-intro">
        <?php echo esc_html($settings_help['text']); ?>
        <a href="<?php echo esc_url($settings_help['link']); ?>"><?php echo esc_html($settings_help['link_label']); ?></a>
    </p>

    <div class="feuer-mannschaft-settings-panel" data-settings-panel>
        <?php if (in_array($current_tab, array('general', 'mentions', 'fields'), true)) : ?>
            <form method="post" action="options.php">
                <?php settings_fields('feuer_mannschaft_settings_group'); ?>
                <input type="hidden" name="feuer_mannschaft_settings_tab" value="<?php echo esc_attr($current_tab); ?>">
                <?php echo $this->render_admin_template('settings/' . $current_tab, $partial_context); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <?php submit_button('Änderungen speichern'); ?>
            </form>
        <?php else : ?>
            <?php echo $this->render_admin_template('settings/' . $current_tab, $partial_context); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <?php endif; ?>
    </div>
</div>
