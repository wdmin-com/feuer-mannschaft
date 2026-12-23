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
                        <span class="feuer-mannschaft-mention-image" aria-hidden="true">
                            <?php if ('' !== $item['thumbnail']) : ?>
                                <?php echo $item['thumbnail']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            <?php else : ?>
                                <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M6 3h8l4 4v14H6zM14 3v4h4M9 12h6M9 16h6"/></svg>
                            <?php endif; ?>
                        </span>
                        <span class="feuer-mannschaft-mention-body">
                            <span class="feuer-mannschaft-mention-heading"><?php echo esc_html(html_entity_decode($item['title'], ENT_QUOTES, 'UTF-8')); ?></span>
                            <span class="feuer-mannschaft-mention-meta"><?php echo esc_html($item['section'] . ' · ' . $item['date']); ?></span>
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
