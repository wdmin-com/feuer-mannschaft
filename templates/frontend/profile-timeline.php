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
<ol class="feuer-mannschaft-profile-timeline" aria-label="Werdegang">
    <?php foreach ($steps as $step) : ?>
        <li class="is-<?php echo esc_attr($step['type']); ?>">
            <span class="feuer-mannschaft-profile-timeline-title"><?php echo esc_html($step['title']); ?></span>
            <?php if ('' !== $step['text']) : ?>
                <span class="feuer-mannschaft-profile-timeline-text"><?php echo esc_html($step['text']); ?></span>
            <?php endif; ?>
            <?php if (! empty($step['items'])) : ?>
                <span class="feuer-mannschaft-detail-tags">
                    <?php foreach ($step['items'] as $item) : ?>
                        <?php $note = '' !== $item['note'] ? ' <span class="feuer-mannschaft-profile-timeline-note">' . esc_html($item['note']) . '</span>' : ''; ?>
                        <?php if ('' !== $item['url']) : ?>
                            <a class="feuer-mannschaft-detail-tag feuer-mannschaft-detail-link" href="<?php echo esc_url($item['url']); ?>"><?php echo esc_html($item['label']) . $note; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
                        <?php else : ?>
                            <span class="feuer-mannschaft-detail-tag"><?php echo esc_html($item['label']) . $note; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </span>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ol>
