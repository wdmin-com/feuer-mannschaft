<?php
/**
 * Settings page, field options, contact fields, logs and health checks.
 *
 * Part of Feuer_Mannschaft_Plugin (split from the former single class file in 2.7.17).
 * Methods keep their original visibility; constants and properties stay in the class.
 * @package Feuer_Mannschaft
 * @author  Walter Färber <https://wdmin.com>
 */

if (! defined('ABSPATH')) {
    exit;
}

trait Feuer_Mannschaft_Plugin_Settings {

    public function register_settings() {
        register_setting(
            'feuer_mannschaft_settings_group',
            self::OPTION_KEY,
            array($this, 'sanitize_settings')
        );
    }


    public function sanitize_settings($input) {
        $defaults = $this->get_default_settings();
        $input    = is_array($input) ? $input : array();
        $previous = $this->get_settings();
        $active_tab = isset($_POST['feuer_mannschaft_settings_tab']) ? sanitize_key(wp_unslash($_POST['feuer_mannschaft_settings_tab'])) : 'general';

        $archive_display = isset($input['archive_display']) ? sanitize_key($input['archive_display']) : $defaults['archive_display'];
        if (! in_array($archive_display, array('cards', 'modal', 'list'), true)) {
            $archive_display = $defaults['archive_display'];
        }

        $archive_template = $this->sanitize_template_slug(
            'archive',
            isset($input['archive_template']) ? wp_unslash($input['archive_template']) : '',
            $this->map_legacy_display_to_template($archive_display)
        );

        $single_template = $this->sanitize_template_slug(
            'single',
            isset($input['single_template']) ? wp_unslash($input['single_template']) : '',
            $defaults['single_template']
        );

        $sanitized = $previous;

        if ('general' === $active_tab) {
            $sanitized['watermark_text']      = isset($input['watermark_text']) ? sanitize_text_field(wp_unslash($input['watermark_text'])) : '';
            $name_display_format = isset($input['name_display_format']) ? sanitize_key(wp_unslash($input['name_display_format'])) : $defaults['name_display_format'];
            $sanitized['name_display_format'] = in_array($name_display_format, array('full', 'initial'), true) ? $name_display_format : $defaults['name_display_format'];
            $sanitized['allowed_categories']  = $this->sanitize_allowed_category_ids(isset($input['allowed_categories']) ? (array) $input['allowed_categories'] : array());
            $sanitized['archive_display']     = isset($previous['archive_display']) ? $previous['archive_display'] : $archive_display;
            $sanitized['archive_template']    = isset($input['archive_template']) ? $archive_template : $previous['archive_template'];
            $sanitized['single_template']     = isset($input['single_template']) ? $single_template : $previous['single_template'];
            $sanitized['single_navigation_enabled'] = empty($input['single_navigation_enabled']) ? 0 : 1;
            $sanitized['default_profile_image_id'] = $this->sanitize_attachment_image_id(isset($input['default_profile_image_id']) ? wp_unslash($input['default_profile_image_id']) : 0);
            $sanitized['card_image_width']    = $this->clamp_int(isset($input['card_image_width']) ? $input['card_image_width'] : $defaults['card_image_width'], 180, 1400);
            $sanitized['card_image_height']   = $this->clamp_int(isset($input['card_image_height']) ? $input['card_image_height'] : $defaults['card_image_height'], 180, 1600);
            $sanitized['card_grayscale_strength'] = $this->clamp_int(isset($input['card_grayscale_strength']) ? $input['card_grayscale_strength'] : $defaults['card_grayscale_strength'], 0, 100);
            $sanitized['card_preset'] = in_array(isset($input['card_preset']) ? sanitize_key($input['card_preset']) : '', array('classic', 'minimal', 'dark', 'official', 'portrait-light', 'compact-horizontal', 'editorial'), true) ? sanitize_key($input['card_preset']) : $defaults['card_preset'];
            $sanitized['card_gradient_enabled'] = empty($input['card_gradient_enabled']) ? 0 : 1;
            $sanitized['card_overlay_enabled'] = empty($input['card_overlay_enabled']) ? 0 : 1;
            $sanitized['card_overlay_opacity'] = $this->clamp_int(isset($input['card_overlay_opacity']) ? $input['card_overlay_opacity'] : $defaults['card_overlay_opacity'], 0, 100);
            $sanitized['card_radius'] = $this->clamp_int(isset($input['card_radius']) ? $input['card_radius'] : 12, 0, 40);
            $sanitized['card_name_size'] = $this->clamp_int(isset($input['card_name_size']) ? $input['card_name_size'] : $defaults['card_name_size'], 16, 42);
            $sanitized['card_text_position'] = in_array(isset($input['card_text_position']) ? sanitize_key($input['card_text_position']) : '', array('top', 'center', 'bottom'), true) ? sanitize_key($input['card_text_position']) : 'bottom';
            $sanitized['card_show_rank'] = empty($input['card_show_rank']) ? 0 : 1;
            $sanitized['card_show_function'] = empty($input['card_show_function']) ? 0 : 1;
            $sanitized['excluded_title_color'] = $this->sanitize_setting_color(isset($input['excluded_title_color']) ? wp_unslash($input['excluded_title_color']) : $defaults['excluded_title_color'], $defaults['excluded_title_color']);
            $sanitized['enable_cache_purge'] = empty($input['enable_cache_purge']) ? 0 : 1;
            $sanitized['single_image_height'] = $this->clamp_int(isset($input['single_image_height']) ? $input['single_image_height'] : $defaults['single_image_height'], 240, 2000);
            $sanitized['slider_autoplay']     = $this->clamp_int(isset($input['slider_autoplay']) ? $input['slider_autoplay'] : $defaults['slider_autoplay'], 0, 30000);
            $sanitized['enable_gallery']      = empty($input['enable_gallery']) ? 0 : 1;
            $sanitized['single_show_qualifications'] = empty($input['single_show_qualifications']) ? 0 : 1;
        } elseif ('mentions' === $active_tab) {
            $sanitized['enable_mentions']    = empty($input['enable_mentions']) ? 0 : 1;
            $sanitized['mention_post_types'] = $this->sanitize_setting_post_types(isset($input['mention_post_types']) ? (array) wp_unslash($input['mention_post_types']) : $defaults['mention_post_types']);
        } elseif ('fields' === $active_tab) {
            $sanitized = $this->sanitize_field_settings($input, $previous, $sanitized, $defaults);
        } elseif ('updates' === $active_tab) {
            $sanitized['enable_automatic_updates'] = empty($input['enable_automatic_updates']) ? 0 : 1;
        }

        if (
            'general' === $active_tab
            && (int) $this->sanitize_attachment_image_id(isset($previous['default_profile_image_id']) ? $previous['default_profile_image_id'] : 0)
                !== (int) $this->sanitize_attachment_image_id(isset($sanitized['default_profile_image_id']) ? $sanitized['default_profile_image_id'] : 0)
        ) {
            $this->sync_default_profile_image_assignments(
                (int) $this->sanitize_attachment_image_id(isset($previous['default_profile_image_id']) ? $previous['default_profile_image_id'] : 0),
                (int) $this->sanitize_attachment_image_id(isset($sanitized['default_profile_image_id']) ? $sanitized['default_profile_image_id'] : 0)
            );
        }

        $changes = $this->build_settings_log_changes($previous, $sanitized);
        if (! empty($changes)) {
            $this->logger->log(
                'settings_updated',
                'settings',
                0,
                'Mannschaft-Einstellungen',
                $changes
            );

        }

        return $sanitized;
    }


