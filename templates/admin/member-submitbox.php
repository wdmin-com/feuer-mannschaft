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
<div class="misc-pub-section feuer-mannschaft-status-box">
    <a class="button" href="<?php echo esc_url($button_url); ?>"<?php echo false !== strpos((string) $button_url, 'unarchive') ? '' : ' data-feuer-archive-button'; ?>><?php echo esc_html($button_text); ?></a>
    <?php if ($can_remove) : ?>
        <a class="button-link-delete feuer-mannschaft-delete-link" href="<?php echo esc_url($delete_url); ?>" onclick="return confirm('<?php echo esc_js(__('Dieses Profil in den Papierkorb verschieben?', 'feuer-mannschaft')); ?>');"><?php echo esc_html__('In den Papierkorb', 'feuer-mannschaft'); ?></a>
    <?php endif; ?>
    <span class="screen-reader-text"><?php echo esc_html($label); ?></span>
</div>
