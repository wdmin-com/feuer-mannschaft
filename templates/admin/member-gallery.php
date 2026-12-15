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

$default_image_preview = ! empty($default_image_id)
    ? wp_get_attachment_image($default_image_id, 'thumbnail', false, array('class' => 'feuer-mannschaft-gallery-preview-image'))
    : '';
?>
<div class="feuer-mannschaft-gallery-box">
    <?php if (! empty($gallery)) : ?>
        <ul class="feuer-mannschaft-gallery-grid">
            <?php foreach ($gallery as $attachment_id) : ?>
                <li class="feuer-mannschaft-gallery-item">
                    <?php echo wp_get_attachment_image($attachment_id, 'thumbnail', false, array('class' => 'feuer-mannschaft-gallery-preview-image')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <label><input type="checkbox" name="feuer_mannschaft_remove_gallery[]" value="<?php echo esc_attr($attachment_id); ?>"> Entfernen</label>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php elseif ($default_image_preview) : ?>
        <ul class="feuer-mannschaft-gallery-grid">
            <li class="feuer-mannschaft-gallery-item is-default">
                <?php echo $default_image_preview; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <?php if ($default_image_active) : ?>
                    <label><input type="checkbox" name="feuer_mannschaft_remove_default_image" value="1"> Standardfoto entfernen</label>
                <?php elseif ($default_image_opted_out) : ?>
                    <label><input type="checkbox" name="feuer_mannschaft_restore_default_image" value="1"> Standardfoto wieder verwenden</label>
                <?php endif; ?>
            </li>
        </ul>
    <?php endif; ?>

    <input type="file" id="feuer_mannschaft_gallery_upload" name="feuer_mannschaft_gallery[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
    <p class="description">
        <?php if (empty($gallery) && $default_image_preview) : ?>
            Ohne eigenes Foto wird das Standard-Profilfoto verwendet.
        <?php endif; ?>
        JPG, PNG, GIF oder WEBP. Beim Hochladen wird ein Wasserzeichen mit dem Namen<?php echo ! empty($settings['watermark_text']) ? ' und dem Zusatztext' : ''; ?> eingefügt.
    </p>
</div>
