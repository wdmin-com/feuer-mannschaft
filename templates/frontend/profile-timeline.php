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

$has_links = false;

$render_tags = static function ($items) use (&$has_links) {
    ?>
    <span class="feuer-mannschaft-detail-tags">
        <?php
        foreach ($items as $item) :
            $note = '' !== $item['note'] ? ' <span class="feuer-mannschaft-profile-timeline-note">' . esc_html($item['note']) . '</span>' : '';
            $text = '<span>' . esc_html($item['label']) . $note . '</span>';
            if ('' !== $item['url']) :
                $has_links = true;
                ?>
                <a class="feuer-mannschaft-detail-tag feuer-mannschaft-detail-link" href="<?php echo esc_url($item['url']); ?>" title="<?php echo esc_attr(sprintf('Mehr erfahren: %s', $item['label'])); ?>"><?php echo $text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
            <?php else : ?>
                <span class="feuer-mannschaft-detail-tag"><?php echo $text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
            <?php endif; ?>
        <?php endforeach; ?>
    </span>
    <?php
};
?>
<ol class="feuer-mannschaft-profile-timeline" aria-label="Werdegang">
    <?php foreach ($steps as $step) : ?>
        <li class="is-<?php echo esc_attr($step['type']); ?>">
            <span class="feuer-mannschaft-profile-timeline-title"><?php echo esc_html($step['title']); ?></span>
            <?php if ('' !== $step['text']) : ?>
                <span class="feuer-mannschaft-profile-timeline-text"><?php echo esc_html($step['text']); ?></span>
            <?php endif; ?>
            <?php
            // „Heute“ zeigt je Art eine Zeile (Funktion, Dienstgrad), alle anderen Punkte eine Gruppe ohne Beschriftung.
            $item_groups = array();
            foreach ($step['items'] as $item) {
                $item_groups[isset($item['kind']) ? $item['kind'] : ''][] = $item;
            }
            foreach ($item_groups as $kind => $group_items) :
                ?>
                <div class="feuer-mannschaft-profile-timeline-group">
                    <?php if ('' !== $kind) : ?>
                        <span class="feuer-mannschaft-profile-timeline-kind"><?php echo esc_html($kind); ?></span>
                    <?php endif; ?>
                    <?php $render_tags($group_items); ?>
                </div>
            <?php endforeach; ?>
            <?php if (! empty($step['stages'])) : ?>
                <ol class="feuer-mannschaft-profile-timeline-stages">
                    <?php foreach ($step['stages'] as $year => $stage_items) : ?>
                        <li>
                            <span class="feuer-mannschaft-profile-timeline-year"><?php echo esc_html((string) $year); ?></span>
                            <?php $render_tags($stage_items); ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ol>
<?php if ($has_links) : ?>
    <p class="feuer-mannschaft-profile-timeline-hint">Begriffe mit Pfeil öffnen eine Erklärung dazu.</p>
<?php endif; ?>
