<?php
/**
 * Admin screens: menu, overview, meta boxes, list table, row actions and admin helpers.
 *
 * Part of Feuer_Mannschaft_Plugin (split from the former single class file in 2.7.17).
 * Methods keep their original visibility; constants and properties stay in the class.
 * @package Feuer_Mannschaft
 * @author  Walter Färber <https://wdmin.com>
 */

if (! defined('ABSPATH')) {
    exit;
}

trait Feuer_Mannschaft_Plugin_Admin {

    public function register_admin_menu() {
        $list_slug    = $this->get_member_list_menu_slug();
        $add_new_slug = $this->get_add_new_menu_slug();

        add_menu_page(
            'Mannschaft',
            'Mannschaft',
            self::CAP_EDIT,
            'feuer-mannschaft',
            array($this, 'render_dashboard_page'),
            'dashicons-groups',
            24
        );

        add_submenu_page(
            'feuer-mannschaft',
            'Mannschaft-Übersicht',
            'Übersicht',
            self::CAP_EDIT,
            'feuer-mannschaft',
            array($this, 'render_dashboard_page')
        );

        add_submenu_page(
            'feuer-mannschaft',
            'Alle Mannschaft-Profile',
            'Alle Profile',
            self::CAP_EDIT,
            $list_slug
        );

        add_submenu_page(
            'feuer-mannschaft',
            'Neues Mannschaft-Profil',
            'Neu hinzufügen',
            self::CAP_EDIT,
            $add_new_slug
        );

        add_submenu_page(
            'feuer-mannschaft',
            'Mannschaft-Einstellungen',
            'Einstellungen',
            self::CAP_SETTINGS,
            'feuer-mannschaft-settings',
            array($this, 'render_settings_page')
        );

    }


    public function render_menu_placeholder() {
        $this->render_dashboard_page();
    }


    public function register_dashboard_widget() {
        if (! current_user_can(self::CAP_EDIT)) {
            return;
        }

        wp_add_dashboard_widget('feuer_mannschaft_dashboard_widget', 'Mannschaft', array($this, 'render_dashboard_widget'));
    }


    public function render_dashboard_widget() {
        echo $this->render_admin_template('dashboard-widget', array('dashboard_summary' => $this->get_dashboard_summary(false))); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }


    public function render_dashboard_page() {
        if (! current_user_can(self::CAP_EDIT)) {
            return;
        }

        echo '<div class="wrap feuer-mannschaft-dashboard">';
        echo $this->render_admin_template('dashboard-summary', array('dashboard_summary' => $this->get_dashboard_summary())); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '</div>';
    }


    private function get_dashboard_summary($full = true) {
        $counts       = wp_count_posts(self::POST_TYPE);
        $archived_key = self::ARCHIVED_STATUS;
        $active       = isset($counts->publish) ? (int) $counts->publish : 0;
        $archived     = isset($counts->$archived_key) ? (int) $counts->$archived_key : 0;
        $drafts       = (isset($counts->draft) ? (int) $counts->draft : 0) + (isset($counts->pending) ? (int) $counts->pending : 0);
        $private      = isset($counts->private) ? (int) $counts->private : 0;
        $can_manage   = current_user_can('manage_feuer_members') || current_user_can('manage_options');
        $can_settings = current_user_can('manage_options');
        $audit        = $can_manage && class_exists('Feuer_Mannschaft_Complete') ? Feuer_Mannschaft_Complete::instance()->get_dashboard_audit() : array();
        $issue_counts = array();
        $attention    = array();

        if (! empty($audit['rows']) && is_array($audit['rows'])) {
            foreach ($audit['rows'] as $row) {
                if (! is_array($row) || empty($row['issues']) || ! is_array($row['issues'])) {
                    continue;
                }

                foreach ($row['issues'] as $issue) {
                    $issue                = (string) $issue;
                    $issue_counts[$issue] = isset($issue_counts[$issue]) ? $issue_counts[$issue] + 1 : 1;
                }

                $row_id = isset($row['id']) ? absint($row['id']) : 0;
                if (count($attention) < 5 && $row_id && get_post($row_id)) {
                    $attention[] = array(
                        'name'     => isset($row['name']) ? (string) $row['name'] : '',
                        'score'    => isset($row['score']) ? (int) $row['score'] : 0,
                        'issues'   => array_map('strval', $row['issues']),
                        'edit_url' => (string) get_edit_post_link($row_id, 'url'),
                    );
                }
            }
        }

        arsort($issue_counts);

        $departments = array();
        $terms       = $full && taxonomy_exists('feuer_department')
            ? get_terms(
                array(
                    'taxonomy'   => 'feuer_department',
                    'hide_empty' => true,
                    'orderby'    => 'count',
                    'order'      => 'DESC',
                    'number'     => 6,
                )
            )
            : array();

        if (is_array($terms)) {
            foreach ($terms as $term) {
                if ($term instanceof WP_Term) {
                    $departments[] = array(
                        'name'  => $term->name,
                        'count' => (int) $term->count,
                        'url'   => add_query_arg(array('feuer_department' => $term->slug), $this->get_member_list_url()),
                    );
                }
            }
        }

        $recent = array();
        $recent_posts = ! $full ? array() : get_posts(
            array(
                'post_type'      => self::POST_TYPE,
                'post_status'    => array('publish', 'draft', 'pending', 'private', self::ARCHIVED_STATUS),
                'posts_per_page' => 5,
                'orderby'        => 'modified',
                'order'          => 'DESC',
                'no_found_rows'  => true,
            )
        );

        foreach ($recent_posts as $post) {
            $status_object = get_post_status_object($post->post_status);
            $recent[]      = array(
                'name'         => get_the_title($post),
                'status'       => $post->post_status,
                'status_label' => $status_object ? (string) $status_object->label : $post->post_status,
                'modified'     => (int) get_post_modified_time('U', true, $post),
                'edit_url'     => (string) get_edit_post_link($post->ID, 'url'),
                'thumb'        => (string) get_the_post_thumbnail_url($post, 'thumbnail'),
            );
        }

        $activity = array();
        if ($full && $can_settings && $this->logger instanceof Feuer_Mannschaft_Logger) {
            foreach ((array) $this->logger->get_logs(array('limit' => 6)) as $log) {
                if (! is_object($log)) {
                    continue;
                }

                $user       = ! empty($log->user_id) ? get_userdata((int) $log->user_id) : false;
                $activity[] = array(
                    'label'  => $this->logger->get_action_label((string) $log->action),
                    'entity' => (string) $log->entity_label,
                    'user'   => $user ? $user->display_name : 'System',
                    'time'   => (int) strtotime((string) $log->created_at),
                );
            }
        }

        $archives      = $can_settings ? $this->backup_manager->get_archives() : array();
        $update_status = $can_settings ? feuer_mannschaft_updater()->get_update_status(false) : array();

        return array(
            'active_count'      => $active,
            'archived_count'    => $archived,
            'draft_count'       => $drafts,
            'private_count'     => $private,
            'total_count'       => $active + $archived + $drafts + $private,
            'can_manage'        => $can_manage,
            'can_settings'      => $can_settings,
            'audit'             => $audit,
            'issue_counts'      => $issue_counts,
            'attention'         => $attention,
            'departments'       => $departments,
            'recent'            => $recent,
            'activity'          => $activity,
            'last_archive'      => ! empty($archives[0]) ? $archives[0] : array(),
            'archive_count'     => count($archives),
            'has_update'        => ! empty($update_status['has_update']),
            'remote_version'    => isset($update_status['remote_version']) ? (string) $update_status['remote_version'] : '',
            'installed_version' => FEUER_MANNSCHAFT_VERSION,
            'automatic_updates' => $this->are_automatic_updates_enabled(),
            'add_new_url'       => $this->get_add_new_url(),
            'list_url'          => $this->get_member_list_url(),
            'archived_url'      => add_query_arg(array('post_status' => self::ARCHIVED_STATUS), $this->get_member_list_url()),
            'drafts_url'        => add_query_arg(array('post_status' => 'draft'), $this->get_member_list_url()),
            'settings_url'      => admin_url('admin.php?page=feuer-mannschaft-settings'),
            'archives_url'      => admin_url('admin.php?page=feuer-mannschaft-settings&tab=archives'),
            'updates_url'       => admin_url('admin.php?page=feuer-mannschaft-settings&tab=updates'),
            'logs_url'          => admin_url('admin.php?page=feuer-mannschaft-settings&tab=logs'),
            'quality_url'       => admin_url('admin.php?page=feuer-mannschaft-quality'),
            'readiness_url'     => admin_url('admin.php?page=feuer-mannschaft-readiness'),
            'import_url'        => admin_url('admin.php?page=feuer-mannschaft-csv'),
            'run_audit_url'     => wp_nonce_url(admin_url('admin-post.php?action=feuer_complete_run_audit'), 'feuer_complete_run_audit'),
        );
    }


