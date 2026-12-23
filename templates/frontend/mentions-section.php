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

$heading_id    = 'feuer-mannschaft-mentions-' . absint($member_id);
$visible_limit = 6;
$groups        = array_filter(array(array_slice($items, 0, $visible_limit), array_slice($items, $visible_limit)));
?>
<section class="feuer-mannschaft-mentions-section mb-4" aria-labelledby="<?php echo esc_attr($heading_id); ?>">
    <h2 class="feuer-mannschaft-mentions-title" id="<?php echo esc_attr($heading_id); ?>"><?php echo esc_html('' !== $member_name ? sprintf('%s auf unserer Website', $member_name) : 'Auf unserer Website'); ?></h2>
    <p class="feuer-mannschaft-mentions-intro"><?php echo esc_html(1 === (int) $count ? 'In diesem Eintrag wird das Mitglied erwähnt:' : sprintf('In diesen %d Einträgen wird das Mitglied erwähnt:', (int) $count)); ?></p>

    <?php foreach (array_values($groups) as $group_index => $group) : ?>
        <?php if ($group_index > 0) : ?>
            <details class="feuer-mannschaft-mentions-more">
                <summary><?php echo esc_html(sprintf('Weitere anzeigen (%d)', count($group))); ?></summary>
        <?php endif; ?>
        <ul class="feuer-mannschaft-mentions-list">
            <?php foreach ($group as $item) : ?>
                <li class="feuer-mannschaft-mention-item">
                    <a href="<?php echo esc_url($item['url']); ?>" class="feuer-mannschaft-mention-link">
                        <?php if ('' !== $item['thumbnail']) : ?>
                            <span class="feuer-mannschaft-mention-image"><?php echo $item['thumbnail']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                        <?php endif; ?>
                        <span class="feuer-mannschaft-mention-body">
                            <span class="feuer-mannschaft-mention-meta"><?php echo esc_html($item['post_type_label'] . ' vom ' . $item['date']); ?></span>
                            <span class="feuer-mannschaft-mention-heading"><?php echo esc_html(html_entity_decode($item['title'], ENT_QUOTES, 'UTF-8')); ?></span>
                            <?php if ('' !== $item['excerpt']) : ?>
                                <span class="feuer-mannschaft-mention-excerpt"><?php echo esc_html($item['excerpt']); ?></span>
                            <?php endif; ?>
                            <span class="feuer-mannschaft-mention-action"><?php echo esc_html($item['post_type_label'] . ' öffnen'); ?></span>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if ($group_index > 0) : ?>
            </details>
        <?php endif; ?>
    <?php endforeach; ?>
</section>
