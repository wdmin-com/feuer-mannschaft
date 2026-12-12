<?php
/**
 * One-time data migrations and synchronisation routines.
 *
 * Part of Feuer_Mannschaft_Plugin (split from the former single class file in 2.7.17).
 * Methods keep their original visibility; constants and properties stay in the class.
 * @package Feuer_Mannschaft
 * @author  Walter Färber <https://wdmin.com>
 */

if (! defined('ABSPATH')) {
    exit;
}

trait Feuer_Mannschaft_Plugin_Migrations {

    public function migrate_archived_status() {
        if ('2.4.1' === get_option(self::ARCHIVED_STATUS_MIGRATION_OPTION)) {
            return;
        }

        global $wpdb;
        $legacy_statuses = array('feuer_mannschaft_arc', 'feuer_mannschaft_archived');
        $post_ids = $wpdb->get_col(
            "SELECT ID FROM {$wpdb->posts} WHERE post_status IN ('feuer_mannschaft_arc','feuer_mannschaft_archived')"
        );

        foreach ($legacy_statuses as $legacy_status) {
            $wpdb->update(
                $wpdb->posts,
                array('post_status' => self::ARCHIVED_STATUS),
                array('post_status' => $legacy_status),
                array('%s'),
                array('%s')
            );
        }

        foreach (array_map('absint', (array) $post_ids) as $post_id) {
            clean_post_cache($post_id);
        }

        update_option(self::ARCHIVED_STATUS_MIGRATION_OPTION, '2.4.1', false);
    }


