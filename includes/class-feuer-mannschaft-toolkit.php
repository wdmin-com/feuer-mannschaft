<?php
/**
 * Small helpers that remain from the 2.3.75-2.3.83 toolkit.
 *
 * Everything else that lived here (directory, QR, vCard, roles, visibility,
 * CSV, quality page, image focus, SEO, automation) is implemented by
 * Feuer_Mannschaft_Complete. The old duplicate handlers were removed in 2.7.17
 * so that each feature has exactly one implementation.
 * @package Feuer_Mannschaft
 * @author  Walter Färber <https://wdmin.com>
 */
if (! defined('ABSPATH')) {
    exit;
}

final class Feuer_Mannschaft_Toolkit {
    private static $instance;

    public static function instance() {
        if (! self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function __construct() {
        add_shortcode('feuer_member_breadcrumbs', array($this, 'breadcrumbs_shortcode'));
        add_action('init', array($this, 'schedule_automation'));
    }

    public function breadcrumbs_shortcode() {
        if (! is_singular(Feuer_Mannschaft_Plugin::POST_TYPE)) {
            return '';
        }

        $archive = get_post_type_archive_link(Feuer_Mannschaft_Plugin::POST_TYPE);

        return '<nav class="feuer-breadcrumbs" aria-label="Breadcrumb">'
            . '<a href="' . esc_url(home_url('/')) . '">Start</a> <span aria-hidden="true">›</span> '
            . '<a href="' . esc_url((string) $archive) . '">Mannschaft</a> <span aria-hidden="true">›</span> '
            . '<span aria-current="page">' . esc_html(get_the_title()) . '</span></nav>';
    }

    /** Daily integrity audit and weekly report are handled by Feuer_Mannschaft_Complete. */
    public function schedule_automation() {
        if (! wp_next_scheduled('feuer_mannschaft_daily_audit')) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'feuer_mannschaft_daily_audit');
        }

        if (! wp_next_scheduled('feuer_mannschaft_weekly_report')) {
            wp_schedule_event(time() + DAY_IN_SECONDS, 'weekly', 'feuer_mannschaft_weekly_report');
        }
    }
}
