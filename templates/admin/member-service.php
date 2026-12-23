<?php
/**
 * Feuer-Mannschaft · Entwickelt von Walter Färber · https://wdmin.com
 *
 * Meta-Box „Dienstgrad, Funktion, Ausbildung und Lehrgang“: Listenfelder, weitere Lehrgänge, Fristen.
 *
 * @package Feuer_Mannschaft
 * @author  Walter Färber <https://wdmin.com>
 */

if (! defined('ABSPATH')) {
    exit;
}

$training_years         = isset($training_years) && is_array($training_years) ? $training_years : array();
$qualification_expiries = isset($qualification_expiries) && is_array($qualification_expiries) ? array_values($qualification_expiries) : array();
if (empty($qualification_expiries)) {
    $qualification_expiries[] = array('title' => '', 'expires_on' => '');
}
?>
<input type="hidden" name="feuer_mannschaft_training_years_submitted" value="1">
<table class="form-table feuer-mannschaft-form-table" role="presentation">
    <tbody>
        <?php foreach ($choice_groups as $group_id => $group) : ?>
            <?php
            $selected_values = isset($group['selected_values']) && is_array($group['selected_values']) ? $group['selected_values'] : array();
            $display_options = isset($group['display_options']) && is_array($group['display_options']) ? $group['display_options'] : array();
            // Eine leere feste Lehrgang-Liste nicht zeigen, sonst steht „Lehrgang“ neben einem gleichnamigen Zusatzfeld doppelt.
            if ('lehrgang_options' === (string) $group_id && empty($display_options)) {
                continue;
            }
            ?>
            <tr>
                <th scope="row">
                    <?php echo esc_html($group['label']); ?>
                    <?php if (! empty($display_options)) : ?>
                        <span class="fm-count" data-fm-count aria-live="polite"><?php echo esc_html((string) count(array_intersect(wp_list_pluck($display_options, 'label'), $selected_values))); ?></span>
                    <?php endif; ?>
                </th>
                <td>
                    <?php if (! empty($display_options)) : ?>
                        <fieldset data-fm-choice-group>
                            <legend class="screen-reader-text"><?php echo esc_html($group['label']); ?></legend>
                            <ul class="feuer-mannschaft-checklist">
                                <?php foreach ($display_options as $index => $option) : ?>
                                    <?php
                                    $field_id     = 'feuer_mannschaft_' . md5($group_id) . '_' . $index;
                                    $option_label = isset($option['label']) ? (string) $option['label'] : '';
                                    $option_url   = isset($option['url']) ? (string) $option['url'] : '';
                                    ?>
                                    <li>
                                        <label for="<?php echo esc_attr($field_id); ?>">
                                            <input
                                                type="checkbox"
                                                id="<?php echo esc_attr($field_id); ?>"
                                                name="<?php echo esc_attr($group['field_name']); ?>"
                                                value="<?php echo esc_attr($option_label); ?>"
                                                <?php if (! empty($group['switch_group'])) : ?>data-switch-exclusive="<?php echo esc_attr($group['switch_group']); ?>"<?php endif; ?>
                                                <?php checked(in_array($option_label, $selected_values, true)); ?>
                                            >
                                            <?php echo esc_html($option_label); ?><?php if (! empty($option['legacy'])) : ?> <em>(gespeichert)</em><?php endif; ?>
                                        </label>
                                        <?php if (! empty($group['has_years'])) : ?>
                                            <?php $year_name = 'feuer_mannschaft_training_years[' . md5($group_id . $option_label) . ']'; ?>
                                            <input type="hidden" name="<?php echo esc_attr($year_name); ?>[title]" value="<?php echo esc_attr($option_label); ?>">
                                            <input type="number" class="fm-training-year" name="<?php echo esc_attr($year_name); ?>[year]" value="<?php echo esc_attr(isset($training_years[$option_label]) ? $training_years[$option_label] : ''); ?>" min="1900" max="<?php echo esc_attr((string) ((int) $current_year + 1)); ?>" step="1" placeholder="Jahr" aria-label="<?php echo esc_attr('Jahr: ' . $option_label); ?>">
                                        <?php endif; ?>
                                        <?php if ($option_url) : ?>
                                            <a href="<?php echo esc_url($option_url); ?>" target="_blank" rel="noopener noreferrer" class="feuer-mannschaft-option-link" aria-label="<?php echo esc_attr('Link zu ' . $option_label . ' öffnen'); ?>"><span class="dashicons dashicons-external" aria-hidden="true"></span></a>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <p class="description">
                                <?php echo ! empty($group['multiple']) ? 'Mehrfachauswahl möglich.' : 'Nur ein Eintrag möglich.'; ?>
                                <?php if (! empty($group['has_years'])) : ?>Das Jahr ist freiwillig. Einträge mit Jahr erscheinen in der Zeitleiste als eigene Stufe.<?php endif; ?>
                                <?php if (! empty($group['multiple']) && count($display_options) > 1) : ?>
                                    <button type="button" class="button-link" data-feuer-check-all>Alle auswählen</button>
                                    |
                                    <button type="button" class="button-link" data-feuer-check-none>Keine</button>
                                <?php endif; ?>
                            </p>
                        </fieldset>
                    <?php else : ?>
                        <p class="description">Noch keine Einträge. <a href="<?php echo esc_url(add_query_arg('tab', 'fields', $settings_url)); ?>">In den Einstellungen anlegen</a></p>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <tr>
            <th scope="row"><label for="feuer_mannschaft_lehrgang_extra">Weitere Lehrgänge</label></th>
            <td>
                <input type="hidden" name="feuer_mannschaft_meta[lehrgang_submitted]" value="1">
                <textarea class="large-text" id="feuer_mannschaft_lehrgang_extra" name="feuer_mannschaft_meta[lehrgang_extra]" rows="3" placeholder="Ein Lehrgang pro Zeile" aria-describedby="feuer_mannschaft_lehrgang_extra_help"></textarea>
                <p class="description" id="feuer_mannschaft_lehrgang_extra_help">Nur für Lehrgänge, die nicht in der Liste stehen. Nach dem Speichern erscheinen sie oben als Eintrag zum An- und Abwählen.</p>
            </td>
        </tr>
        <tr>
            <th scope="row">Befristete Qualifikationen</th>
            <td>
                <fieldset class="feuer-qualification-expiries" data-qualification-expiries>
                    <legend class="screen-reader-text">Befristete Qualifikationen</legend>
                    <input type="hidden" name="feuer_mannschaft_qualification_expiries_submitted" value="1">
                    <div data-expiry-rows>
                        <?php foreach ($qualification_expiries as $index => $qualification) : ?>
                            <div class="feuer-mannschaft-inline-row" data-expiry-row>
                                <input type="text" class="regular-text" name="feuer_mannschaft_qualification_expiries[<?php echo esc_attr((string) $index); ?>][title]" value="<?php echo esc_attr(isset($qualification['title']) ? $qualification['title'] : ''); ?>" placeholder="Qualifikation" aria-label="Qualifikation">
                                <input type="date" name="feuer_mannschaft_qualification_expiries[<?php echo esc_attr((string) $index); ?>][expires_on]" value="<?php echo esc_attr(isset($qualification['expires_on']) ? $qualification['expires_on'] : ''); ?>" aria-label="Gültig bis">
                                <span class="fm-expiry-status" data-expiry-status></span>
                                <button type="button" class="button-link button-link-delete" data-expiry-remove>Entfernen</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <template data-expiry-template>
                        <div class="feuer-mannschaft-inline-row" data-expiry-row>
                            <input type="text" class="regular-text" name="feuer_mannschaft_qualification_expiries[__INDEX__][title]" placeholder="Qualifikation" aria-label="Qualifikation">
                            <input type="date" name="feuer_mannschaft_qualification_expiries[__INDEX__][expires_on]" aria-label="Gültig bis">
                            <span class="fm-expiry-status" data-expiry-status></span>
                            <button type="button" class="button-link button-link-delete" data-expiry-remove>Entfernen</button>
                        </div>
                    </template>
                    <p><button type="button" class="button" data-expiry-add>Qualifikation hinzufügen</button></p>
                    <p class="description">Datum leer lassen, wenn unbefristet. Vor Ablauf erscheint ein Hinweis im Admin (Vorlauf unter Mannschaft › Automatisierung). Ob die Einträge im Profil auf der Website erscheinen, steuert Einstellungen › Profilbild und Galerie.</p>
                </fieldset>
            </td>
        </tr>
    </tbody>
</table>