    public function redirect_to_member_list() {
        wp_safe_redirect($this->get_member_list_url());
        exit;
    }


    public function disable_block_editor($use_block_editor, $post_type) {
        if (self::POST_TYPE === $post_type && $this->is_member_request()) {
            return false;
        }

        return $use_block_editor;
    }


    public function disable_block_editor_for_post($use_block_editor, $post) {
        if ($post instanceof WP_Post && $this->is_feuer_mannschaft_post($post)) {
            return false;
        }

        return $use_block_editor;
    }


    public function filter_title_placeholder($placeholder, $post) {
        if ($post instanceof WP_Post && self::POST_TYPE === $post->post_type && ($this->is_feuer_mannschaft_post($post) || $this->is_member_request())) {
            return 'Der interne Titel wird automatisch aus Vorname und Nachname gebildet';
        }

        return $placeholder;
    }


    public function display_post_states($states, $post) {
        if (! $post instanceof WP_Post || ! $this->is_feuer_mannschaft_post($post)) {
            return $states;
        }

        $states['feuer_mannschaft'] = 'Mannschaft';

        if ('feuer_archived' === $post->post_status) {
            $states['feuer_archived'] = 'Archiviert';
        }

        return $states;
    }


    public function filter_row_actions($actions, $post) {
        if (! $post instanceof WP_Post || ! $this->is_feuer_mannschaft_post($post)) {
            return $actions;
        }

        unset($actions['delete'], $actions['trash']);

        if (! current_user_can('edit_post', $post->ID)) {
            return $actions;
        }

        if ('feuer_archived' === $post->post_status) {
            $actions['feuer_mannschaft_unarchive'] = $this->get_action_link_markup(
                $this->get_status_action_url('unarchive', $post->ID),
                'Aktivieren'
            );
        } elseif ('trash' !== $post->post_status) {
            $actions['feuer_mannschaft_archive'] = $this->get_action_link_markup(
                $this->get_status_action_url('archive', $post->ID),
                'Archivieren'
            );
        }

        if ($this->can_remove_member()) {
            $is_trashed = 'trash' === $post->post_status;
            $actions['feuer_mannschaft_delete'] = $this->get_action_link_markup(
                $this->get_status_action_url($is_trashed ? 'delete_permanently' : 'delete', $post->ID),
                $is_trashed ? __('Endgültig löschen', 'feuer-mannschaft') : __('In Papierkorb', 'feuer-mannschaft'),
                'submitdelete',
                $is_trashed
                    ? __('Dieses Profil unwiderruflich löschen? Diese Aktion kann nicht rückgängig gemacht werden.', 'feuer-mannschaft')
                    : __('Profil in den Papierkorb verschieben? Es kann innerhalb der WordPress-Aufbewahrungsfrist wiederhergestellt werden.', 'feuer-mannschaft')
            );
        }

        return $actions;
    }


    public function filter_bulk_actions($actions) {
        if (! $this->is_member_list_request()) {
            return $actions;
        }

        unset($actions['delete']);

        $actions['feuer_mannschaft_archive']   = 'Archivieren';
        $actions['feuer_mannschaft_unarchive'] = 'Aktivieren';

        return $actions;
    }


