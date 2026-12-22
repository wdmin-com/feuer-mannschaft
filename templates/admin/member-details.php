<?php
/**
 * Feuer-Mannschaft · Entwickelt von Walter Färber · https://wdmin.com
 *
 * Meta-Box „Profil“: Name, Adresse, Eintritt, Kategorie und Foto.
 *
 * @package Feuer_Mannschaft
 * @author  Walter Färber <https://wdmin.com>
 */

if (! defined('ABSPATH')) {
    exit;
}

$profile_slug = isset($profile_slug) ? (string) $profile_slug : '';
?>
<input type="hidden" name="feuer_mannschaft_profile" value="1">

<?php
$header_name = trim($meta['first_name'] . ' ' . $meta['last_name']);
$header_bits = array_filter(array((string) $meta['rank'], isset($header_category) ? (string) $header_category : '', $entry_year ? 'seit ' . $entry_year : ''));
?>
<div class="fm-profile-head" data-fm-profile-head data-has-photo="<?php echo ! empty($header_photo) ? '1' : '0'; ?>">
    <div class="fm-profile-avatar" aria-hidden="true">
        <?php if (! empty($header_photo)) : ?>
            <img src="<?php echo esc_url($header_photo); ?>" alt="">
        <?php else : ?>
            <span><?php echo esc_html(isset($header_initials) ? $header_initials : ''); ?></span>
        <?php endif; ?>
    </div>
    <div class="fm-profile-head-main">
        <div class="fm-profile-head-title">
            <span class="fm-profile-head-name" data-fm-head-name><?php echo esc_html('' !== $header_name ? $header_name : 'Neues Profil'); ?></span>
            <span class="fm-dirty" data-fm-dirty hidden>Ungespeicherte Änderungen</span>
        </div>
        <div class="fm-profile-head-meta" data-fm-head-meta><?php echo esc_html(implode(' · ', $header_bits)); ?></div>
        <div class="fm-progress" data-fm-progress>
            <div class="fm-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-label="Profil ausgefüllt" data-fm-progress-bar><span class="fm-progress-fill" data-fm-progress-fill></span></div>
            <span class="fm-progress-label" data-fm-progress-label></span>
        </div>
        <ul class="fm-profile-head-missing" data-fm-progress-missing hidden></ul>
    </div>
</div>

<table class="form-table feuer-mannschaft-form-table" role="presentation">
    <tbody>
        <tr>
            <th scope="row"><label for="feuer_mannschaft_first_name">Name <span class="feuer-mannschaft-required" aria-hidden="true">*</span></label></th>
            <td>
                <div class="feuer-mannschaft-name-fields">
                    <span>
                        <input type="text" class="regular-text" id="feuer_mannschaft_first_name" name="feuer_mannschaft_meta[first_name]" value="<?php echo esc_attr($meta['first_name']); ?>" autocomplete="given-name" aria-required="true">
                        <label for="feuer_mannschaft_first_name" class="description">Vorname</label>
                    </span>
                    <span>
                        <input type="text" class="regular-text" id="feuer_mannschaft_last_name" name="feuer_mannschaft_meta[last_name]" value="<?php echo esc_attr($meta['last_name']); ?>" autocomplete="family-name" aria-required="true">
                        <label for="feuer_mannschaft_last_name" class="description">Nachname</label>
                    </span>
                </div>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="feuer_mannschaft_slug">Profil-URL</label></th>
            <td>
                <span class="feuer-mannschaft-url-base"><?php echo esc_html(trailingslashit(home_url('/mannschaft/'))); ?></span><input type="text" class="regular-text" id="feuer_mannschaft_slug" name="feuer_mannschaft_slug" value="<?php echo esc_attr($profile_slug); ?>" autocomplete="off" aria-describedby="feuer_mannschaft_slug_help">
                <p class="description" id="feuer_mannschaft_slug_help">Wird aus dem Namen erzeugt. Bei einer Änderung wird die alte Adresse weitergeleitet.</p>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="feuer_mannschaft_entry_date">Eintrittsjahr</label></th>
            <td>
                <div class="feuer-mannschaft-years">
                    <input type="number" class="small-text" id="feuer_mannschaft_entry_date" name="feuer_mannschaft_meta[entry_date]" min="1900" max="<?php echo esc_attr($current_year); ?>" step="1" inputmode="numeric" placeholder="<?php echo esc_attr((string) wp_date('Y')); ?>" value="<?php echo esc_attr($entry_year); ?>">
                    <label for="feuer_mannschaft_exit_year">Endjahr<?php if (! empty($exit_year_required)) : ?> <span class="feuer-mannschaft-required" aria-hidden="true">*</span><?php endif; ?></label>
                    <input type="number" class="small-text" id="feuer_mannschaft_exit_year" name="feuer_mannschaft_exit_year" min="1900" max="<?php echo esc_attr($current_year); ?>" step="1" inputmode="numeric" value="<?php echo esc_attr(isset($exit_year) ? $exit_year : ''); ?>" aria-describedby="feuer_mannschaft_exit_year_help"<?php echo ! empty($exit_year_required) ? ' required aria-required="true"' : ''; ?> data-feuer-exit-year>
                </div>
                <p class="description" id="feuer_mannschaft_exit_year_help">Endjahr nur bei ausgeschiedenen Mitgliedern. Pflicht, sobald das Mitglied ausscheidet oder archiviert wird.</p>
                <p class="feuer-mannschaft-field-error" data-feuer-exit-year-error hidden>Bitte das Endjahr eintragen, bevor das Mitglied ausscheidet oder archiviert wird.</p>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="feuer_mannschaft_profile_category">Kategorie <span class="feuer-mannschaft-required" aria-hidden="true">*</span></label></th>
            <td>
                <?php if (empty($choices)) : ?>
                    <p class="description">Noch keine Kategorie freigegeben. Bitte zuerst in den <a href="<?php echo esc_url($settings_url); ?>">Einstellungen</a> auswählen.</p>
                <?php else : ?>
                    <select id="feuer_mannschaft_profile_category" name="feuer_mannschaft_profile_category">
                        <option value="0" <?php selected(0, $category_id); ?>>— Bitte wählen —</option>
                        <?php foreach ($choices as $choice) : ?>
                            <?php
                            $term  = $choice['term'];
                            $depth = (int) $choice['depth'];
                            ?>
                            <option value="<?php echo esc_attr($term->term_id); ?>" <?php selected((int) $term->term_id, $category_id); ?>><?php echo esc_html(str_repeat('— ', $depth) . $term->name); ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="feuer_mannschaft_gallery_upload">Foto</label></th>
            <td><?php $this->render_gallery_meta_box($post); ?></td>
        </tr>
    </tbody>
</table>