    public function migrate_profiles_to_post_type() {
        if (get_option(self::PROFILE_POST_MIGRATION_OPTION)) {
            return;
        }

        global $wpdb;

        $profile_ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID WHERE p.post_type = %s AND pm.meta_key = %s AND pm.meta_value = %s",
                'post',
                self::PROFILE_META,
                '1'
            )
        );
        $failed = false;

        foreach (array_unique(array_map('absint', (array) $profile_ids)) as $profile_id) {
            $old_permalink = get_permalink($profile_id);
            $updated_id    = wp_update_post(array('ID' => $profile_id, 'post_type' => self::POST_TYPE), true);

            if (is_wp_error($updated_id) || ! $updated_id) {
                $failed = true;
                continue;
            }

            if ($old_permalink) {
                update_post_meta($profile_id, self::OLD_PERMALINK_META, untrailingslashit((string) wp_parse_url($old_permalink, PHP_URL_PATH)));
            }
        }

        if (! $failed) {
            update_option(self::PROFILE_POST_MIGRATION_OPTION, time(), false);
            flush_rewrite_rules(false);
        }
    }


    public function maybe_reset_member_field_values() {
        if (! is_admin() || ! current_user_can('manage_options') || get_option(self::FIELD_RESET_OPTION)) {
            return;
        }

        $member_ids = $this->get_member_post_ids(array('publish', 'draft', 'pending', 'future', 'private'));

        foreach ($member_ids as $member_id) {
            delete_post_meta($member_id, self::META_PREFIX . 'rank');
            delete_post_meta($member_id, self::META_PREFIX . 'function');
            delete_post_meta($member_id, self::META_PREFIX . 'education');
        }

        update_option(self::FIELD_RESET_OPTION, time(), false);

        if (! empty($member_ids)) {
            $this->logger->log(
                'field_values_reset',
                'settings',
                0,
                'Listenfelder',
                array(
                    array(
                        'message' => sprintf('Feldwerte in %d aktiven Profilen wurden einmalig geleert.', count($member_ids)),
                    ),
                )
            );
        }
    }


    public function maybe_sync_default_profile_images() {
        if (! is_admin() || ! current_user_can('manage_options') || get_option(self::DEFAULT_IMAGE_SYNC_OPTION)) {
            return;
        }

        $default_image_id = $this->get_default_profile_image_id();

        if ($default_image_id > 0) {
            $this->sync_default_profile_image_assignments(0, $default_image_id);
        }

        update_option(self::DEFAULT_IMAGE_SYNC_OPTION, time(), false);
    }


    public function maybe_sync_member_comments() {
        if (! is_admin() || ! current_user_can('manage_options') || get_option(self::COMMENTS_SYNC_OPTION)) {
            return;
        }

        $member_ids = $this->get_member_post_ids();
        $changed    = 0;

        foreach ($member_ids as $member_id) {
            $post = get_post($member_id);

            if (! $post instanceof WP_Post) {
                continue;
            }

            if ('closed' === $post->comment_status && 'closed' === $post->ping_status) {
                continue;
            }

            wp_update_post(
                array(
                    'ID'             => $member_id,
                    'comment_status' => 'closed',
                    'ping_status'    => 'closed',
                )
            );

            $changed++;
        }

        update_option(self::COMMENTS_SYNC_OPTION, time(), false);

        if ($changed > 0 && $this->logger instanceof Feuer_Mannschaft_Logger) {
            $this->logger->log(
                'member_comments_closed',
                'settings',
                0,
                'Mannschaft-Kommentare',
                array(
                    array(
                        'message' => sprintf('Kommentare und Pings wurden in %d Profilen einmalig deaktiviert.', $changed),
                    ),
                )
            );
        }
    }


    /**
     * Replace the old heavy card defaults once, while preserving any customized design.
     */
    public function maybe_migrate_light_card_defaults() {
        if (get_option(self::LIGHT_CARD_DEFAULTS_MIGRATION_OPTION)) {
            return;
        }

        $saved = get_option(self::OPTION_KEY, array());
        $saved = is_array($saved) ? $saved : array();

        $is_legacy_default = isset($saved['card_preset'], $saved['card_overlay_enabled'], $saved['card_gradient_enabled'], $saved['card_overlay_opacity'], $saved['card_name_size'])
            && 'classic' === $saved['card_preset']
            && 1 === (int) $saved['card_overlay_enabled']
            && 1 === (int) $saved['card_gradient_enabled']
            && 65 === (int) $saved['card_overlay_opacity']
            && 24 === (int) $saved['card_name_size'];

        if ($is_legacy_default) {
            $saved['card_preset'] = 'portrait-light';
            $saved['card_overlay_enabled'] = 0;
            $saved['card_gradient_enabled'] = 0;
            $saved['card_overlay_opacity'] = 20;
            $saved['card_name_size'] = 20;
            update_option(self::OPTION_KEY, wp_parse_args($saved, $this->get_default_settings()), false);
        }

        update_option(self::LIGHT_CARD_DEFAULTS_MIGRATION_OPTION, 1, false);
    }


    public function maybe_set_default_archive_template() {
        if (get_option(self::ARCHIVE_TEMPLATE_DEFAULT_MIGRATION_OPTION)) {
            return;
        }

        $settings = get_option(self::OPTION_KEY, array());
        $settings = is_array($settings) ? $settings : array();
        $settings['archive_template'] = 'team-grid';

        update_option(self::OPTION_KEY, $settings, false);
        update_option(self::ARCHIVE_TEMPLATE_DEFAULT_MIGRATION_OPTION, 1, false);
        $this->purge_plugin_cache('archive_template_default_migrated', array(), array(), array(), true);
    }


    public function maybe_migrate_legacy_members() {
        if (! is_admin() || ! current_user_can('manage_options') || get_option(self::LEGACY_POST_TYPE_REPAIR_OPTION)) {
            return;
        }

        global $wpdb;
        $legacy_ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts} WHERE post_type IN (%s, %s) ORDER BY ID ASC",
                self::LEGACY_POST_TYPE,
                self::LEGACY_POST_TYPE_TRUNCATED
            )
        );
        $legacy_posts = array_filter(array_map('get_post', array_map('absint', (array) $legacy_ids)));
        $migration_failed = false;

        foreach ($legacy_posts as $legacy_post) {
            if (! $legacy_post instanceof WP_Post || $this->get_migrated_member_post_id($legacy_post->ID)) {
                continue;
            }

            $new_post_id = wp_insert_post(
                array(
                    'post_type'      => self::POST_TYPE,
                    'post_status'    => 'feuer_archived' === $legacy_post->post_status ? 'feuer_archived' : $legacy_post->post_status,
                    'post_author'    => $legacy_post->post_author,
                    'post_date'      => $legacy_post->post_date,
                    'post_date_gmt'  => $legacy_post->post_date_gmt,
                    'post_title'     => $legacy_post->post_title,
                    'post_name'      => $legacy_post->post_name,
                    'post_excerpt'   => $legacy_post->post_excerpt,
                    'post_content'   => $legacy_post->post_content,
                    'comment_status' => $legacy_post->comment_status,
                    'ping_status'    => $legacy_post->ping_status,
                ),
                true
            );

            if (is_wp_error($new_post_id) || ! $new_post_id) {
                $migration_failed = true;
                continue;
            }

            update_post_meta($new_post_id, self::PROFILE_META, 1);
            update_post_meta($new_post_id, self::META_PREFIX . 'legacy_source_id', $legacy_post->ID);

            foreach (array('first_name', 'last_name', 'job_title', 'entry_date', 'rank', 'function', 'education', 'lehrgang', 'sort_order', 'description') as $meta_key) {
                $value = get_post_meta($legacy_post->ID, self::META_PREFIX . $meta_key, true);
                if ('' !== $value && null !== $value) {
                    update_post_meta($new_post_id, self::META_PREFIX . $meta_key, $value);
                }
            }

            $gallery = get_post_meta($legacy_post->ID, self::GALLERY_META, true);
            if (is_array($gallery) && ! empty($gallery)) {
                update_post_meta($new_post_id, self::GALLERY_META, array_values(array_map('absint', $gallery)));
            }

            $category_ids = wp_get_post_categories($legacy_post->ID, array('fields' => 'ids'));
            if (! empty($category_ids)) {
                wp_set_post_categories($new_post_id, array_values(array_map('absint', $category_ids)), false);
            }

            $thumbnail_id = get_post_thumbnail_id($legacy_post->ID);
            if ($thumbnail_id) {
                set_post_thumbnail($new_post_id, $thumbnail_id);
            }
        }

        if (! $migration_failed) {
            update_option(self::MIGRATION_OPTION, time(), false);
            update_option(self::LEGACY_POST_TYPE_REPAIR_OPTION, time(), false);
        }
    }


    public function maybe_sync_member_category_hierarchy() {
        if (! is_admin() || ! current_user_can('manage_options') || get_option(self::CATEGORY_SYNC_OPTION)) {
            return;
        }

        $post_ids = get_posts(
            array(
                'post_type'      => self::POST_TYPE,
                'post_status'    => array('publish', 'private', 'draft', 'pending', 'future', 'feuer_archived'),
                'posts_per_page' => -1,
                'fields'         => 'ids',
                'meta_query'     => array(
                    array(
                        'key'   => self::PROFILE_META,
                        'value' => '1',
                    ),
                ),
            )
        );

        foreach ($post_ids as $post_id) {
            $post_id            = absint($post_id);
            $current_categories = $this->get_assigned_post_category_ids($post_id);
            $selected_category  = $this->get_preferred_category_id_from_ids($current_categories);

            if (! $post_id || ! $selected_category) {
                continue;
            }

            $assignment_ids = $this->build_member_category_assignment_ids($selected_category, $current_categories);
            if ($assignment_ids !== $current_categories) {
                wp_set_post_categories($post_id, $assignment_ids, false);
            }
        }

        update_option(self::CATEGORY_SYNC_OPTION, time(), false);
    }


    private function get_migrated_member_post_id($legacy_post_id) {
        $posts = get_posts(
            array(
                'post_type'      => self::POST_TYPE,
                'post_status'    => array('publish', 'private', 'draft', 'pending', 'future', 'feuer_archived'),
                'posts_per_page' => 1,
                'fields'         => 'ids',
                'meta_key'       => self::META_PREFIX . 'legacy_source_id',
                'meta_value'     => (int) $legacy_post_id,
            )
        );

        return empty($posts) ? 0 : (int) $posts[0];
    }
}