    public function handle_bulk_actions($redirect_to, $doaction, $post_ids) {
        if (! in_array($doaction, array('feuer_mannschaft_archive', 'feuer_mannschaft_unarchive'), true)) {
            return $redirect_to;
        }

        $target_status = 'feuer_mannschaft_archive' === $doaction ? 'feuer_archived' : 'publish';
        $count         = 0;
        $skipped       = 0;

        foreach ((array) $post_ids as $post_id) {
            $post_id = absint($post_id);
            if (! $post_id || ! $this->is_feuer_mannschaft_post($post_id) || ! current_user_can('edit_post', $post_id)) {
                continue;
            }

            if ('feuer_archived' === $target_status && '' === $this->get_member_exit_year($post_id)) {
                $skipped++;
                continue;
            }

            if ($this->update_member_status($post_id, $target_status)) {
                $count++;
            }
        }

        return add_query_arg(
            array(
                'feuer_mannschaft_profile' => 1,
                'feuer_mannschaft_notice' => 'feuer_mannschaft_archive' === $doaction ? 'archived' : 'unarchived',
                'feuer_mannschaft_count'  => $count,
                'feuer_mannschaft_skipped' => $skipped,
            ),
            $redirect_to
        );
    }


    public function register_meta_boxes() {
        if (! $this->is_member_edit_context()) {
            return;
        }

        foreach (array('post', self::POST_TYPE) as $screen_id) {
            foreach (array('feuer_mannschaft_service_history', 'feuer_mannschaft_extra', 'feuer-complete-structure', 'feuer-complete-visibility', 'feuer-complete-media', 'feuer-complete-seo', 'ft_seo_meta', 'feuer_departmentdiv', 'feuer_groupdiv', 'tagsdiv-feuer_specialty') as $optional_box_id) {
                add_filter('postbox_classes_' . $screen_id . '_' . $optional_box_id, array($this, 'collapse_optional_profile_metabox'));
            }
        }

        remove_meta_box('categorydiv', self::POST_TYPE, 'side');
        remove_meta_box('tagsdiv-post_tag', self::POST_TYPE, 'side');
        remove_meta_box('postexcerpt', self::POST_TYPE, 'normal');
        remove_meta_box('postdivrich', self::POST_TYPE, 'normal');
        remove_meta_box('postimagediv', self::POST_TYPE, 'side');
        remove_meta_box('commentstatusdiv', self::POST_TYPE, 'normal');
        remove_meta_box('commentsdiv', self::POST_TYPE, 'normal');
        remove_meta_box('trackbacksdiv', self::POST_TYPE, 'normal');
        // Theme hero controls do not belong to a member profile form.
        remove_meta_box('ff_hero', self::POST_TYPE, 'normal');
        remove_meta_box('ff_hero', self::POST_TYPE, 'side');

        add_meta_box('feuer_mannschaft_details', 'Profil', array($this, 'render_details_meta_box'), self::POST_TYPE, 'normal', 'high');
        add_meta_box('feuer_mannschaft_description_box', 'Beschreibung', array($this, 'render_description_meta_box'), self::POST_TYPE, 'normal', 'high');
        add_meta_box('feuer_mannschaft_service', 'Dienstgrad, Funktion, Ausbildung und Lehrgang', array($this, 'render_service_meta_box'), self::POST_TYPE, 'normal', 'high');

        if (! empty($this->get_enabled_contact_field_definitions())) {
            add_meta_box('feuer_mannschaft_contact', 'Kontakt', array($this, 'render_contact_meta_box'), self::POST_TYPE, 'normal', 'default');
        }

        add_meta_box('feuer_mannschaft_extra', 'Weitere Einstellungen', array($this, 'render_extra_meta_box'), self::POST_TYPE, 'normal', 'default');
        add_meta_box('feuer_mannschaft_service_history', 'Dienstverlauf', array($this, 'render_service_history_meta_box'), self::POST_TYPE, 'normal', 'default');
    }


    public function collapse_optional_profile_metabox($classes) {
        $classes = is_array($classes) ? $classes : array();
        if (! in_array('closed', $classes, true)) {
            $classes[] = 'closed';
        }

        return $classes;
    }


    public function render_service_history_meta_box($post) {
        $events = $this->get_service_history($post->ID);
        wp_nonce_field('feuer_mannschaft_save_service_history', 'feuer_mannschaft_service_history_nonce');
        echo $this->render_admin_template('service-history', array(
            'events'      => $events,
            'event_types' => $this->get_service_history_types(),
        )); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }


    public function add_post_form_enctype() {
        if ($this->is_member_edit_context()) {
            echo ' enctype="multipart/form-data"';
        }
    }


    public function enable_member_visual_editor($can_richedit) {
        return $this->is_member_edit_context() ? true : $can_richedit;
    }


    public function render_profile_description_editor($post) {
        if (! $post instanceof WP_Post || self::POST_TYPE !== $post->post_type) {
            return;
        }

        wp_editor(
            (string) $post->post_content,
            'feuer_mannschaft_description',
            array(
                'textarea_name' => 'content',
                'textarea_rows' => 10,
                'editor_height' => 220,
                'media_buttons' => false,
                'teeny'         => false,
                'tinymce'       => array(
                    'toolbar1' => 'formatselect,bold,italic,underline,blockquote,bullist,numlist,link,unlink,undo,redo,removeformat',
                    'toolbar2' => 'alignleft,aligncenter,alignright,hr,outdent,indent,forecolor,charmap,wp_help',
                ),
                'quicktags'     => false,
            )
        );
    }


    public function render_description_meta_box($post) {
        $this->render_profile_description_editor($post);
    }


