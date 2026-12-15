<?php
/**
 * Feuer-Mannschaft · Entwickelt von Walter Färber · https://wdmin.com
 *
 * Meta-Box „Kontakt“: nur die in den Einstellungen freigegebenen Felder.
 *
 * @package Feuer_Mannschaft
 * @author  Walter Färber <https://wdmin.com>
 */

if (! defined('ABSPATH')) {
    exit;
}

$enabled_contact_fields = isset($enabled_contact_fields) && is_array($enabled_contact_fields) ? $enabled_contact_fields : array();
$contact_field_values   = isset($contact_field_values) && is_array($contact_field_values) ? $contact_field_values : array();
?>
<p class="description">Nur ausfüllen, wenn die Angaben öffentlich angezeigt werden sollen.</p>
<table class="form-table feuer-mannschaft-form-table" role="presentation">
    <tbody>
        <?php foreach ($enabled_contact_fields as $field_key => $field_definition) : ?>
            <?php
            $field_label       = isset($field_definition['label']) ? (string) $field_definition['label'] : $field_key;
            $field_description = isset($field_definition['description']) ? (string) $field_definition['description'] : '';
            $field_placeholder = isset($field_definition['placeholder']) ? (string) $field_definition['placeholder'] : '';
            $field_value       = isset($contact_field_values[$field_key]) ? $contact_field_values[$field_key] : '';
            $field_id          = 'feuer_mannschaft_contact_' . $field_key;
            ?>
            <tr>
                <th scope="row"><label for="<?php echo esc_attr('link' === $field_key ? $field_id . '_label' : $field_id); ?>"><?php echo esc_html($field_label); ?></label></th>
                <td>
                    <?php if ('link' === $field_key) : ?>
                        <?php
                        $link_value = is_array($field_value) ? $field_value : array();
                        ?>
                        <div class="feuer-mannschaft-inline-row">
                            <input type="text" class="regular-text" id="<?php echo esc_attr($field_id); ?>_label" name="feuer_mannschaft_meta[contact_fields][<?php echo esc_attr($field_key); ?>][label]" value="<?php echo esc_attr(isset($link_value['label']) ? (string) $link_value['label'] : ''); ?>" placeholder="<?php echo esc_attr($field_placeholder ? $field_placeholder : 'Linktext'); ?>" aria-label="Linktext">
                            <input type="url" class="regular-text" id="<?php echo esc_attr($field_id); ?>_url" name="feuer_mannschaft_meta[contact_fields][<?php echo esc_attr($field_key); ?>][url]" value="<?php echo esc_attr(isset($link_value['url']) ? (string) $link_value['url'] : ''); ?>" placeholder="<?php echo esc_attr(isset($field_definition['url_placeholder']) ? $field_definition['url_placeholder'] : 'https://example.de/'); ?>" aria-label="Adresse">
                        </div>
                    <?php else : ?>
                        <input type="<?php echo 'email' === $field_key ? 'email' : 'text'; ?>" class="regular-text" id="<?php echo esc_attr($field_id); ?>" name="feuer_mannschaft_meta[contact_fields][<?php echo esc_attr($field_key); ?>]" value="<?php echo esc_attr(is_array($field_value) ? '' : (string) $field_value); ?>" placeholder="<?php echo esc_attr($field_placeholder); ?>">
                    <?php endif; ?>
                    <?php if ($field_description) : ?>
                        <p class="description"><?php echo esc_html($field_description); ?></p>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