    /**
     * Purge rendered lists after WordPress has saved the new settings value.
     * Running this from sanitize_settings() purges caches before update_option()
     * commits the value, which can leave a freshly rebuilt page with old markup.
     *
     * @param string $option    Updated option name.
     * @param mixed  $old_value Previous option value.
     * @param mixed  $value     New option value.
     */
    public function maybe_purge_settings_cache($option, $old_value, $value) {
        if (self::OPTION_KEY !== $option || ! is_array($old_value) || ! is_array($value)) {
            return;
        }

        $visual_settings = array(
            'archive_template',
            'single_template',
            'single_navigation_enabled',
            'name_display_format',
            'card_image_width',
            'card_image_height',
            'card_grayscale_strength',
            'card_preset',
            'card_overlay_enabled',
            'card_gradient_enabled',
            'card_overlay_opacity',
            'card_radius',
            'card_name_size',
            'card_text_position',
            'card_show_rank',
            'card_show_function',
            'single_image_height',
            'slider_autoplay',
            'enable_gallery',
            'single_show_qualifications',
        );

        foreach ($visual_settings as $key) {
            $old_setting = isset($old_value[$key]) ? $old_value[$key] : null;
            $new_setting = isset($value[$key]) ? $value[$key] : null;

            if ($old_setting !== $new_setting) {
                if (
                    $this->is_cache_purge_enabled_in_settings($old_value)
                    || $this->is_cache_purge_enabled_in_settings($value)
                ) {
                    $this->purge_plugin_cache('settings_updated', array(), array(), array(), true);
                }

                return;
            }
        }
    }


    public function are_automatic_updates_enabled() {
        $settings = $this->get_settings();

        return ! empty($settings['enable_automatic_updates']);
    }