    private function get_member_editor_context($post) {
        static $cache = array();
        if (isset($cache[$post->ID])) {
            return $cache[$post->ID];
        }

        $meta                    = $this->get_member_meta($post->ID);
        $custom_link             = $this->get_invite_url($post->ID);
        $exclude_from_count      = $this->is_excluded_from_member_count($post->ID);
        $choices                 = $this->get_category_choices($this->get_allowed_category_ids_or_null());
        $category_id             = $this->get_member_category_id($post->ID);
        $entry_year              = $this->normalize_entry_year($meta['entry_date']);
        $exit_year               = $this->normalize_entry_year(get_post_meta($post->ID, self::EXIT_YEAR_META, true));
        $current_year            = (int) wp_date('Y') + 1;
        $settings_url            = admin_url('admin.php?page=feuer-mannschaft-settings');
        $field_groups            = $this->get_field_option_groups();
        $enabled_contact_fields  = $this->get_enabled_contact_field_definitions();
        $choice_groups           = array();

        if (! $category_id && ! empty($choices)) {
            $category_id = (int) $choices[0]['term']->term_id;
        }

        foreach ($field_groups as $group_id => $group) {
            $selected_values = $this->get_member_field_values_by_group($meta, $group);
            $known_values    = $this->get_field_group_option_labels($group);
            $legacy_values   = array_values(array_diff($selected_values, $known_values));
            $display_options = isset($group['options']) && is_array($group['options']) ? $group['options'] : array();
            $seen_labels     = array();

            foreach ($legacy_values as $legacy_value) {
                array_unshift(
                    $display_options,
                    array(
                        'label'  => $legacy_value,
                        'url'    => '',
                        'legacy' => true,
                    )
                );
            }

            $display_options = array_values(
                array_filter(
                    array_map(
                        function ($option) use (&$seen_labels) {
                            if (! is_array($option)) {
                                return null;
                            }

                            $label = isset($option['label']) ? trim((string) $option['label']) : '';
                            if ('' === $label || isset($seen_labels[$label])) {
                                return null;
                            }

                            $seen_labels[$label] = true;
                            $option['label']     = $label;
                            $option['url']       = isset($option['url']) ? $this->sanitize_invite_url($option['url']) : '';
                            $option['legacy']    = ! empty($option['legacy']);

                            return $option;
                        },
                        $display_options
                    )
                )
            );

            $choice_groups[$group_id] = array_merge(
                $group,
                array(
                    'selected_values' => $selected_values,
                    'display_options' => $display_options,
                    'has_years'       => $this->is_training_field_group($group),
                    'field_name'      => 'custom' === $group['source']
                        ? 'feuer_mannschaft_meta[custom_fields][' . $group['custom_key'] . '][]'
                        : 'feuer_mannschaft_meta[' . $group['meta_key'] . '][]',
                    'switch_group'    => ! empty($group['multiple'])
                        ? ''
                        : 'feuer-mannschaft-' . ('custom' === $group['source'] ? $group['custom_key'] : $group['meta_key']),
                )
            );
        }

        // Kopfkarte im Editor: erstes Galeriefoto, sonst Beitragsbild, sonst Initialen.
        $header_gallery  = $this->get_member_gallery($post->ID);
        $header_photo_id = ! empty($header_gallery) ? absint(reset($header_gallery)) : absint(get_post_thumbnail_id($post->ID));
        $header_category = '';
        foreach ($choices as $choice) {
            if ((int) $choice['term']->term_id === (int) $category_id) {
                $header_category = $choice['term']->name;
                break;
            }
        }

        return $cache[$post->ID] = array(
            'header_photo'            => $header_photo_id ? (string) wp_get_attachment_image_url($header_photo_id, 'thumbnail') : '',
            'header_initials'         => $this->get_member_initials($post->ID),
            'header_category'         => $header_category,
            'meta'                    => $meta,
            'post'                    => $post,
            'profile_slug'            => (string) $post->post_name,
            'show_admin_note'         => $this->current_user_can_manage_member_admin_note(),
            'custom_link'             => $custom_link,
            'exclude_from_count'      => $exclude_from_count,
            'choices'                 => $choices,
            'category_id'             => $category_id,
            'entry_year'              => $entry_year,
            'exit_year'               => $exit_year,
            'exit_year_required'      => in_array((string) get_post_meta($post->ID, self::META_PREFIX . 'lifecycle', true), array('archived', 'offboarding'), true) || self::ARCHIVED_STATUS === $post->post_status,
            'current_year'            => $current_year,
            'settings_url'            => $settings_url,
            'choice_groups'           => $choice_groups,
            'enabled_contact_fields'  => $enabled_contact_fields,
            'contact_field_values'    => isset($meta['contact_fields']) ? $meta['contact_fields'] : array(),
            'training_years'          => $this->get_training_years($post->ID),
            'qualification_expiries'  => $this->sanitize_qualification_expiries(get_post_meta($post->ID, self::META_PREFIX . 'qualification_expiries', true)),
            'archive_reason'          => get_post_meta($post->ID, self::ARCHIVE_REASON_META, true),
            'service_end_date'        => get_post_meta($post->ID, self::SERVICE_END_DATE_META, true),
        );
    }


    public function render_details_meta_box($post) {
        wp_nonce_field('feuer_mannschaft_save_member', 'feuer_mannschaft_member_nonce');
        echo $this->render_admin_template('member-details', $this->get_member_editor_context($post)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }


    public function render_service_meta_box($post) {
        echo $this->render_admin_template('member-service', $this->get_member_editor_context($post)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }


    public function render_contact_meta_box($post) {
        echo $this->render_admin_template('member-contact', $this->get_member_editor_context($post)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }


    public function render_extra_meta_box($post) {
        echo $this->render_admin_template('member-extra', $this->get_member_editor_context($post)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }


    public function render_categories_meta_box($post) {
        $selected = wp_get_post_categories($post->ID, array('fields' => 'ids'));
        $choices  = $this->get_category_choices($this->get_allowed_category_ids_or_null());

        echo $this->render_admin_template(
            'member-categories',
            array(
                'selected' => $selected,
                'choices'  => $choices,
            )
        ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }


    public function render_gallery_meta_box($post) {
        $gallery                = $this->get_member_gallery($post->ID);
        $settings               = $this->get_settings();
        $name                   = $this->get_member_display_name($post->ID);
        $default_image_id       = $this->get_default_profile_image_id();
        $default_image_active   = $this->is_member_using_managed_default_image($post->ID);
        $default_image_opted_out = $this->is_member_default_image_opted_out($post->ID);

        echo $this->render_admin_template(
            'member-gallery',
            array(
                'gallery'                => $gallery,
                'settings'               => $settings,
                'name'                   => $name,
                'default_image_id'       => $default_image_id,
                'default_image_active'   => $default_image_active,
                'default_image_opted_out'=> $default_image_opted_out,
            )
        ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }


    public function render_submitbox_actions() {
        global $post;

        if (! $post instanceof WP_Post || ! $this->is_feuer_mannschaft_post($post)) {
            return;
        }

        if (empty($post->ID) || 'auto-draft' === $post->post_status) {
            return;
        }

        if (! current_user_can('edit_post', $post->ID)) {
            return;
        }

        $is_archived = 'feuer_archived' === $post->post_status;
        $label       = $is_archived ? 'Status: archiviert' : 'Status: aktiv';
        $button_text = $is_archived ? 'Eintrag aktivieren' : 'Eintrag archivieren';
        $button_url  = $this->get_status_action_url($is_archived ? 'unarchive' : 'archive', $post->ID);
        $delete_url  = $this->can_remove_member() ? $this->get_status_action_url('delete', $post->ID) : '';

        echo $this->render_admin_template(
            'member-submitbox',
            array(
                'label'       => $label,
                'button_text' => $button_text,
                'button_url'  => $button_url,
                'delete_url'  => $delete_url,
                'can_remove'  => (bool) $delete_url,
            )
        ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }


    public function handle_archive_request() {
        $this->handle_status_request('archive');
    }


    public function handle_unarchive_request() {
        $this->handle_status_request('unarchive');
    }


    public function render_admin_notice() {
        $screen = get_current_screen();

        if (! $screen || ! $this->is_feuer_mannschaft_admin_context()) {
            return;
        }

        $save_error_notice = $this->get_member_save_error_notice();
        if (! empty($save_error_notice)) {
            echo $this->render_admin_template(
                'notice',
                array(
                    'type'    => 'error',
                    'message' => $save_error_notice,
                )
            ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }

        if (! isset($_GET['feuer_mannschaft_notice'])) {
            return;
        }

        $notice = sanitize_key(wp_unslash($_GET['feuer_mannschaft_notice']));
        $count  = isset($_GET['feuer_mannschaft_count']) ? absint(wp_unslash($_GET['feuer_mannschaft_count'])) : 1;
        $skipped = isset($_GET['feuer_mannschaft_skipped']) ? absint(wp_unslash($_GET['feuer_mannschaft_skipped'])) : 0;

        if ('archived' === $notice && $skipped > 0) {
            echo $this->render_admin_template(
                'notice',
                array(
                    'type'    => 'warning',
                    'message' => 1 === $skipped
                        ? '1 Mitglied wurde nicht archiviert, weil das Endjahr fehlt. Bitte im Profil neben dem Eintrittsjahr eintragen.'
                        : sprintf('%d Mitglieder wurden nicht archiviert, weil das Endjahr fehlt. Bitte im Profil neben dem Eintrittsjahr eintragen.', $skipped),
                )
            ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            if (0 === $count) {
                return;
            }
        }

        if ('archived' === $notice) {
            $message = 1 === $count ? 'Mitglied wurde archiviert.' : sprintf('%d Mitglieder wurden archiviert.', $count);
        } elseif ('unarchived' === $notice) {
            $message = 1 === $count ? 'Mitglied ist wieder aktiv.' : sprintf('%d Mitglieder wurden aktiviert.', $count);
        } elseif ('deleted' === $notice) {
            $message = 1 === $count ? 'Profil wurde endgültig entfernt.' : sprintf('%d Profile wurden endgültig entfernt.', $count);
        } elseif ('trashed' === $notice) {
            $message = 1 === $count ? 'Profil wurde in den Papierkorb verschoben.' : sprintf('%d Profile wurden in den Papierkorb verschoben.', $count);
        } else {
            return;
        }

        echo $this->render_admin_template(
            'notice',
            array(
                'type'    => 'success',
                'message' => $message,
            )
        );
    }


    public function enqueue_admin_assets() {
        $is_feuer_mannschaft_context = $this->is_feuer_mannschaft_admin_context();
        $is_mentions_context   = $this->mentions instanceof Feuer_Mannschaft_Mentions && $this->mentions->is_editor_context();

        if (! $is_feuer_mannschaft_context && ! $is_mentions_context) {
            return;
        }

        if ($this->is_settings_screen()) {
            wp_enqueue_media();
        }

        $admin_css_path = FEUER_MANNSCHAFT_PLUGIN_DIR . 'assets/css/admin.css';
        $admin_js_path  = FEUER_MANNSCHAFT_PLUGIN_DIR . 'assets/js/admin.js';
        $admin_css_version = file_exists($admin_css_path) ? (string) filemtime($admin_css_path) : FEUER_MANNSCHAFT_VERSION;
        $admin_js_version  = file_exists($admin_js_path) ? (string) filemtime($admin_js_path) : FEUER_MANNSCHAFT_VERSION;

        wp_enqueue_style(
            'feuer-mannschaft-admin',
            FEUER_MANNSCHAFT_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            $admin_css_version
        );

        wp_enqueue_script(
            'feuer-mannschaft-admin',
            FEUER_MANNSCHAFT_PLUGIN_URL . 'assets/js/admin.js',
            array(),
            $admin_js_version,
            true
        );

        wp_localize_script(
            'feuer-mannschaft-admin',
            'feuerMannschaftAdminData',
            array(
                'addNewUrl'           => $this->get_add_new_url(),
                'mentions'            => $is_mentions_context ? $this->mentions->get_editor_assets_data() : array(),
                'defaultProfileImage' => array(
                    'chooseLabel' => 'Standardfoto auswählen',
                    'replaceLabel' => 'Standardfoto ersetzen',
                    'removeLabel' => 'Standardfoto entfernen',
                    'emptyNotice' => 'Noch kein Standardfoto ausgewählt.',
                    'frameTitle' => 'Standardfoto auswählen',
                    'frameButton' => 'Dieses Foto verwenden',
                ),
            )
        );

    }


    public function filter_admin_columns($columns) {
        if (! $this->is_member_list_request()) {
            return $columns;
        }

        if (function_exists('wp_is_mobile') && wp_is_mobile()) {
            return array(
                'cb'         => isset($columns['cb']) ? $columns['cb'] : '',
                'title'      => 'Mitglied',
                'member_id'  => 'ID',
                'categories' => isset($columns['categories']) ? $columns['categories'] : 'Kategorie',
            );
        }

        return array(
            'cb'         => isset($columns['cb']) ? $columns['cb'] : '',
            'thumb'      => 'Foto',
            'title'      => 'Mitglied',
            'member_id'  => 'ID',
            'category'   => 'Kategorie',
            'rank'       => 'Dienstgrad',
            'sort_order' => 'Position',
            'date'       => isset($columns['date']) ? $columns['date'] : 'Datum',
        );
    }


    public function render_admin_column($column, $post_id) {
        if (! $this->is_feuer_mannschaft_post($post_id)) {
            return;
        }

        $meta = $this->get_member_meta($post_id);

        if ('thumb' === $column) {
            $gallery = $this->get_member_gallery($post_id);
            if (! empty($gallery)) {
                echo wp_get_attachment_image($gallery[0], array(72, 72)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            } elseif ($this->get_default_profile_image_id()) {
                echo $this->get_default_profile_image_markup(array(72, 72), 'feuer-mannschaft-admin-default-thumb'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            } else {
                echo $this->render_admin_template('no-photo'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            }
        }

        if ('rank' === $column) {
            echo esc_html($meta['rank']);
        }

        if ('member_id' === $column) {
            echo '<code>' . esc_html((string) absint($post_id)) . '</code>';
        }

        if ('category' === $column) {
            $term = $this->get_member_category_id($post_id) ? get_category($this->get_member_category_id($post_id)) : null;
            echo $term instanceof WP_Term ? esc_html($term->name) : '&mdash;'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }

        if ('sort_order' === $column) {
            echo esc_html((string) $meta['sort_order']);
        }
    }


    private function get_status_action_url($action, $post_id) {
        $allowed_actions = array('archive', 'unarchive', 'delete', 'delete_permanently');
        $action = in_array($action, $allowed_actions, true) ? $action : 'archive';

        return wp_nonce_url(
            admin_url(
                sprintf(
                    'admin.php?action=feuer_mannschaft_%1$s&post=%2$d',
                    $action,
                    absint($post_id)
                )
            ),
            'feuer_mannschaft_' . $action . '_' . absint($post_id)
        );
    }


    private function handle_status_request($action) {
        $action  = 'unarchive' === $action ? 'unarchive' : 'archive';
        $post_id = isset($_GET['post']) ? absint(wp_unslash($_GET['post'])) : 0;

        if (! $post_id || ! $this->is_feuer_mannschaft_post($post_id)) {
            wp_die('Ungültiges Mannschaft-Profil.');
        }

        if (! current_user_can('edit_post', $post_id)) {
            wp_die('Sie haben keine Berechtigung für diese Aktion.');
        }

        check_admin_referer('feuer_mannschaft_' . $action . '_' . $post_id);

        $target_status = 'archive' === $action ? 'feuer_archived' : 'publish';
        if ('archive' === $action && '' === $this->get_member_exit_year($post_id)) {
            set_transient('feuer_mannschaft_workflow_notice_' . get_current_user_id(), 'Bitte zuerst das Endjahr neben dem Eintrittsjahr eintragen und dann archivieren.', 60);
            wp_safe_redirect(add_query_arg('feuer_mannschaft_exit_year_missing', 1, get_edit_post_link($post_id, 'url')));
            exit;
        }
        if (! $this->update_member_status($post_id, $target_status)) {
            $missing_fields = get_transient('feuer_mannschaft_publish_validation_' . get_current_user_id());
            if ('unarchive' === $action && is_array($missing_fields) && $missing_fields) {
                wp_safe_redirect(get_edit_post_link($post_id, 'url'));
                exit;
            }
            wp_die('Der Mitgliedsstatus konnte nicht geändert werden. Bitte laden Sie die Seite neu und versuchen Sie es erneut.');
        }

        wp_safe_redirect(
            add_query_arg(
                array(
                    'feuer_mannschaft_profile' => 1,
                    'feuer_mannschaft_notice'  => 'archive' === $action ? 'archived' : 'unarchived',
                    'feuer_mannschaft_count'   => 1,
                ),
                $this->get_member_list_url()
            )
        );
        exit;
    }

    public function handle_delete_request() {
        $post_id = isset($_GET['post']) ? absint(wp_unslash($_GET['post'])) : 0;

        if (! $post_id || ! $this->is_feuer_mannschaft_post($post_id)) {
            wp_die('Ungültiges Mannschaft-Profil.');
        }

        if (! $this->can_remove_member()) {
            wp_die('Nur die Hauptadministration darf Mannschaft-Profile entfernen.');
        }

        check_admin_referer('feuer_mannschaft_delete_' . $post_id);

        $member_name = $this->get_member_display_name($post_id);
        $gallery_ids = $this->get_member_gallery($post_id);
        $cache_urls  = $this->get_member_cache_urls(array($post_id));
        $trashed = wp_trash_post($post_id);

        if (! $trashed) {
            wp_die('Das Profil konnte nicht in den Papierkorb verschoben werden.');
        }

        $this->logger->log(
            'member_trashed',
            'member',
            $post_id,
            $member_name,
            array(
                array(
                    'message' => 'Profil wurde in den Papierkorb verschoben.',
                ),
            )
        );

        $this->purge_plugin_cache('member_trashed', array($post_id), $gallery_ids, $cache_urls);

        wp_safe_redirect(
            add_query_arg(
                array(
                    'feuer_mannschaft_profile' => 1,
                    'feuer_mannschaft_notice'  => 'trashed',
                    'feuer_mannschaft_count'   => 1,
                ),
                $this->get_member_list_url()
            )
        );
        exit;
    }


    public function handle_permanent_delete_request() {
        $post_id = isset($_GET['post']) ? absint(wp_unslash($_GET['post'])) : 0;

        if (! $post_id || ! $this->is_feuer_mannschaft_post($post_id) || 'trash' !== get_post_status($post_id)) {
            wp_die('Nur Profile im Papierkorb können endgültig gelöscht werden.');
        }

        if (! $this->can_remove_member()) {
            wp_die('Nur die Hauptadministration darf Mannschaft-Profile endgültig löschen.');
        }

        check_admin_referer('feuer_mannschaft_delete_permanently_' . $post_id);

        $gallery_ids = $this->get_member_gallery($post_id);
        $cache_urls  = $this->get_member_cache_urls(array($post_id));
        $deleted     = wp_delete_post($post_id, true);

        if (! $deleted) {
            wp_die('Das Profil konnte nicht endgültig gelöscht werden.');
        }

        // The name is not logged again: the deletion protocol (Löschbestätigungen) keeps it for the confirmation letter.
        $this->logger->log('member_deleted', 'member', $post_id, 'Gelöschtes Profil #' . $post_id, array(array('message' => 'Profil endgültig aus dem Papierkorb gelöscht.')));
        $this->purge_plugin_cache('member_deleted', array(), $gallery_ids, $cache_urls);

        wp_safe_redirect(add_query_arg(array('feuer_mannschaft_profile' => 1, 'feuer_mannschaft_notice' => 'deleted', 'feuer_mannschaft_count' => 1), $this->get_member_list_url()));
        exit;
    }


    private function get_action_link_markup($url, $label, $class_name = '', $confirm_message = '') {
        return $this->render_admin_template(
            'action-link',
            array(
                'url'             => (string) $url,
                'label'           => (string) $label,
                'class_name'      => (string) $class_name,
                'confirm_message' => (string) $confirm_message,
            )
        );
    }


    private function set_member_save_error_notice($message) {
        $user_id = get_current_user_id();
        if ($user_id <= 0) {
            return;
        }

        set_transient(
            'feuer_mannschaft_member_save_error_' . $user_id,
            sanitize_text_field((string) $message),
            MINUTE_IN_SECONDS * 5
        );
    }


    private function get_member_save_error_notice() {
        $user_id = get_current_user_id();
        if ($user_id <= 0) {
            return '';
        }

        $key     = 'feuer_mannschaft_member_save_error_' . $user_id;
        $message = get_transient($key);

        if (! is_string($message) || '' === $message) {
            return '';
        }

        delete_transient($key);

        return $message;
    }


    private function is_member_list_request() {
        global $pagenow;

        if (! is_admin() || 'edit.php' !== $pagenow) {
            return false;
        }

        $post_type = isset($_GET['post_type']) ? sanitize_key(wp_unslash($_GET['post_type'])) : self::POST_TYPE;

        return self::POST_TYPE === $post_type && $this->is_member_request();
    }


    private function is_member_edit_context() {
        global $post, $pagenow;

        if (! is_admin() || ! in_array($pagenow, array('post.php', 'post-new.php'), true)) {
            return false;
        }

        if ('post-new.php' === $pagenow) {
            $post_type = isset($_GET['post_type']) ? sanitize_key(wp_unslash($_GET['post_type'])) : self::POST_TYPE;

            return self::POST_TYPE === $post_type && $this->is_member_request();
        }

        if ($post instanceof WP_Post && $this->is_feuer_mannschaft_post($post)) {
            return true;
        }

        $post_id = isset($_GET['post']) ? absint(wp_unslash($_GET['post'])) : 0;

        return $post_id > 0 && $this->is_feuer_mannschaft_post($post_id);
    }


    private function is_settings_screen() {
        return is_admin() && isset($_GET['page']) && 'feuer-mannschaft-settings' === sanitize_key(wp_unslash($_GET['page']));
    }


    private function is_dashboard_screen() {
        return is_admin() && isset($_GET['page']) && in_array(
            sanitize_key(wp_unslash($_GET['page'])),
            array('feuer-mannschaft', 'feuer-mannschaft-csv', 'feuer-mannschaft-quality', 'feuer-mannschaft-automation', 'feuer-mannschaft-readiness', Feuer_Mannschaft_Deletion_Report::PAGE_SLUG),
            true
        );
    }


    private function is_feuer_mannschaft_admin_context() {
        return is_admin() && ($this->is_member_list_request() || $this->is_member_edit_context() || $this->is_settings_screen() || $this->is_dashboard_screen());
    }


    private function get_member_list_url() {
        return admin_url($this->get_member_list_menu_slug());
    }


    private function get_add_new_url() {
        return admin_url($this->get_add_new_menu_slug());
    }


    private function get_member_list_menu_slug() {
        return 'edit.php?post_type=' . self::POST_TYPE . '&feuer_mannschaft_profile=1';
    }


    private function get_add_new_menu_slug() {
        return 'post-new.php?post_type=' . self::POST_TYPE . '&feuer_mannschaft_profile=1';
    }


    private function can_remove_member() {
        if (is_multisite()) {
            return is_super_admin();
        }

        return current_user_can('manage_options')
            && current_user_can('activate_plugins')
            && current_user_can('delete_users');
    }


    private function can_remove_member_by_user($user_id) {
        if (is_multisite()) {
            return is_super_admin($user_id);
        }

        return user_can($user_id, 'manage_options')
            && user_can($user_id, 'activate_plugins')
            && user_can($user_id, 'delete_users');
    }


    public function filter_admin_body_class($classes) {
        if ($this->is_member_list_request()) {
            $classes .= ' feuer-mannschaft-profile-list';
        }

        if ($this->is_member_edit_context()) {
            $classes .= ' feuer-mannschaft-profile-screen';
        }

        if ($this->is_settings_screen()) {
            $classes .= ' feuer-mannschaft-settings-screen';
        }

        if ($this->is_dashboard_screen()) {
            $classes .= ' feuer-mannschaft-dashboard-screen';
        }

        return trim($classes);
    }


    public function filter_parent_file($parent_file) {
        if ($this->is_feuer_mannschaft_admin_context()) {
            return 'feuer-mannschaft';
        }

        return $parent_file;
    }


    public function filter_submenu_file($submenu_file) {
        global $pagenow;

        if ($this->is_settings_screen()) {
            return 'feuer-mannschaft-settings';
        }

        if ($this->is_dashboard_screen()) {
            return sanitize_key(wp_unslash($_GET['page']));
        }

        if ($this->is_member_list_request()) {
            return $this->get_member_list_menu_slug();
        }

        if ($this->is_member_edit_context()) {
            return 'post-new.php' === $pagenow ? $this->get_add_new_menu_slug() : $this->get_member_list_menu_slug();
        }

        return $submenu_file;
    }


    public function filter_revision_author_display_name($display_name, $user_id = 0, $original_user_id = 0) {
        if (! $this->is_revision_author_context()) {
            return $display_name;
        }

        $target_user_id = absint($user_id ? $user_id : $original_user_id);

        return $this->get_preferred_revision_author_name($target_user_id, $display_name);
    }


    public function filter_revision_author_name($display_name, $user_id = 0) {
        if (! $this->is_revision_author_context()) {
            return $display_name;
        }

        return $this->get_preferred_revision_author_name(absint($user_id), $display_name);
    }


    public function filter_revision_author_data_for_js($revision_data, $revision = null, $post = null) {
        unset($post);

        if (! is_array($revision_data) || ! $this->is_revision_author_context()) {
            return $revision_data;
        }

        $user_id = 0;

        if ($revision instanceof WP_Post) {
            $user_id = (int) $revision->post_author;
        } elseif (isset($revision_data['author']['id'])) {
            $user_id = absint($revision_data['author']['id']);
        }

        if ($user_id > 0) {
            if (! isset($revision_data['author']) || ! is_array($revision_data['author'])) {
                $revision_data['author'] = array();
            }

            $revision_data['author']['name'] = $this->get_preferred_revision_author_name(
                $user_id,
                isset($revision_data['author']['name']) ? (string) $revision_data['author']['name'] : ''
            );
        }

        return $revision_data;
    }


    public function filter_delete_caps($caps, $cap, $user_id, $args) {
        if ('delete_post' !== $cap || empty($args[0])) {
            return $caps;
        }

        $post_id = absint($args[0]);

        if (! $post_id || ! $this->is_feuer_mannschaft_post($post_id)) {
            return $caps;
        }

        return $this->can_remove_member_by_user($user_id) ? $caps : array('do_not_allow');
    }


    private function is_revision_author_context() {
        if (! is_admin() && ! wp_doing_ajax()) {
            return false;
        }

        global $pagenow;

        if (! in_array($pagenow, array('post.php', 'revision.php', 'admin-ajax.php'), true)) {
            return false;
        }

        if ('post.php' === $pagenow && $this->is_member_request()) {
            return true;
        }

        $post_id = $this->get_revision_context_post_id();

        return $post_id > 0 && $this->is_feuer_mannschaft_post($post_id);
    }


    private function get_revision_context_post_id() {
        foreach (array('post', 'post_id', 'post_ID', 'revision', 'revision_id', 'from', 'to') as $key) {
            if (empty($_REQUEST[$key])) {
                continue;
            }

            $post_id = absint(wp_unslash($_REQUEST[$key]));

            if (! $post_id) {
                continue;
            }

            $parent_id = wp_is_post_revision($post_id);

            return $parent_id ? (int) $parent_id : (int) $post_id;
        }

        return 0;
    }


    private function get_preferred_revision_author_name($user_id, $fallback = '') {
        $user_id = absint($user_id);

        if (! $user_id) {
            return (string) $fallback;
        }

        $user = get_userdata($user_id);

        if (! $user instanceof WP_User) {
            return (string) $fallback;
        }

        $first_name = trim((string) $user->first_name);
        $last_name  = trim((string) $user->last_name);
        $full_name  = trim($first_name . ' ' . $last_name);

        if ('' !== $full_name) {
            return $full_name;
        }

        if (! empty($user->display_name)) {
            return (string) $user->display_name;
        }

        if (! empty($user->user_login)) {
            return (string) $user->user_login;
        }

        return (string) $fallback;
    }

    /**
     * Developer credit in the admin footer of every Feuer-Mannschaft screen.
     */
    public function filter_admin_footer_text($text) {
        if (! $this->is_feuer_mannschaft_admin_context()) {
            return $text;
        }

        return $this->get_credit_markup();
    }


    public function filter_admin_footer_version($text) {
        if (! $this->is_feuer_mannschaft_admin_context()) {
            return $text;
        }

        return esc_html(sprintf('Feuer-Mannschaft %s', FEUER_MANNSCHAFT_VERSION));
    }


    /**
     * Adds the developer and documentation links below the plugin description in "Plugins".
     */
    public function filter_plugin_row_meta($links, $file) {
        if (plugin_basename(FEUER_MANNSCHAFT_PLUGIN_FILE) !== $file) {
            return $links;
        }

        $links[] = sprintf(
            'Entwickelt von <a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
            esc_url(self::AUTHOR_URI),
            esc_html(self::AUTHOR_NAME)
        );
        $links[] = sprintf(
            '<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
            esc_url('https://wdmin.com/'),
            esc_html__('Dokumentation', 'feuer-mannschaft')
        );

        return $links;
    }


    /**
     * "Feuer-Mannschaft · entwickelt von Walter Färber · wdmin.com" with links (escaped HTML).
     */
    public function get_credit_markup() {
        return sprintf(
            '<span class="fm-credit">Feuer-Mannschaft · entwickelt von <a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a> · <a href="%1$s" target="_blank" rel="noopener noreferrer">wdmin.com</a></span>',
            esc_url(self::AUTHOR_URI),
            esc_html(self::AUTHOR_NAME)
        );
    }


    private function get_credit_comment() {
        return sprintf("<!-- Feuer-Mannschaft %s · entwickelt von %s · %s -->\n", FEUER_MANNSCHAFT_VERSION, self::AUTHOR_NAME, self::AUTHOR_URI);
    }
}