    public function render_settings_page() {
        if (! current_user_can('manage_options')) {
            return;
        }

        $settings          = $this->get_settings();
        $choices           = $this->get_category_choices();
        $allowed           = $this->get_allowed_category_ids();
        $archive_templates = $this->get_template_choices('archive');
        $single_templates  = $this->get_template_choices('single');
        $current_tab       = $this->get_settings_tab();
        $tabs              = $this->get_settings_tabs();
        $notice            = $this->get_settings_notice();
        $update_status     = feuer_mannschaft_updater()->get_update_status(false);
        $public_post_types = $this->get_public_post_type_choices();
        $acf_available     = function_exists('acf_add_local_field_group');
        $archives          = $this->backup_manager->get_archives();
        $auto_backup       = 'archives' === $current_tab ? $this->backup_manager->get_auto_backup_overview() : array();
        $preview_archive   = 'archives' === $current_tab && isset($_GET['preview_archive'])
            ? $this->backup_manager->preview_archive(sanitize_file_name(wp_unslash($_GET['preview_archive'])))
            : array();
        $selected_log_user = isset($_GET['log_user']) ? absint(wp_unslash($_GET['log_user'])) : 0;
        $selected_log_action = isset($_GET['log_action']) ? sanitize_key(wp_unslash($_GET['log_action'])) : '';
        $log_date_from = isset($_GET['log_date_from']) ? sanitize_text_field(wp_unslash($_GET['log_date_from'])) : '';
        $log_date_to = isset($_GET['log_date_to']) ? sanitize_text_field(wp_unslash($_GET['log_date_to'])) : '';
        $log_page           = isset($_GET['log_page']) ? max(1, absint(wp_unslash($_GET['log_page']))) : 1;
        $log_page_size      = 50;
        $log_total           = 'logs' === $current_tab
            ? $this->logger->count_logs(array('user_id' => $selected_log_user, 'action' => $selected_log_action, 'date_from' => $log_date_from, 'date_to' => $log_date_to))
            : 0;
        if ('logs' === $current_tab) {
            $log_page = min($log_page, max(1, (int) ceil($log_total / $log_page_size)));
        }
        $logs                = 'logs' === $current_tab
            ? $this->logger->get_logs(
                array(
                    'user_id' => $selected_log_user,
                    'action'  => $selected_log_action,
                    'date_from' => $log_date_from,
                    'date_to' => $log_date_to,
                    'limit'   => $log_page_size,
                    'offset'  => ($log_page - 1) * $log_page_size,
                )
            )
            : array();
        $log_users         = $this->logger->get_user_choices();
        $log_actions       = $this->logger->get_action_choices();
        $logger            = $this->logger;
        $pending_field_replacements = $this->get_pending_field_replacements();
        $contact_field_definitions = $this->get_contact_field_definitions();
        $contact_field_settings    = $this->get_contact_field_settings($settings);
        $health_checks = 'health' === $current_tab ? $this->get_health_checks() : array();
        $member_media = 'media' === $current_tab ? $this->get_member_media_items() : array();
        $orphan_media = 'media' === $current_tab ? $this->get_orphan_member_media() : array();

        if ('fields' === $current_tab && ! empty($pending_field_replacements['requested_settings']) && is_array($pending_field_replacements['requested_settings'])) {
            $settings = wp_parse_args($pending_field_replacements['requested_settings'], $settings);
        }

        $field_groups = $this->get_field_option_groups($settings);

        echo $this->render_admin_template(
            'settings-page',
            array(
                'settings'          => $settings,
                'choices'           => $choices,
                'allowed'           => $allowed,
                'archive_templates' => $archive_templates,
                'single_templates'  => $single_templates,
                'current_tab'       => $current_tab,
                'tabs'              => $tabs,
                'notice'            => $notice,
                'update_status'     => $update_status,
                'public_post_types' => $public_post_types,
                'acf_available'     => $acf_available,
                'archives'          => $archives,
                'preview_archive'   => $preview_archive,
                'auto_backup'       => $auto_backup,
                'selected_log_user' => $selected_log_user,
                'logs'              => $logs,
                'log_page'          => $log_page,
                'log_page_size'     => $log_page_size,
                'log_total'         => $log_total,
                'log_users'         => $log_users,
                'log_actions'       => $log_actions,
                'selected_log_action' => $selected_log_action,
                'log_date_from'     => $log_date_from,
                'log_date_to'       => $log_date_to,
                'log_retention_days' => isset($settings['log_retention_days']) ? absint($settings['log_retention_days']) : 0,
                'logger'            => $logger,
                'field_groups'      => $field_groups,
                'contact_field_definitions' => $contact_field_definitions,
                'contact_field_settings'    => $contact_field_settings,
                'pending_field_replacements' => $pending_field_replacements,
                'health_checks' => $health_checks,
                'member_media'  => $member_media,
                'orphan_media'  => $orphan_media,
            )
        ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }


    private function get_health_checks() {
        global $wpdb;

        $upload_dir = wp_upload_dir();
        $backup_dir = ! empty($upload_dir['basedir'])
            ? trailingslashit($upload_dir['basedir']) . self::BACKUP_UPLOAD_SUBDIR
            : '';
        $table_name = $wpdb->prefix . Feuer_Mannschaft_Logger::TABLE_SUFFIX;
        $table_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table_name))) === $table_name;
        $old_profiles = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID WHERE p.post_type = %s AND pm.meta_key = %s AND pm.meta_value = %s",
                'post',
                self::PROFILE_META,
                '1'
            )
        );

        return array(
            array('label' => 'PHP', 'ok' => version_compare(PHP_VERSION, '8.1', '>='), 'message' => PHP_VERSION),
            array('label' => 'WordPress', 'ok' => version_compare(get_bloginfo('version'), '6.0', '>='), 'message' => get_bloginfo('version')),
            array('label' => 'Uploads', 'ok' => ! empty($upload_dir['basedir']) && is_writable($upload_dir['basedir']), 'message' => ! empty($upload_dir['basedir']) ? $upload_dir['basedir'] : 'Pfad nicht verfügbar'),
            array('label' => 'Backup-Speicher', 'ok' => '' !== $backup_dir && is_dir($backup_dir) && is_writable($backup_dir), 'message' => '' !== $backup_dir ? $backup_dir : 'Pfad nicht verfügbar'),
            array('label' => 'Aktivitätsprotokoll', 'ok' => $table_exists, 'message' => $table_exists ? 'Datenbanktabelle vorhanden' : 'Datenbanktabelle fehlt'),
            array('label' => 'Profilmigration', 'ok' => 0 === $old_profiles, 'message' => 0 === $old_profiles ? 'Alle markierten Profile verwenden den eigenen Inhaltstyp' : sprintf('%d Profile warten noch auf Migration', $old_profiles)),
        );

    }


    private function get_orphan_member_media() {
        $member_ids = get_posts(
            array(
                'post_type'      => self::POST_TYPE,
                'post_status'    => array('publish', 'private', 'draft', 'pending', 'future', 'trash', 'feuer_archived'),
                'posts_per_page' => -1,
                'fields'         => 'ids',
                'meta_query'     => array(array('key' => self::PROFILE_META, 'value' => '1')),
            )
        );
        $used_ids      = array();

        foreach ($member_ids as $member_id) {
            $used_ids = array_merge($used_ids, $this->get_member_gallery($member_id));
            $thumbnail_id = get_post_thumbnail_id($member_id);
            if ($thumbnail_id) {
                $used_ids[] = (int) $thumbnail_id;
            }
        }

        $used_ids = array_fill_keys(array_map('absint', $used_ids), true);
        $attachments = get_posts(
            array(
                'post_type'      => 'attachment',
                'post_status'    => 'inherit',
                'posts_per_page' => 500,
                'orderby'        => 'ID',
                'order'          => 'DESC',
                'meta_query'     => array(array('key' => '_wp_attached_file', 'value' => self::MEMBER_UPLOAD_SUBDIR . '/', 'compare' => 'LIKE')),
            )
        );
        $orphans = array();

        foreach ($attachments as $attachment) {
            if (isset($used_ids[$attachment->ID])) {
                continue;
            }

            if ($this->is_attachment_referenced_elsewhere($attachment)) {
                continue;
            }

            $orphans[] = $attachment;
        }

        return $orphans;
    }


    private function get_member_media_items() {
        $member_ids = get_posts(
            array(
                'post_type'      => self::POST_TYPE,
                'post_status'    => array('publish', 'private', 'draft', 'pending', 'future', 'feuer_archived'),
                'posts_per_page' => -1,
                'orderby'        => 'title',
                'order'          => 'ASC',
                'fields'         => 'ids',
                'meta_query'     => array(array('key' => self::PROFILE_META, 'value' => '1')),
            )
        );
        $default_image_id = $this->get_default_profile_image_id();
        $items = array();

        foreach ($member_ids as $member_id) {
            $member_id = absint($member_id);
            $attachment_ids = array_merge(
                $this->get_member_gallery($member_id),
                array(get_post_thumbnail_id($member_id))
            );
            $attachment_ids = array_values(array_unique(array_filter(array_map('absint', $attachment_ids))));
            $profile = get_post($member_id);

            if (! $profile instanceof WP_Post) {
                continue;
            }

            $member_name = $this->get_member_display_name($member_id);
            $edit_url = get_edit_post_link($member_id, 'raw');

            foreach ($attachment_ids as $attachment_id) {
                if ($default_image_id && $attachment_id === $default_image_id) {
                    continue;
                }
                if (! wp_attachment_is_image($attachment_id)) {
                    continue;
                }

                $attachment = get_post($attachment_id);
                if (! $attachment instanceof WP_Post) {
                    continue;
                }

                $items[] = array(
                    'attachment_id' => $attachment_id,
                    'attachment_title' => get_the_title($attachment_id),
                    'member_id' => $member_id,
                    'member_name' => $member_name,
                    'edit_url' => $edit_url,
                );
            }
        }

        return $items;
    }


    private function is_attachment_referenced_elsewhere($attachment) {
        global $wpdb;

        $thumbnail_reference = get_posts(
            array(
                'post_type'      => 'any',
                'post_status'    => 'any',
                'posts_per_page' => 1,
                'fields'         => 'ids',
                'meta_query'     => array(array('key' => '_thumbnail_id', 'value' => (int) $attachment->ID)),
            )
        );

        if (! empty($thumbnail_reference) || ($attachment->post_parent && self::POST_TYPE !== get_post_type($attachment->post_parent))) {
            return true;
        }

        $url = wp_get_attachment_url($attachment->ID);
        if (! $url) {
            return false;
        }

        $image_class = '%wp-image-' . absint($attachment->ID) . '%';
        $url_pattern = '%' . $wpdb->esc_like($url) . '%';
        $reference = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts} WHERE ID <> %d AND post_type NOT IN ('attachment', 'revision') AND post_status NOT IN ('trash', 'auto-draft') AND (post_content LIKE %s OR post_content LIKE %s) LIMIT 1",
                (int) $attachment->ID,
                $image_class,
                $url_pattern
            )
        );

        return (bool) $reference;
    }


    public function handle_cleanup_orphan_media_request() {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('Sie haben keine Berechtigung für diese Aktion.', 'feuer-mannschaft'));
        }

        $attachment_id = isset($_GET['attachment']) ? absint(wp_unslash($_GET['attachment'])) : 0;
        check_admin_referer('feuer_mannschaft_cleanup_orphan_media_' . $attachment_id);
        $attachment = get_post($attachment_id);

        $orphan_ids = array_map('absint', wp_list_pluck($this->get_orphan_member_media(), 'ID'));
        if (! $attachment instanceof WP_Post || 'attachment' !== $attachment->post_type || ! in_array($attachment_id, $orphan_ids, true)) {
            wp_die(esc_html__('Das Medium wird noch verwendet oder wurde nicht gefunden.', 'feuer-mannschaft'));
        }

        wp_delete_attachment($attachment_id, true);
        wp_safe_redirect(admin_url('admin.php?page=feuer-mannschaft-settings&tab=media'));
        exit;
    }


    public function schedule_log_pruning() {
        if (! wp_next_scheduled('feuer_mannschaft_prune_logs')) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'feuer_mannschaft_prune_logs');
        }
    }


    public function prune_logs() {
        $settings = $this->get_settings();
        $this->logger->prune_logs(isset($settings['log_retention_days']) ? absint($settings['log_retention_days']) : 0);
    }


    public function handle_save_log_retention() {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('Sie haben keine Berechtigung für diese Aktion.', 'feuer-mannschaft'));
        }
        check_admin_referer('feuer_mannschaft_save_log_retention');

        $allowed = array(0, 90, 180, 365, 730);
        $days = isset($_POST['log_retention_days']) ? absint(wp_unslash($_POST['log_retention_days'])) : 365;
        if (! in_array($days, $allowed, true)) {
            $days = 365;
        }

        $settings = get_option(self::OPTION_KEY, array());
        $settings = is_array($settings) ? $settings : array();
        $settings['log_retention_days'] = $days;
        update_option(self::OPTION_KEY, $settings, false);

        wp_safe_redirect(admin_url('admin.php?page=feuer-mannschaft-settings&tab=logs&feuer_mannschaft_settings_notice=log_retention_saved'));
        exit;
    }


    public function handle_export_logs_request() {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('Sie haben keine Berechtigung für diese Aktion.', 'feuer-mannschaft'));
        }
        check_admin_referer('feuer_mannschaft_export_logs');

        $filters = array(
            'user_id'  => isset($_GET['log_user']) ? absint(wp_unslash($_GET['log_user'])) : 0,
            'action'   => isset($_GET['log_action']) ? sanitize_key(wp_unslash($_GET['log_action'])) : '',
            'date_from' => isset($_GET['log_date_from']) ? sanitize_text_field(wp_unslash($_GET['log_date_from'])) : '',
            'date_to'  => isset($_GET['log_date_to']) ? sanitize_text_field(wp_unslash($_GET['log_date_to'])) : '',
            'limit'    => 10000,
        );
        $logs = $this->logger->get_logs($filters);

        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="feuer-mannschaft-log.csv"');
        $output = fopen('php://output', 'w');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, array('Zeitpunkt (UTC)', 'Benutzer', 'Aktion', 'Objekttyp', 'Objekt-ID', 'Objekt', 'Details'), ';', '"', '\\');

        foreach ($logs as $log) {
            $user = $log->user_id ? get_user_by('id', (int) $log->user_id) : null;
            fputcsv(
                $output,
                array($log->created_at, $user ? $user->display_name : 'System', $this->logger->get_action_label($log->action), $log->entity_type, (int) $log->entity_id, $log->entity_label, $this->logger->format_details_for_display($log->details_array)),
                ';',
                '"',
                '\\'
            );
        }

        fclose($output);
        exit;
    }


    public function handle_update_check_request() {
        if (! current_user_can('update_plugins')) {
            wp_die('Sie haben keine Berechtigung für diese Aktion.');
        }

        check_admin_referer('feuer_mannschaft_check_updates');

        $status = feuer_mannschaft_updater()->get_update_status(true);
        $notice = 'update_check_failed';
        $message = 'Die Update-Prüfung konnte nicht abgeschlossen werden.';

        if (! empty($status['metadata']) && ! empty($status['remote_version'])) {
            if (! empty($status['has_update'])) {
                $notice = 'update_check_available';
                $message = sprintf(
                    'Version %1$s ist verfügbar. Installiert ist aktuell %2$s.',
                    $status['remote_version'],
                    $status['installed_version']
                );
            } else {
                $notice = 'update_check_current';
                $message = sprintf(
                    'Mannschaft ist aktuell. Installierte Version: %s.',
                    $status['installed_version']
                );
            }
        } elseif (! empty($status['metadata_error'])) {
            $message = sprintf(
                'Die Update-Prüfung konnte nicht abgeschlossen werden: %s',
                $status['metadata_error']
            );
        }

        wp_safe_redirect(
            add_query_arg(
                array(
                    'page' => 'feuer-mannschaft-settings',
                    'tab' => 'updates',
                    'feuer_mannschaft_settings_notice' => $notice,
                    'feuer_mannschaft_settings_message' => rawurlencode($message),
                ),
                admin_url('admin.php')
            )
        );
        exit;
    }


    private function get_settings_tabs() {
        return array(
            'general'  => 'Allgemein',
            'mentions' => 'Erwähnungen',
            'fields'   => 'Listenfelder',
            'archives' => 'Archive',
            'updates'  => 'Updates',
            'logs'     => 'Logs',
            'health'   => 'Diagnose',
            'media'    => 'Mediathek',
        );
    }

    private function get_settings_tab() {
        $tab  = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'general';
        $tabs = $this->get_settings_tabs();

        return isset($tabs[$tab]) ? $tab : 'general';
    }


    private function get_settings_notice() {
        if (! isset($_GET['feuer_mannschaft_settings_notice'])) {
            return array();
        }

        $notice  = sanitize_key(wp_unslash($_GET['feuer_mannschaft_settings_notice']));
        $message = isset($_GET['feuer_mannschaft_settings_message']) ? sanitize_text_field(rawurldecode(wp_unslash($_GET['feuer_mannschaft_settings_message']))) : '';
        $map     = array(
            'backup_created'          => array('type' => 'success', 'message' => 'Archiv wurde erstellt.'),
            'backup_deleted'          => array('type' => 'success', 'message' => 'Archiv wurde gelöscht.'),
            'backup_uploaded'         => array('type' => 'success', 'message' => 'Archiv wurde hochgeladen.'),
            'backup_restored'         => array('type' => 'success', 'message' => 'Archiv wurde wiederhergestellt.'),
            'backup_restored_members' => array('type' => 'success', 'message' => $message ? $message : 'Die ausgewählten Profile wurden wiederhergestellt.'),
            'auto_backup_saved'       => array('type' => 'success', 'message' => 'Einstellungen der automatischen Sicherung wurden gespeichert.'),
            'backup_restored_partial' => array('type' => 'warning', 'message' => $message ? $message : 'Das Archiv wurde nur teilweise wiederhergestellt. Bitte prüfen Sie das Protokoll.'),
            'backup_missing'          => array('type' => 'error', 'message' => 'Das gewählte Archiv wurde nicht gefunden.'),
            'backup_upload_missing'   => array('type' => 'error', 'message' => 'Bitte zuerst eine ZIP-Datei auswählen.'),
            'backup_upload_invalid'   => array('type' => 'error', 'message' => 'Es werden nur gültige ZIP-Archive unterstützt.'),
            'backup_upload_too_large' => array('type' => 'error', 'message' => 'Das Archiv ist zu groß.'),
            'backup_upload_failed'    => array('type' => 'error', 'message' => 'Das Archiv konnte nicht hochgeladen werden.'),
            'backup_failed'           => array('type' => 'error', 'message' => $message ? $message : 'Die Archiv-Aktion konnte nicht abgeschlossen werden.'),
            'log_retention_saved'     => array('type' => 'success', 'message' => 'Protokoll-Aufbewahrung wurde gespeichert.'),
            'update_check_available'  => array('type' => 'success', 'message' => $message ? $message : 'Eine neue Plugin-Version ist verfügbar.'),
            'update_check_current'    => array('type' => 'success', 'message' => $message ? $message : 'Das Plugin ist aktuell.'),
            'update_check_failed'     => array('type' => 'error', 'message' => $message ? $message : 'Die Update-Prüfung konnte nicht abgeschlossen werden.'),
        );

        return isset($map[$notice]) ? $map[$notice] : array();
    }

    private function get_public_post_type_choices() {
        $objects = get_post_types(
            array(
                'public' => true,
            ),
            'objects'
        );

        $choices = array();

        foreach ($objects as $post_type => $object) {
            if ('attachment' === $post_type) {
                continue;
            }

            $choices[$post_type] = ! empty($object->labels->singular_name)
                ? $object->labels->singular_name
                : $post_type;
        }

        asort($choices, SORT_NATURAL | SORT_FLAG_CASE);

        return $choices;
    }


    private function get_default_field_option_values() {
        return array(
            'rank_options' => array(
                array('label' => 'Feuerwehrmannanwärter', 'url' => ''),
                array('label' => 'Feuerwehrfrauanwärterin', 'url' => ''),
                array('label' => 'Feuerwehrmann', 'url' => ''),
                array('label' => 'Feuerwehrfrau', 'url' => ''),
                array('label' => 'Oberfeuerwehrmann', 'url' => ''),
                array('label' => 'Oberfeuerwehrfrau', 'url' => ''),
                array('label' => 'Brandmeister', 'url' => ''),
                array('label' => 'Oberbrandmeister', 'url' => ''),
                array('label' => 'Hauptbrandmeister', 'url' => ''),
                array('label' => 'Erster Hauptbrandmeister', 'url' => ''),
                array('label' => 'Brandinspektor', 'url' => ''),
            ),
            'function_options' => array(
                array('label' => 'Wehrführer', 'url' => ''),
                array('label' => 'Wehrführer-Vertreter', 'url' => ''),
                array('label' => 'Jugendfeuerwehrwart', 'url' => ''),
                array('label' => 'Jugendfeuerwehrwartvertreter', 'url' => ''),
                array('label' => 'Minifeuerwehrwart', 'url' => ''),
            ),
            'education_options' => array(
                array('label' => 'Zugführer', 'url' => ''),
                array('label' => 'Gruppenführer', 'url' => ''),
                array('label' => 'Maschinist', 'url' => ''),
                array('label' => 'Truppführer', 'url' => ''),
                array('label' => 'Atemschutzgeräteträger', 'url' => ''),
            ),
            'lehrgang_options' => array(),
        );
    }


    private function get_fixed_field_option_groups() {
        return array(
            'rank_options' => array(
                'id'          => 'rank_options',
                'source'      => 'fixed',
                'setting_key' => 'rank_options',
                'label'       => 'Dienstgrad',
                'description' => 'Jede Zeile ist ein eigener Dienstgrad. Im Profil kann immer nur ein Dienstgrad aktiv sein.',
                'meta_key'    => 'rank',
                'multiple'    => false,
                'add_label'   => 'Dienstgrad hinzufügen',
            ),
            'function_options' => array(
                'id'          => 'function_options',
                'source'      => 'fixed',
                'setting_key' => 'function_options',
                'label'       => 'Funktion',
                'description' => 'Jede Zeile ist eine eigene Funktion. Im Profil können mehrere Funktionen per Switch aktiviert werden.',
                'meta_key'    => 'function',
                'multiple'    => true,
                'add_label'   => 'Funktion hinzufügen',
            ),
            'education_options' => array(
                'id'          => 'education_options',
                'source'      => 'fixed',
                'setting_key' => 'education_options',
                'label'       => 'Ausbildung',
                'description' => 'Jede Zeile ist eine eigene Ausbildung. Im Profil können mehrere Ausbildungen per Switch aktiviert werden.',
                'meta_key'    => 'education',
                'multiple'    => true,
                'add_label'   => 'Ausbildung hinzufügen',
            ),
            'lehrgang_options' => array(
                'id'          => 'lehrgang_options',
                'source'      => 'fixed',
                'setting_key' => 'lehrgang_options',
                'label'       => 'Lehrgang',
                'description' => 'Jede Zeile ist ein eigener Lehrgang. Im Profil können mehrere oder alle Lehrgänge aktiviert werden.',
                'meta_key'    => 'lehrgang',
                'multiple'    => true,
                'add_label'   => 'Lehrgang hinzufügen',
            ),
        );
    }


    private function get_contact_field_definitions() {
        return array(
            'email' => array(
                'label'        => 'Email',
                'button_label' => 'Email',
                'description'  => 'Gültige Email-Adresse des Mitglieds.',
                'placeholder'  => 'name@example.de',
            ),
            'instagram' => array(
                'label'        => 'Instagram',
                'button_label' => 'Instagram',
                'description'  => 'Nur den Login ohne URL eintragen.',
                'placeholder'  => 'feuerwehr.mustermann',
            ),
            'facebook' => array(
                'label'        => 'Facebook',
                'button_label' => 'Facebook',
                'description'  => 'Nur den Login ohne URL eintragen.',
                'placeholder'  => 'feuerwehr.mustermann',
            ),
            'whatsapp' => array(
                'label'        => 'WhatsApp',
                'button_label' => 'WhatsApp',
                'description'  => 'Telefonnummer oder Gruppenlink.',
                'placeholder'  => '+491701234567 oder https://chat.whatsapp.com/...',
            ),
            'telegram' => array(
                'label'        => 'Telegram',
                'button_label' => 'Telegram',
                'description'  => 'Login, Kanal oder Bot ohne URL.',
                'placeholder'  => 'feuerwehr_bot',
            ),
            'link' => array(
                'label'           => 'Link',
                'button_label'    => 'Link',
                'description'     => 'Eigener Button mit Name und URL.',
                'placeholder'     => 'Mitglied werden',
                'url_placeholder' => 'https://example.de/',
            ),
        );
    }


    private function get_contact_field_settings($settings = null) {
        $definitions = $this->get_contact_field_definitions();
        $defaults    = array_fill_keys(array_keys($definitions), 0);

        if (is_array($settings) && isset($settings['contact_fields'])) {
            $settings = $settings['contact_fields'];
        }

        if (! is_array($settings)) {
            $settings = array();
        }

        $sanitized = wp_parse_args($settings, $defaults);

        foreach ($defaults as $field_key => $default_value) {
            unset($default_value);
            $sanitized[$field_key] = empty($sanitized[$field_key]) ? 0 : 1;
        }

        return $sanitized;
    }


    private function sanitize_contact_field_settings($value) {
        return $this->get_contact_field_settings(
            array(
                'contact_fields' => is_array($value) ? $value : array(),
            )
        );
    }


    private function get_enabled_contact_field_definitions($settings = null) {
        if (! is_array($settings)) {
            $settings = $this->get_settings();
        }

        $definitions = $this->get_contact_field_definitions();
        $enabled     = $this->get_contact_field_settings($settings);
        $result      = array();

        foreach ($definitions as $field_key => $definition) {
            if (empty($enabled[$field_key])) {
                continue;
            }

            $result[$field_key] = $definition;
        }

        return $result;
    }


    private function get_field_option_groups($settings = null) {
        $settings = is_array($settings) ? $settings : $this->get_settings();
        $groups   = array();

        foreach ($this->get_fixed_field_option_groups() as $group_id => $group) {
            $group['options']  = $this->sanitize_setting_option_entries(isset($settings[$group_id]) ? $settings[$group_id] : array());
            $groups[$group_id] = $group;
        }

        $custom_groups = $this->sanitize_custom_field_groups(isset($settings['custom_field_groups']) ? $settings['custom_field_groups'] : array());

        foreach ($custom_groups as $custom_group) {
            $group_id = 'custom_field_group:' . $custom_group['key'];

            $groups[$group_id] = array(
                'id'          => $group_id,
                'source'      => 'custom',
                'setting_key' => 'custom_field_groups',
                'custom_key'  => $custom_group['key'],
                'label'       => $custom_group['label'],
                'description' => $custom_group['description'],
                'meta_key'    => 'custom_fields',
                'multiple'    => ! empty($custom_group['multiple']),
                'add_label'   => 'Eintrag hinzufügen',
                'options'     => $custom_group['options'],
            );
        }

        return $groups;
    }


    private function get_requested_field_settings($input, $previous, $defaults) {
        $requested = array(
            'custom_field_groups' => $this->sanitize_custom_field_groups(
                isset($input['custom_field_groups'])
                    ? wp_unslash($input['custom_field_groups'])
                    : (isset($previous['custom_field_groups']) ? $previous['custom_field_groups'] : array())
            ),
            'contact_fields' => $this->sanitize_contact_field_settings(
                isset($input['contact_fields'])
                    ? wp_unslash($input['contact_fields'])
                    : array()
            ),
        );

        foreach ($this->get_fixed_field_option_groups() as $setting_key => $group) {
            unset($group);

            $requested[$setting_key] = $this->sanitize_setting_option_entries(
                isset($input[$setting_key])
                    ? wp_unslash($input[$setting_key])
                    : (isset($defaults[$setting_key]) ? $defaults[$setting_key] : array())
            );
        }

        return $requested;
    }


    private function get_field_group_option_labels($group) {
        $options = isset($group['options']) && is_array($group['options']) ? $group['options'] : array();

        return array_values(
            array_filter(
                array_map(
                    function ($entry) {
                        return isset($entry['label']) ? trim((string) $entry['label']) : '';
                    },
                    $options
                )
            )
        );
    }


    private function sanitize_field_settings($input, $previous, $sanitized, $defaults) {
        $requested_settings = $this->get_requested_field_settings($input, $previous, $defaults);
        $previous_groups    = $this->get_field_option_groups($previous);
        $requested_groups   = $this->get_field_option_groups(wp_parse_args($requested_settings, $previous));
        $raw_replacements   = isset($input['pending_replacements']) ? wp_unslash($input['pending_replacements']) : array();
        $group_conflicts    = $this->collect_removed_custom_group_conflicts($previous_groups, $requested_groups);
        $conflicts          = $this->collect_removed_field_conflicts($previous_groups, $requested_groups);
        $replacements       = $this->sanitize_field_replacement_input($raw_replacements, $previous_groups, $requested_groups);

        if (! empty($group_conflicts)) {
            $labels = array();

            foreach ($group_conflicts as $group_conflict) {
                if (! empty($group_conflict['label'])) {
                    $labels[] = $group_conflict['label'];
                }
            }

            $this->set_pending_field_replacements(
                array(
                    'requested_settings' => $requested_settings,
                    'group_conflicts'    => $group_conflicts,
                    'conflicts'          => $conflicts,
                    'replacements'       => $replacements,
                )
            );

            add_settings_error(
                self::OPTION_KEY,
                'feuer_mannschaft_field_groups_in_use',
                sprintf(
                    'Die Zusatzfelder %s werden noch in Profilen verwendet und können deshalb nicht entfernt werden.',
                    implode(', ', $labels)
                ),
                'error'
            );

            return $sanitized;
        }

        if (! empty($conflicts)) {
            $missing_replacements = array();

            foreach ($conflicts as $group_id => $items) {
                foreach ($items as $removed_value => $details) {
                    $replacement = isset($replacements[$group_id][$removed_value]) ? $replacements[$group_id][$removed_value] : null;
                    $remove_only = is_array($replacement)
                        && '' === (isset($replacement['group_id']) ? $replacement['group_id'] : '')
                        && '' === (isset($replacement['value']) ? $replacement['value'] : '');
                    $target_group_id = is_array($replacement) && isset($replacement['group_id']) ? $replacement['group_id'] : '';
                    $target_value    = is_array($replacement) && isset($replacement['value']) ? $replacement['value'] : '';
                    $is_valid        = $remove_only || (
                        '' !== $target_group_id
                        && '' !== $target_value
                        && isset($requested_groups[$target_group_id])
                        && in_array($target_value, $this->get_field_group_option_labels($requested_groups[$target_group_id]), true)
                    );

                    if (! $is_valid) {
                        $missing_replacements[$group_id][$removed_value] = $details;
                    }
                }
            }

            if (! empty($missing_replacements)) {
                $this->set_pending_field_replacements(
                    array(
                        'requested_settings' => $requested_settings,
                        'group_conflicts'    => $group_conflicts,
                        'conflicts'          => $conflicts,
                        'replacements'       => $replacements,
                    )
                );

                add_settings_error(
                    self::OPTION_KEY,
                    'feuer_mannschaft_field_replacements_required',
                    'Bitte wählen Sie für entfernte und bereits verwendete Einträge eine Ersetzung aus.',
                    'error'
                );

                return $sanitized;
            }

            $this->apply_field_option_replacements($conflicts, $replacements, $requested_groups);
        }

        $this->clear_pending_field_replacements();

        foreach ($requested_settings as $setting_key => $values) {
            $sanitized[$setting_key] = $values;
        }

        return $sanitized;
    }


    private function sanitize_field_replacement_input($replacements, $field_groups, $requested_groups = array()) {
        $sanitized = array();

        if (! is_array($replacements)) {
            return $sanitized;
        }

        foreach ($field_groups as $group_id => $group) {
            unset($group);

            if (empty($replacements[$group_id]) || ! is_array($replacements[$group_id])) {
                continue;
            }

            foreach ($replacements[$group_id] as $old_value => $new_value) {
                $old_value = sanitize_text_field((string) $old_value);
                $raw_target = sanitize_text_field((string) $new_value);

                if ('' === $old_value) {
                    continue;
                }

                if ('' === $raw_target) {
                    $sanitized[$group_id][$old_value] = array('group_id' => '', 'value' => '');
                    continue;
                }

                $target_group_id = $group_id;
                $target_value    = $raw_target;
                if (false !== strpos($raw_target, '::')) {
                    list($target_group_id, $target_value) = explode('::', $raw_target, 2);
                    $target_group_id = sanitize_text_field($target_group_id);
                    $target_value    = sanitize_text_field($target_value);
                }

                if (
                    '' === $target_group_id
                    || '' === $target_value
                    || ! isset($requested_groups[$target_group_id])
                    || ! in_array($target_value, $this->get_field_group_option_labels($requested_groups[$target_group_id]), true)
                ) {
                    continue;
                }

                $sanitized[$group_id][$old_value] = array(
                    'group_id' => $target_group_id,
                    'value'    => $target_value,
                );
            }
        }

        return $sanitized;
    }


    private function collect_removed_custom_group_conflicts($previous_groups, $requested_groups) {
        $member_ids = $this->get_member_post_ids();
        $conflicts  = array();

        if (empty($member_ids)) {
            return $conflicts;
        }

        foreach ($previous_groups as $group_id => $group) {
            if ('custom' !== (isset($group['source']) ? $group['source'] : '') || isset($requested_groups[$group_id])) {
                continue;
            }

            foreach ($member_ids as $member_id) {
                $meta          = $this->get_member_meta($member_id);
                $member_values = $this->get_member_field_values_by_group($meta, $group);

                if (empty($member_values)) {
                    continue;
                }

                if (! isset($conflicts[$group_id])) {
                    $conflicts[$group_id] = array(
                        'label'   => isset($group['label']) ? $group['label'] : $group_id,
                        'count'   => 0,
                        'members' => array(),
                    );
                }

                $conflicts[$group_id]['count']++;
                $conflicts[$group_id]['members'][] = array(
                    'id'   => $member_id,
                    'name' => $this->get_member_display_name($member_id),
                );
            }
        }

        return $conflicts;
    }


    private function collect_removed_field_conflicts($previous_groups, $requested_groups) {
        $member_ids = $this->get_member_post_ids();
        $conflicts  = array();

        if (empty($member_ids)) {
            return $conflicts;
        }

        foreach ($previous_groups as $group_id => $group) {
            if (! isset($requested_groups[$group_id])) {
                continue;
            }

            $previous_values = $this->get_field_group_option_labels($group);
            $requested_values = $this->get_field_group_option_labels($requested_groups[$group_id]);
            $removed_values   = array_values(array_diff($previous_values, $requested_values));

            if (empty($removed_values)) {
                continue;
            }

            foreach ($member_ids as $member_id) {
                $meta          = $this->get_member_meta($member_id);
                $member_name   = $this->get_member_display_name($member_id);
                $member_values = $this->get_member_field_values_by_group($meta, $group);

                foreach ($removed_values as $removed_value) {
                    if (! in_array($removed_value, $member_values, true)) {
                        continue;
                    }

                    if (! isset($conflicts[$group_id][$removed_value])) {
                        $conflicts[$group_id][$removed_value] = array(
                            'count'   => 0,
                            'members' => array(),
                        );
                    }

                    $conflicts[$group_id][$removed_value]['count']++;
                    $conflicts[$group_id][$removed_value]['members'][] = array(
                        'id'   => $member_id,
                        'name' => $member_name,
                    );
                }
            }
        }

        return $conflicts;
    }


    private function apply_field_option_replacements($conflicts, $replacements, $field_groups) {
        $member_ids = $this->get_member_post_ids();

        if (empty($member_ids) || empty($conflicts)) {
            return;
        }

        foreach ($member_ids as $member_id) {
            $before_meta = $this->get_member_meta($member_id);
            $after_meta  = $before_meta;
            $has_changes = false;

            foreach ($conflicts as $group_id => $removed_items) {
                if (empty($removed_items) || ! isset($field_groups[$group_id])) {
                    continue;
                }

                $group          = $field_groups[$group_id];
                $current_values = $this->get_member_field_values_by_group($after_meta, $group);

                if (empty($current_values)) {
                    continue;
                }

                foreach ($removed_items as $removed_value => $details) {
                    unset($details);

                    if (! in_array($removed_value, $current_values, true)) {
                        continue;
                    }

                    $source_values = array_values(array_diff($current_values, array($removed_value)));
                    $after_meta    = $this->set_member_field_values_by_group($after_meta, $group, $source_values);
                    $current_values = $source_values;
                    $has_changes   = true;

                    $replacement   = isset($replacements[$group_id][$removed_value]) ? $replacements[$group_id][$removed_value] : array();
                    $target_group_id = is_array($replacement) && isset($replacement['group_id']) ? $replacement['group_id'] : '';
                    $target_value    = is_array($replacement) && isset($replacement['value']) ? $replacement['value'] : '';
                    if ('' === $target_group_id || '' === $target_value || ! isset($field_groups[$target_group_id])) {
                        continue;
                    }

                    $target_group  = $field_groups[$target_group_id];
                    $target_values = $this->get_member_field_values_by_group($after_meta, $target_group);
                    if (! empty($target_group['multiple'])) {
                        $target_values[] = $target_value;
                    } else {
                        $target_values = array($target_value);
                    }

                    $after_meta = $this->set_member_field_values_by_group($after_meta, $target_group, $target_values);
                }
            }

            if (! $has_changes) {
                continue;
            }

            $this->persist_member_choice_meta($member_id, 'rank', isset($after_meta['rank']) ? $after_meta['rank'] : '');
            $this->persist_member_choice_meta($member_id, 'function', isset($after_meta['function_values']) ? $after_meta['function_values'] : array());
            $this->persist_member_choice_meta($member_id, 'education', isset($after_meta['education_values']) ? $after_meta['education_values'] : array());
            $this->persist_member_choice_meta($member_id, 'lehrgang', isset($after_meta['lehrgang_values']) ? $after_meta['lehrgang_values'] : array());
            $this->persist_member_custom_fields_meta($member_id, isset($after_meta['custom_fields']) ? $after_meta['custom_fields'] : array());

            $changes = $this->build_member_log_changes($before_meta, $this->get_member_meta($member_id));

            if (! empty($changes)) {
                $this->logger->log(
                    'member_updated',
                    'member',
                    $member_id,
                    $this->get_member_display_name($member_id),
                    $changes
                );
            }
        }
    }


    private function get_pending_field_replacements() {
        $pending = get_transient($this->get_pending_field_replacements_key());

        return is_array($pending) ? $pending : array();
    }


    private function set_pending_field_replacements($data) {
        set_transient($this->get_pending_field_replacements_key(), $data, HOUR_IN_SECONDS);
    }


    private function clear_pending_field_replacements() {
        delete_transient($this->get_pending_field_replacements_key());
    }


    private function get_pending_field_replacements_key() {
        return self::FIELD_PENDING_REPLACEMENTS_TRANSIENT . get_current_user_id();
    }


    private function sanitize_setting_option_entries($values) {
        if (is_string($values)) {
            $values = preg_split('/\r\n|\r|\n/', $values);
        }

        if (! is_array($values)) {
            return array();
        }

        $sanitized = array();
        $seen      = array();

        foreach ($values as $entry) {
            if (is_array($entry)) {
                $label = isset($entry['label']) ? sanitize_text_field((string) $entry['label']) : '';
                $url   = isset($entry['url']) ? $this->sanitize_invite_url($entry['url']) : '';
            } else {
                $label = sanitize_text_field((string) $entry);
                $url   = '';
            }

            $label = trim($label);

            if ('' === $label || isset($seen[$label])) {
                continue;
            }

            $seen[$label] = true;
            $sanitized[]  = array(
                'label' => $label,
                'url'   => $url,
            );
        }

        return $sanitized;
    }


    private function sanitize_custom_field_groups($groups) {
        if (! is_array($groups)) {
            return array();
        }

        $sanitized = array();
        $used_keys = array();

        foreach ($groups as $group) {
            if (! is_array($group)) {
                continue;
            }

            $label       = sanitize_text_field(isset($group['label']) ? (string) $group['label'] : '');
            $description = sanitize_textarea_field(isset($group['description']) ? (string) $group['description'] : '');
            $options     = $this->sanitize_setting_option_entries(isset($group['options']) ? $group['options'] : array());
            $multiple    = ! empty($group['multiple']);
            $raw_key     = isset($group['key']) ? sanitize_key((string) $group['key']) : '';

            if ('' === $label && empty($options)) {
                continue;
            }

            if ('' === $label) {
                $label = 'Zusatzfeld';
            }

            $key = $this->build_custom_field_group_key($raw_key, $label, $used_keys);
            $used_keys[] = $key;

            $sanitized[] = array(
                'key'         => $key,
                'label'       => $label,
                'description' => $description,
                'multiple'    => $multiple ? 1 : 0,
                'options'     => $options,
            );
        }

        return $sanitized;
    }


    private function build_custom_field_group_key($raw_key, $label, $used_keys) {
        $base_key = sanitize_key($raw_key);

        if ('' === $base_key) {
            $base_key = sanitize_key($label);
        }

        if ('' === $base_key) {
            $base_key = 'zusatzfeld';
        }

        $key     = $base_key;
        $counter = 2;

        while (in_array($key, $used_keys, true)) {
            $key = $base_key . '_' . $counter;
            $counter++;
        }

        return $key;
    }


    private function sanitize_setting_post_types($post_types) {
        $available = array_keys($this->get_public_post_type_choices());
        $post_types = array_values(array_unique(array_map('sanitize_key', (array) $post_types)));

        $post_types = array_values(
            array_filter(
                $post_types,
                function ($post_type) use ($available) {
                    return in_array($post_type, $available, true);
                }
            )
        );

        if (empty($post_types)) {
            $post_types[] = 'post';
        }

        return $post_types;
    }


    private function get_member_setting_options($setting_key) {
        $settings = $this->get_settings();

        $entries = isset($settings[$setting_key]) && is_array($settings[$setting_key])
            ? $this->sanitize_setting_option_entries($settings[$setting_key])
            : array();

        return array_values(
            array_filter(
                array_map(
                    function ($entry) {
                        return isset($entry['label']) ? trim((string) $entry['label']) : '';
                    },
                    $entries
                )
            )
        );
    }


    private function build_settings_log_changes($before, $after) {
        $changes = array();
        $labels  = array(
            'watermark_text'          => 'Watermark',
            'allowed_categories'      => 'Freigegebene Kategorien',
            'archive_template'        => 'Listenvorlage',
            'single_template'         => 'Profilvorlage',
            'single_navigation_enabled' => 'Navigation zwischen Profilen',
            'default_profile_image_id'=> 'Standard-Profilfoto',
            'card_image_width'        => 'Kartenbild Breite',
            'card_grayscale_strength' => 'Graustufen für Karten',
            'excluded_title_color'    => 'Farbe für ausgeschlossene Profilnamen',
            'enable_cache_purge'      => 'Cache nach Profiländerungen automatisch leeren',
            'enable_automatic_updates' => 'Automatische Plugin-Updates',
            'card_image_height'       => 'Kartenbild Höhe',
            'card_overlay_enabled'    => 'Bildabdunklung',
            'card_gradient_enabled'   => 'Farbverlauf auf dem Foto',
            'single_image_height'     => 'Profilbild Höhe',
            'slider_autoplay'         => 'Slider Autoplay',
            'enable_gallery'          => 'Galerie',
            'enable_mentions'         => 'Erwähnungen',
            'mention_post_types'      => 'Beitragstypen für Erwähnungen',
            'rank_options'            => 'Dienstgrad-Liste',
            'function_options'        => 'Funktion-Liste',
            'education_options'       => 'Ausbildung-Liste',
            'lehrgang_options'        => 'Lehrgang-Liste',
            'contact_fields'          => 'Kontaktfelder',
            'custom_field_groups'     => 'Zusatzfelder',
        );

        foreach ($labels as $key => $label) {
            $before_value = isset($before[$key]) ? $before[$key] : '';
            $after_value  = isset($after[$key]) ? $after[$key] : '';

            if ('allowed_categories' === $key) {
                $before_value = array_map(array($this, 'get_category_name_for_log'), (array) $before_value);
                $after_value  = array_map(array($this, 'get_category_name_for_log'), (array) $after_value);
            } elseif ('mention_post_types' === $key) {
                $before_value = array_map(array($this, 'get_post_type_label_for_log'), (array) $before_value);
                $after_value  = array_map(array($this, 'get_post_type_label_for_log'), (array) $after_value);
            } elseif ('default_profile_image_id' === $key) {
                $before_value = $this->get_attachment_name_for_log($before_value);
                $after_value  = $this->get_attachment_name_for_log($after_value);
            } elseif (in_array($key, array('enable_gallery', 'enable_mentions', 'enable_cache_purge', 'enable_automatic_updates', 'single_navigation_enabled'), true)) {
                $before_value = ! empty($before_value) ? 'aktiv' : 'deaktiviert';
                $after_value  = ! empty($after_value) ? 'aktiv' : 'deaktiviert';
            } elseif (in_array($key, array('rank_options', 'function_options', 'education_options', 'lehrgang_options'), true)) {
                $before_value = $this->format_field_option_entries_for_log($before_value);
                $after_value  = $this->format_field_option_entries_for_log($after_value);
            } elseif ('contact_fields' === $key) {
                $before_value = $this->format_contact_field_settings_for_log($before_value);
                $after_value  = $this->format_contact_field_settings_for_log($after_value);
            } elseif ('custom_field_groups' === $key) {
                $before_value = $this->format_custom_field_groups_for_log($before_value);
                $after_value  = $this->format_custom_field_groups_for_log($after_value);
            }

            if ($this->stringify_log_value($before_value) !== $this->stringify_log_value($after_value)) {
                $changes[] = array(
                    'field'  => $label,
                    'before' => $this->stringify_log_value($before_value),
                    'after'  => $this->stringify_log_value($after_value),
                );
            }
        }

        return $changes;
    }


    private function format_field_option_entries_for_log($entries) {
        return array_values(
            array_filter(
                array_map(
                    function ($entry) {
                        if (is_array($entry)) {
                            $label = isset($entry['label']) ? trim((string) $entry['label']) : '';
                            $url   = isset($entry['url']) ? trim((string) $entry['url']) : '';

                            if ('' === $label) {
                                return '';
                            }

                            return '' !== $url ? $label . ' -> ' . $url : $label;
                        }

                        return trim((string) $entry);
                    },
                    (array) $entries
                )
            )
        );
    }


    private function format_custom_field_groups_for_log($groups) {
        $groups = $this->sanitize_custom_field_groups($groups);
        $lines  = array();

        foreach ($groups as $group) {
            $labels = $this->format_field_option_entries_for_log(isset($group['options']) ? $group['options'] : array());
            $mode   = ! empty($group['multiple']) ? 'Mehrfach' : 'Einzelauswahl';
            $line   = trim((string) $group['label']);

            if ('' === $line) {
                continue;
            }

            $line .= ' [' . $mode . ']';

            if (! empty($labels)) {
                $line .= ': ' . implode(', ', $labels);
            }

            $lines[] = $line;
        }

        return $lines;
    }


    private function format_contact_field_settings_for_log($settings) {
        $definitions = $this->get_contact_field_definitions();
        $settings    = $this->get_contact_field_settings(
            array(
                'contact_fields' => is_array($settings) ? $settings : array(),
            )
        );
        $labels = array();

        foreach ($settings as $field_key => $enabled) {
            if (empty($enabled) || empty($definitions[$field_key]['label'])) {
                continue;
            }

            $labels[] = $definitions[$field_key]['label'];
        }

        return $labels;
    }


    private function sanitize_allowed_category_ids($selected_categories) {
        $selected_categories = array_values(array_unique(array_filter(array_map('absint', $selected_categories))));

        return array_values(
            array_filter(
                $selected_categories,
                function ($category_id) {
                    return (bool) term_exists($category_id, 'category');
                }
            )
        );
    }


    private function get_default_settings() {
        $default_field_options = $this->get_default_field_option_values();
        $default_contact_fields = array_fill_keys(array_keys($this->get_contact_field_definitions()), 0);

        return array(
            'watermark_text'      => '',
            'name_display_format' => 'full',
            'allowed_categories'  => array(),
            'archive_display'     => 'cards',
            'archive_template'    => 'team-grid',
            'single_template'     => 'standard',
            'single_navigation_enabled' => 0,
            'default_profile_image_id' => 0,
            'card_image_width'    => 360,
            'card_image_height'   => 460,
            'card_grayscale_strength' => 100,
            'card_preset' => 'portrait-light',
            'card_overlay_enabled' => 0,
            'card_gradient_enabled' => 0,
            'card_overlay_opacity' => 20,
            'card_radius' => 12,
            'card_name_size' => 20,
            'card_text_position' => 'bottom',
            'card_show_rank' => 1,
            'card_show_function' => 1,
            'excluded_title_color' => '#b22222',
            'enable_cache_purge'  => 1,
            'enable_automatic_updates' => 0,
            'single_image_height' => 620,
            'slider_autoplay'     => 5000,
            'enable_gallery'      => 1,
            'single_show_qualifications' => 0,
            'enable_mentions'     => 1,
            'mention_post_types'  => array('post'),
            'rank_options'        => $default_field_options['rank_options'],
            'function_options'    => $default_field_options['function_options'],
            'education_options'   => $default_field_options['education_options'],
            'lehrgang_options'    => $default_field_options['lehrgang_options'],
            'contact_fields'      => $default_contact_fields,
            'custom_field_groups' => array(),
            'log_retention_days'  => 0,
        );
    }


    private function maybe_create_default_settings_option() {
        if (false === get_option(self::OPTION_KEY, false)) {
            add_option(self::OPTION_KEY, $this->get_default_settings(), '', false);
        }
    }


    private function get_settings() {
        $saved = get_option(self::OPTION_KEY, array());
        $saved = is_array($saved) ? $saved : array();

        if (empty($saved['archive_template']) && ! empty($saved['archive_display'])) {
            $saved['archive_template'] = $this->map_legacy_display_to_template($saved['archive_display']);
        }

        $settings = wp_parse_args($saved, $this->get_default_settings());

        $settings['archive_template']         = $this->sanitize_template_slug('archive', $settings['archive_template'], 'team-grid');
        $settings['single_template']          = $this->sanitize_template_slug('single', $settings['single_template'], 'standard');
        $settings['single_navigation_enabled'] = empty($settings['single_navigation_enabled']) ? 0 : 1;
        $settings['name_display_format']      = in_array($settings['name_display_format'], array('full', 'initial'), true) ? $settings['name_display_format'] : 'full';
        $settings['default_profile_image_id'] = $this->sanitize_attachment_image_id(isset($settings['default_profile_image_id']) ? $settings['default_profile_image_id'] : 0);
        $settings['card_grayscale_strength']  = $this->clamp_int(isset($settings['card_grayscale_strength']) ? $settings['card_grayscale_strength'] : 100, 0, 100);
        $settings['excluded_title_color']     = $this->sanitize_setting_color(isset($settings['excluded_title_color']) ? $settings['excluded_title_color'] : '#b22222', '#b22222');
        $settings['enable_cache_purge']       = empty($settings['enable_cache_purge']) ? 0 : 1;
        $settings['enable_automatic_updates'] = empty($settings['enable_automatic_updates']) ? 0 : 1;
        $settings['mention_post_types']       = $this->sanitize_setting_post_types(isset($settings['mention_post_types']) ? (array) $settings['mention_post_types'] : array('post'));
        $settings['rank_options']             = $this->sanitize_setting_option_entries(isset($settings['rank_options']) ? $settings['rank_options'] : array());
        $settings['function_options']         = $this->sanitize_setting_option_entries(isset($settings['function_options']) ? $settings['function_options'] : array());
        $settings['education_options']        = $this->sanitize_setting_option_entries(isset($settings['education_options']) ? $settings['education_options'] : array());
        $settings['lehrgang_options']         = $this->sanitize_setting_option_entries(isset($settings['lehrgang_options']) ? $settings['lehrgang_options'] : array());
        $settings['contact_fields']           = $this->sanitize_contact_field_settings(isset($settings['contact_fields']) ? $settings['contact_fields'] : array());
        $settings['custom_field_groups']      = $this->sanitize_custom_field_groups(isset($settings['custom_field_groups']) ? $settings['custom_field_groups'] : array());

        return $settings;
    }


    public function normalize_restored_settings($settings) {
        $settings = is_array($settings) ? $settings : array();

        if (empty($settings['archive_template']) && ! empty($settings['archive_display'])) {
            $settings['archive_template'] = $this->map_legacy_display_to_template($settings['archive_display']);
        }

        $settings = wp_parse_args($settings, $this->get_default_settings());

        $settings['archive_template']         = $this->sanitize_template_slug('archive', $settings['archive_template'], 'team-grid');
        $settings['single_template']          = $this->sanitize_template_slug('single', $settings['single_template'], 'standard');
        $settings['single_navigation_enabled'] = empty($settings['single_navigation_enabled']) ? 0 : 1;
        $settings['default_profile_image_id'] = $this->sanitize_attachment_image_id(isset($settings['default_profile_image_id']) ? $settings['default_profile_image_id'] : 0);
        $settings['card_grayscale_strength']  = $this->clamp_int(isset($settings['card_grayscale_strength']) ? $settings['card_grayscale_strength'] : 100, 0, 100);
        $settings['excluded_title_color']     = $this->sanitize_setting_color(isset($settings['excluded_title_color']) ? $settings['excluded_title_color'] : '#b22222', '#b22222');
        $settings['enable_cache_purge']       = empty($settings['enable_cache_purge']) ? 0 : 1;
        $settings['enable_automatic_updates'] = empty($settings['enable_automatic_updates']) ? 0 : 1;
        $settings['mention_post_types']       = $this->sanitize_setting_post_types(isset($settings['mention_post_types']) ? (array) $settings['mention_post_types'] : array('post'));
        $settings['rank_options']             = $this->sanitize_setting_option_entries(isset($settings['rank_options']) ? $settings['rank_options'] : array());
        $settings['function_options']         = $this->sanitize_setting_option_entries(isset($settings['function_options']) ? $settings['function_options'] : array());
        $settings['education_options']        = $this->sanitize_setting_option_entries(isset($settings['education_options']) ? $settings['education_options'] : array());
        $settings['lehrgang_options']         = $this->sanitize_setting_option_entries(isset($settings['lehrgang_options']) ? $settings['lehrgang_options'] : array());
        $settings['contact_fields']           = $this->sanitize_contact_field_settings(isset($settings['contact_fields']) ? $settings['contact_fields'] : array());
        $settings['custom_field_groups']      = $this->sanitize_custom_field_groups(isset($settings['custom_field_groups']) ? $settings['custom_field_groups'] : array());

        return $settings;
    }


    private function sanitize_setting_color($color, $fallback = '') {
        $color = trim((string) $color);

        if (function_exists('sanitize_hex_color')) {
            $sanitized = sanitize_hex_color($color);
            if ($sanitized) {
                return $sanitized;
            }
        } elseif (preg_match('/^#(?:[0-9a-fA-F]{3}){1,2}$/', $color)) {
            return strtolower($color);
        }

        return (string) $fallback;
    }
}
