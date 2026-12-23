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
require_once __DIR__ . '/plugin/trait-feuer-mannschaft-plugin-admin.php';
require_once __DIR__ . '/plugin/trait-feuer-mannschaft-plugin-settings.php';
require_once __DIR__ . '/plugin/trait-feuer-mannschaft-plugin-frontend.php';
require_once __DIR__ . '/plugin/trait-feuer-mannschaft-plugin-media.php';
require_once __DIR__ . '/plugin/trait-feuer-mannschaft-plugin-migrations.php';

class Feuer_Mannschaft_Plugin {
    use Feuer_Mannschaft_Plugin_Admin;
    use Feuer_Mannschaft_Plugin_Settings;
    use Feuer_Mannschaft_Plugin_Frontend;
    use Feuer_Mannschaft_Plugin_Media;
    use Feuer_Mannschaft_Plugin_Migrations;

    const OPTION_KEY       = 'feuer_mannschaft_settings';
    const POST_TYPE        = 'feuer_mannschaft';
    const LEGACY_POST_TYPE = 'feuer_mannschaft_member';
    const LEGACY_POST_TYPE_TRUNCATED = 'feuer_mannschaft_mem';
    const LEGACY_POST_TYPE_REPAIR_OPTION = 'feuer_mannschaft_legacy_cpt_repaired_2_4_1';
    const ARCHIVED_STATUS  = 'feuer_archived';
    const ARCHIVED_STATUS_MIGRATION_OPTION = 'feuer_mannschaft_archived_status_migrated';
    const PROFILE_POST_MIGRATION_OPTION = 'feuer_mannschaft_profiles_to_cpt_migrated';
    const ARCHIVE_TEMPLATE_DEFAULT_MIGRATION_OPTION = 'feuer_mannschaft_archive_template_default_migrated_2_4_8';
    const OLD_PERMALINK_META = '_feuer_mannschaft_old_permalink';
    const PROFILE_META     = '_feuer_mannschaft_profile';
    const GALLERY_META     = '_feuer_mannschaft_gallery';
    const SERVICE_HISTORY_META = '_feuer_mannschaft_service_history';
    const ARCHIVE_REASON_META = '_feuer_mannschaft_archive_reason';
    const SERVICE_END_DATE_META = '_feuer_mannschaft_service_end_date';
    const EXIT_YEAR_META = '_feuer_mannschaft_exit_year';
    const META_PREFIX      = '_feuer_mannschaft_';
    /**
     * Capabilities used by the admin screens (one place, see DOKUMENTATION.md "Rechte").
     * CAP_EDIT: profiles, overview, widget (Administrator, Mannschaft-Redakteur).
     * CAP_MANAGE: tool pages such as import, data quality, automation (Administrator).
     * CAP_SETTINGS: plugin settings, backups, logs, updates (Administrator).
     */
    const CAP_EDIT         = 'edit_feuer_members';
    const CAP_MANAGE       = 'manage_feuer_members';
    const CAP_SETTINGS     = 'manage_options';
    /** Developer credit shown in the admin footer, plugin list, dashboard and docs. */
    const AUTHOR_NAME      = 'Walter Färber';
    const AUTHOR_URI       = 'https://wdmin.com/';
    const MEMBER_UPLOAD_SUBDIR = 'feuer-mannschaft';
    const BACKUP_UPLOAD_SUBDIR = 'feuer-mannschaft-backups';
    const BACKUP_TEMP_PREFIX = 'feuer-mannschaft-backups-tmp-';
    const MIGRATION_OPTION = 'feuer_mannschaft_legacy_cpt_migrated';
    const CATEGORY_SYNC_OPTION = 'feuer_mannschaft_category_hierarchy_synced';
    const LIGHT_CARD_DEFAULTS_MIGRATION_OPTION = 'feuer_mannschaft_light_card_defaults_migrated_2_4_26';
    const FIELD_RESET_OPTION = 'feuer_mannschaft_member_field_values_reset_2_1_1';
    const FIELD_PENDING_REPLACEMENTS_TRANSIENT = 'feuer_mannschaft_field_pending_replacements_';
    const DEFAULT_IMAGE_MANAGED_META = '_feuer_mannschaft_default_image_managed';
    const DEFAULT_IMAGE_OPT_OUT_META = '_feuer_mannschaft_default_image_opt_out';
    const DEFAULT_IMAGE_SYNC_OPTION = 'feuer_mannschaft_default_images_synced_2_1_15';
    const COMMENTS_SYNC_OPTION = 'feuer_mannschaft_comments_closed_2_1_16';
    const ENTRY_TYPE_META   = '_feuer_mannschaft_entry_type';
    const INVITE_URL_META   = '_feuer_mannschaft_invite_url';
    const EXCLUDE_FROM_COUNT_META = '_feuer_mannschaft_exclude_from_count';

    private static $instance = null;
    private $syncing_title          = false;
    private $template_choices_cache = array();
    private $shortcode_page_ids_cache = null;
    private $shortcode_card_context = null;
    private $cache_purge_running    = false;
    private $name_display_format_cache = null;
    private $logger                 = null;
    private $mentions               = null;
    private $backup_manager         = null;
    private $deletion_report        = null;

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public static function activate() {
        $plugin = self::instance();
        $plugin->logger->maybe_install();
        $plugin->maybe_create_default_settings_option();
        $plugin->ensure_required_storage();
        $plugin->backup_manager->schedule_auto_backup();
        $plugin->migrate_archived_status();
        $plugin->register_post_status();
        $plugin->register_member_taxonomies();
        flush_rewrite_rules();
    }

    public static function deactivate() {
        wp_clear_scheduled_hook('feuer_mannschaft_prune_logs');
        wp_clear_scheduled_hook('feuer_mannschaft_daily_audit');
        wp_clear_scheduled_hook('feuer_mannschaft_weekly_report');
        wp_clear_scheduled_hook(Feuer_Mannschaft_Backup_Manager::AUTO_HOOK);
        flush_rewrite_rules();
    }

    public function ensure_required_storage() {
        $this->ensure_member_upload_storage();
        $this->backup_manager->ensure_storage(true);
    }

    private function __construct() {
        $this->logger         = new Feuer_Mannschaft_Logger();
        $this->mentions       = new Feuer_Mannschaft_Mentions($this->logger);
        $this->backup_manager = new Feuer_Mannschaft_Backup_Manager($this->logger);

        $this->mentions->register_hooks();
        $this->backup_manager->register_hooks();
        $this->deletion_report = new Feuer_Mannschaft_Deletion_Report($this->logger);
        $this->deletion_report->register_hooks();

        add_action('init', array($this, 'migrate_archived_status'), 4);
        add_action('init', array($this, 'register_post_status'), 5);
        add_action('init', array($this, 'register_member_taxonomies'), 6);
        add_action('init', array($this, 'maybe_migrate_light_card_defaults'), 8);
        add_action('init', array($this, 'maybe_set_default_archive_template'), 7);
        add_action('init', array($this, 'migrate_profiles_to_post_type'), 20);
        add_action('admin_menu', array($this, 'register_admin_menu'), 20);
        add_action('wp_dashboard_setup', array($this, 'register_dashboard_widget'));
        add_filter('admin_footer_text', array($this, 'filter_admin_footer_text'), 20);
        add_filter('update_footer', array($this, 'filter_admin_footer_version'), 20);
        add_filter('plugin_row_meta', array($this, 'filter_plugin_row_meta'), 10, 2);
        add_action('admin_init', array($this->logger, 'maybe_install'));
        add_action('updated_option', array($this, 'maybe_purge_settings_cache'), 10, 3);
        add_action('admin_init', array($this, 'maybe_migrate_legacy_members'), 20);
        add_action('admin_init', array($this, 'maybe_sync_member_category_hierarchy'), 25);
        add_action('admin_init', array($this, 'maybe_reset_member_field_values'), 30);
        add_action('admin_init', array($this, 'maybe_sync_default_profile_images'), 35);
        add_action('admin_init', array($this, 'maybe_sync_member_comments'), 40);
        // Remove core editor boxes after WordPress and other integrations register them.
        add_action('add_meta_boxes', array($this, 'register_meta_boxes'), PHP_INT_MAX);
        add_action('post_edit_form_tag', array($this, 'add_post_form_enctype'));
        add_action('save_post_' . self::POST_TYPE, array($this, 'save_member'), 10, 3);
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_action_feuer_mannschaft_archive', array($this, 'handle_archive_request'));
        add_action('admin_action_feuer_mannschaft_unarchive', array($this, 'handle_unarchive_request'));
        add_action('admin_action_feuer_mannschaft_delete', array($this, 'handle_delete_request'));
        add_action('admin_action_feuer_mannschaft_delete_permanently', array($this, 'handle_permanent_delete_request'));
        add_action('admin_post_feuer_mannschaft_check_updates', array($this, 'handle_update_check_request'));
        add_action('admin_post_feuer_mannschaft_cleanup_orphan_media', array($this, 'handle_cleanup_orphan_media_request'));
        add_action('admin_post_feuer_mannschaft_save_log_retention', array($this, 'handle_save_log_retention'));
        add_action('admin_post_feuer_mannschaft_export_logs', array($this, 'handle_export_logs_request'));
        add_action('init', array($this, 'schedule_log_pruning'), 30);
        add_action('feuer_mannschaft_prune_logs', array($this, 'prune_logs'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));
        add_action('post_submitbox_misc_actions', array($this, 'render_submitbox_actions'));
        add_action('admin_notices', array($this, 'render_admin_notice'));
        add_action('pre_get_posts', array($this, 'tune_member_queries'));
        add_action('template_redirect', array($this, 'maybe_redirect_default_single_template_url'), 5);
        add_action('template_redirect', array($this, 'maybe_redirect_legacy_profile_url'), 1);
        add_action('template_redirect', array($this, 'maybe_block_archived_member_access'));
        add_filter('template_include', array($this, 'template_include'));
        add_filter('the_title', array($this, 'filter_frontend_member_title'), 20, 2);
        add_filter('pre_get_document_title', array($this, 'filter_frontend_document_title'), 999);
        add_filter('get_the_author_display_name', array($this, 'filter_revision_author_display_name'), 10, 3);
        add_filter('the_author', array($this, 'filter_revision_author_name'), 10, 2);
        add_filter('wp_prepare_revision_for_js', array($this, 'filter_revision_author_data_for_js'), 10, 3);
        add_filter('body_class', array($this, 'filter_frontend_body_class'));
        add_filter('admin_body_class', array($this, 'filter_admin_body_class'));
        add_filter('parent_file', array($this, 'filter_parent_file'));
        add_filter('submenu_file', array($this, 'filter_submenu_file'));
        add_filter('map_meta_cap', array($this, 'filter_delete_caps'), 10, 4);
        add_filter('use_block_editor_for_post_type', array($this, 'disable_block_editor'), 10, 2);
        add_filter('use_block_editor_for_post', array($this, 'disable_block_editor_for_post'), 10, 2);
        add_filter('user_can_richedit', array($this, 'enable_member_visual_editor'), 100);
        add_filter('enter_title_here', array($this, 'filter_title_placeholder'), 10, 2);
        add_filter('display_post_states', array($this, 'display_post_states'), 10, 2);
        add_filter('post_row_actions', array($this, 'filter_row_actions'), 10, 2);
        add_filter('bulk_actions-edit-' . self::POST_TYPE, array($this, 'filter_bulk_actions'));
        add_filter('handle_bulk_actions-edit-' . self::POST_TYPE, array($this, 'handle_bulk_actions'), 10, 3);
        add_filter('manage_edit-' . self::POST_TYPE . '_columns', array($this, 'filter_admin_columns'));
        add_action('manage_posts_custom_column', array($this, 'render_admin_column'), 10, 2);
        foreach ($this->get_list_shortcode_tags() as $shortcode_tag) {
            add_shortcode($shortcode_tag, array($this, 'shortcode_list'));
        }

        foreach ($this->get_profile_shortcode_tags() as $shortcode_tag) {
            add_shortcode($shortcode_tag, array($this, 'shortcode_profile'));
        }

        add_shortcode('feuer_org_chart', array($this, 'shortcode_org_chart'));
        add_shortcode('feuer_mannschaft_org_chart', array($this, 'shortcode_org_chart'));
        add_shortcode('feuer_service_history', array($this, 'shortcode_service_history'));
        add_shortcode('feuer_mannschaft_dienstverlauf', array($this, 'shortcode_service_history'));
        add_shortcode('feuer_mannschaft_funktion', array($this, 'shortcode_function_member'));
        add_shortcode('feuer_mannschaft_verantwortliche', array($this, 'shortcode_officials'));
        add_shortcode('feuer_mannschaft_gruppe', array($this, 'shortcode_filtered_members'));
        add_shortcode('feuer_mannschaft_auswahl', array($this, 'shortcode_filtered_members'));
        add_shortcode('feuer_archived_members', array($this, 'shortcode_archived_members'));
        add_shortcode('feuer_mannschaft_ehemalige', array($this, 'shortcode_archived_members'));
        add_shortcode('feuer_member', array($this, 'shortcode_profile'));
        add_shortcode('feuer_members', array($this, 'shortcode_members'));

        foreach ($this->get_count_shortcode_tags() as $shortcode_tag) {
            add_shortcode($shortcode_tag, array($this, 'shortcode_count'));
        }

        foreach ($this->get_cards_shortcode_tags() as $shortcode_tag) {
            add_shortcode($shortcode_tag, array($this, 'shortcode_cards'));
        }
    }

    public function register_post_status() {
        register_post_status(
            self::ARCHIVED_STATUS,
            array(
                'label'                     => 'Archiviert',
                'public'                    => false,
                'internal'                  => false,
                'protected'                 => true,
                'private'                   => false,
                'exclude_from_search'       => true,
                'show_in_admin_all_list'    => true,
                'show_in_admin_status_list' => true,
                'label_count'               => _n_noop(
                    'Archiviert <span class="count">(%s)</span>',
                    'Archiviert <span class="count">(%s)</span>',
                    'feuer-mannschaft'
                ),
            )
        );
        $this->register_member_post_type();
    }

    public function register_member_taxonomies() {
        $taxonomies = array(
            'feuer_department' => array(
                'singular'     => 'Abteilung',
                'plural'       => 'Abteilungen',
                'hierarchical' => true,
                'slug'         => 'mannschaft-abteilung',
            ),
            'feuer_group' => array(
                'singular'     => 'Gruppe',
                'plural'       => 'Gruppen',
                'hierarchical' => true,
                'slug'         => 'mannschaft-gruppe',
            ),
            'feuer_specialty' => array(
                'singular'     => 'Spezialisierung',
                'plural'       => 'Spezialisierungen',
                'hierarchical' => false,
                'slug'         => 'mannschaft-spezialisierung',
            ),
        );

        foreach ($taxonomies as $taxonomy => $config) {
            register_taxonomy($taxonomy, array(self::POST_TYPE), array(
                'labels' => array(
                    'name'          => $config['plural'],
                    'singular_name' => $config['singular'],
                    'search_items'  => $config['plural'] . ' durchsuchen',
                    'all_items'     => 'Alle ' . $config['plural'],
                    'edit_item'     => $config['singular'] . ' bearbeiten',
                    'add_new_item'  => $config['singular'] . ' hinzufügen',
                ),
                'public'            => true,
                'show_ui'           => true,
                'show_in_menu'      => false,
                'show_admin_column' => true,
                'show_in_rest'      => true,
                'hierarchical'      => $config['hierarchical'],
                'rewrite'           => array('slug' => $config['slug'], 'with_front' => false),
            ));
        }
    }
    public function save_member($post_id, $post, $update) {
        unset($update);

        if ($this->syncing_title) {
            return;
        }

        $has_member_nonce = isset($_POST['feuer_mannschaft_member_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['feuer_mannschaft_member_nonce'])), 'feuer_mannschaft_save_member');
        $is_inline_edit   = isset($_POST['_inline_edit']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_inline_edit'])), 'inlineeditnonce');

        if (! $has_member_nonce && ! $is_inline_edit) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (! current_user_can('edit_post', $post_id)) {
            return;
        }

        if (! $post instanceof WP_Post || self::POST_TYPE !== $post->post_type) {
            return;
        }

        $was_managed_post = $this->is_feuer_mannschaft_post($post_id);

        if (! $was_managed_post && ! $this->is_member_request()) {
            return;
        }

        $before_meta       = $this->get_member_meta($post_id);
        $before_category   = $this->get_member_category_id($post_id);
        $before_gallery    = $this->get_member_gallery($post_id);
        $before_post_title = $post->post_title;
        $before_invite_url = $this->get_invite_url($post_id);
        $before_exclude_from_count = $this->is_excluded_from_member_count($post_id);
        $before_service_history = $this->get_service_history($post_id);
        $before_qualification_expiries = $this->sanitize_qualification_expiries(get_post_meta($post_id, self::META_PREFIX . 'qualification_expiries', true));

        $invite_url = $this->sanitize_invite_url(
            isset($_POST['feuer_mannschaft_custom_link'])
                ? wp_unslash($_POST['feuer_mannschaft_custom_link'])
                : $before_invite_url
        );
        $exclude_from_count = ! empty($_POST['feuer_mannschaft_exclude_from_count']);
        $archive_reason = isset($_POST['feuer_mannschaft_archive_reason'])
            ? sanitize_textarea_field(wp_unslash($_POST['feuer_mannschaft_archive_reason']))
            : (string) get_post_meta($post_id, self::ARCHIVE_REASON_META, true);
        $service_end_date = isset($_POST['feuer_mannschaft_service_end_date'])
            ? sanitize_text_field(wp_unslash($_POST['feuer_mannschaft_service_end_date']))
            : (string) get_post_meta($post_id, self::SERVICE_END_DATE_META, true);
        if ($service_end_date && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $service_end_date)) {
            $service_end_date = '';
        }
        $exit_year = isset($_POST['feuer_mannschaft_exit_year'])
            ? $this->normalize_entry_year(sanitize_text_field(wp_unslash($_POST['feuer_mannschaft_exit_year'])))
            : (string) get_post_meta($post_id, self::EXIT_YEAR_META, true);

        $service_history = $before_service_history;
        if (
            isset($_POST['feuer_mannschaft_service_history_nonce'])
            && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['feuer_mannschaft_service_history_nonce'])), 'feuer_mannschaft_save_service_history')
        ) {
            $service_history = $this->sanitize_service_history(
                isset($_POST['feuer_mannschaft_service_history'])
                    ? wp_unslash($_POST['feuer_mannschaft_service_history'])
                    : array()
            );
        }

        $raw_meta = isset($_POST['feuer_mannschaft_meta']) ? (array) wp_unslash($_POST['feuer_mannschaft_meta']) : array();
        $meta_input = array(
            'first_name'    => isset($raw_meta['first_name']) ? $raw_meta['first_name'] : $before_meta['first_name'],
            'last_name'     => isset($raw_meta['last_name']) ? $raw_meta['last_name'] : $before_meta['last_name'],
            'job_title'     => isset($raw_meta['job_title']) ? $raw_meta['job_title'] : $before_meta['job_title'],
            'entry_date'    => isset($raw_meta['entry_date']) ? $raw_meta['entry_date'] : $before_meta['entry_date'],
            'admin_note'    => $this->current_user_can_manage_member_admin_note()
                ? (isset($raw_meta['admin_note']) ? $raw_meta['admin_note'] : $before_meta['admin_note'])
                : $before_meta['admin_note'],
            'rank'          => $is_inline_edit ? $before_meta['rank'] : (isset($raw_meta['rank']) ? $raw_meta['rank'] : array()),
            'function'      => $is_inline_edit ? $before_meta['function_values'] : (isset($raw_meta['function']) ? $raw_meta['function'] : array()),
            'education'     => $is_inline_edit ? $before_meta['education_values'] : (isset($raw_meta['education']) ? $raw_meta['education'] : array()),
            'lehrgang'      => $is_inline_edit ? $before_meta['lehrgang_values'] : $this->get_submitted_member_lehrgang_values($raw_meta, $before_meta['lehrgang_values']),
            'contact_fields'=> $is_inline_edit
                ? $before_meta['contact_fields']
                : (
                    isset($raw_meta['contact_fields']) && is_array($raw_meta['contact_fields'])
                        ? array_merge($before_meta['contact_fields'], $raw_meta['contact_fields'])
                        : $before_meta['contact_fields']
                ),
            'custom_fields' => $is_inline_edit ? $before_meta['custom_fields'] : (isset($raw_meta['custom_fields']) ? $raw_meta['custom_fields'] : array()),
            'sort_order'    => isset($raw_meta['sort_order']) ? $raw_meta['sort_order'] : $before_meta['sort_order'],
        );
        $meta     = $this->sanitize_member_meta(
            $meta_input
        );
        $meta['description'] = $this->sanitize_member_description(
            isset($_POST['content'])
                ? wp_unslash($_POST['content'])
                : (isset($raw_meta['description']) ? wp_unslash($raw_meta['description']) : $post->post_content)
        );

        $submitted_title       = isset($_POST['post_title']) ? sanitize_text_field(wp_unslash($_POST['post_title'])) : '';
        $name_fields_submitted = isset($raw_meta['first_name']) || isset($raw_meta['last_name']);
        $before_member_name    = trim($before_meta['first_name'] . ' ' . $before_meta['last_name']);
        $after_member_name     = trim($meta['first_name'] . ' ' . $meta['last_name']);

        if (
            '' !== $submitted_title
            && (
                ! $name_fields_submitted
                || '' === $after_member_name
                || ($submitted_title !== $before_member_name && $after_member_name === $before_member_name)
            )
        ) {
            $parsed_name        = $this->parse_member_name_from_title($submitted_title);
            $meta['first_name'] = $parsed_name['first_name'];
            $meta['last_name']  = $parsed_name['last_name'];
        }

        $has_category_input = isset($_POST['feuer_mannschaft_profile_category']);
        $selected_category  = $has_category_input
            ? $this->sanitize_member_category(wp_unslash($_POST['feuer_mannschaft_profile_category']))
            : $before_category;
        $allowed_categories = $this->get_allowed_category_ids();

        $member_name = trim($meta['first_name'] . ' ' . $meta['last_name']);
        if (! $member_name) {
            $member_name = '' !== $submitted_title ? $submitted_title : $post->post_title;
        }

        $display_title = $member_name;
        if ('' === $display_title) {
            $display_title = get_the_title($post_id);
        }

        $gallery              = $before_gallery;
        $remove_default_image = ! empty($_POST['feuer_mannschaft_remove_default_image']);
        $restore_default_image = ! empty($_POST['feuer_mannschaft_restore_default_image']);

        $description_excerpt = wp_trim_words(wp_strip_all_tags($meta['description']), 55, '...');
        $current_slug       = (string) $post->post_name;
        $slug_was_submitted = isset($_POST['feuer_mannschaft_slug']);
        $requested_slug     = $slug_was_submitted
            ? sanitize_title(wp_unslash($_POST['feuer_mannschaft_slug']))
            : $current_slug;

        // A displayed PHP warning was accidentally saved as the slug on older releases.
        // Recover a deterministic URL from the member name and let the legacy URL
        // handling below retain the corrupted path as a redirect.
        if (preg_match('/(?:warning|notice|deprecated|fatal-error|parse-error|undefined-variable|attempt-to-read-property|member-details-php|var-www)/i', $requested_slug)) {
            $requested_slug = sanitize_title($display_title);
        }

        if (! $requested_slug) {
            $requested_slug = sanitize_title($display_title);
        } elseif ($display_title !== $post->post_title && $requested_slug === $current_slug && $current_slug === sanitize_title($before_member_name)) {
            // Keep the legacy automatic name-based URL until the owner edits it.
            $requested_slug = sanitize_title($display_title);
        }

        $requested_slug = wp_unique_post_slug(
            $requested_slug,
            $post_id,
            $post->post_status,
            self::POST_TYPE,
            0
        );
        $post_update         = array(
            'ID'             => $post_id,
            'post_name'      => $requested_slug,
            'post_excerpt'   => $description_excerpt,
            'post_content'   => $meta['description'],
            'comment_status' => 'closed',
            'ping_status'    => 'closed',
        );

        if ($display_title && $display_title !== $post->post_title) {
            $post_update['post_title'] = $display_title;
        }

        if ($requested_slug !== $current_slug) {
            $previous_permalink = get_permalink($post_id);
            $previous_path      = $previous_permalink ? wp_parse_url($previous_permalink, PHP_URL_PATH) : '';

            if (is_string($previous_path) && '' !== $previous_path) {
                $previous_path = untrailingslashit($previous_path);
                $known_paths   = array_map('strval', get_post_meta($post_id, self::OLD_PERMALINK_META, false));

                if (! in_array($previous_path, $known_paths, true)) {
                    add_post_meta($post_id, self::OLD_PERMALINK_META, $previous_path, false);
                }
            }
        }

        $this->syncing_title = true;

        try {
            $post_update_result = wp_update_post($post_update, true);
        } finally {
            $this->syncing_title = false;
        }

        if (is_wp_error($post_update_result)) {
            $error_message  = $post_update_result->get_error_message();
            $notice_message = $error_message
                ? sprintf('Profil konnte nicht gespeichert werden: %s', $error_message)
                : 'Profil konnte nicht gespeichert werden.';

            $this->set_member_save_error_notice($notice_message);

            if ($this->logger instanceof Feuer_Mannschaft_Logger) {
                $this->logger->log(
                    'member_save_failed',
                    'member',
                    $post_id,
                    $display_title,
                    array(
                        array(
                            'message' => $notice_message,
                        ),
                    )
                );
            }

            return;
        }

        update_post_meta($post_id, self::PROFILE_META, 1);
        delete_post_meta($post_id, self::ENTRY_TYPE_META);

        if ('' !== $invite_url) {
            update_post_meta($post_id, self::INVITE_URL_META, $invite_url);
        } else {
            delete_post_meta($post_id, self::INVITE_URL_META);
        }

        if ($exclude_from_count) {
            update_post_meta($post_id, self::EXCLUDE_FROM_COUNT_META, 1);
        } else {
            delete_post_meta($post_id, self::EXCLUDE_FROM_COUNT_META);
        }

        foreach ($meta as $key => $value) {
            if (in_array($key, array('rank', 'function', 'education'), true)) {
                $this->persist_member_choice_meta($post_id, $key, $value);
                continue;
            }

            if ('custom_fields' === $key) {
                $this->persist_member_custom_fields_meta($post_id, $value);
                continue;
            }

            if ('contact_fields' === $key) {
                $this->persist_member_contact_fields_meta($post_id, $value);
                continue;
            }

            update_post_meta($post_id, self::META_PREFIX . $key, $value);
        }

        if (! empty($_POST['feuer_mannschaft_qualification_expiries_submitted'])) {
            $qualification_expiries = $this->sanitize_qualification_expiries(isset($_POST['feuer_mannschaft_qualification_expiries']) ? wp_unslash((array) $_POST['feuer_mannschaft_qualification_expiries']) : array());
            update_post_meta(
                $post_id,
                self::META_PREFIX . 'qualification_expiries',
                $qualification_expiries
            );
            if ($qualification_expiries !== $before_qualification_expiries && $this->logger instanceof Feuer_Mannschaft_Logger) {
                $this->logger->log('member_updated', 'member', $post_id, $display_title, array(array('message' => 'Qualifikationsfristen aktualisiert.')));
            }
        }

        if (! empty($_POST['feuer_mannschaft_training_years_submitted'])) {
            $this->save_training_years($post_id, isset($_POST['feuer_mannschaft_training_years']) ? wp_unslash((array) $_POST['feuer_mannschaft_training_years']) : array(), $display_title);
        }

        if ($selected_category > 0) {
            wp_set_post_categories($post_id, $this->build_member_category_assignment_ids($selected_category), false);
        } elseif (! $was_managed_post && ! empty($allowed_categories)) {
            wp_set_post_categories($post_id, $this->build_member_category_assignment_ids((int) $allowed_categories[0]), false);
        }

        $remove_ids = isset($_POST['feuer_mannschaft_remove_gallery']) ? array_map('absint', (array) wp_unslash($_POST['feuer_mannschaft_remove_gallery'])) : array();
        if (! empty($remove_ids)) {
            $remove_ids = array_values(array_intersect($gallery, $remove_ids));
            $gallery    = array_values(array_diff($gallery, $remove_ids));
        }

        $uploaded_ids = $this->handle_gallery_uploads($post_id, $display_title);
        if (! empty($uploaded_ids)) {
            $gallery = array_merge($gallery, $uploaded_ids);
        }

        $gallery = array_values(array_unique(array_filter(array_map('absint', $gallery))));

        if (! empty($gallery)) {
            update_post_meta($post_id, self::GALLERY_META, $gallery);
            set_post_thumbnail($post_id, $gallery[0]);
            delete_post_meta($post_id, self::DEFAULT_IMAGE_MANAGED_META);
            delete_post_meta($post_id, self::DEFAULT_IMAGE_OPT_OUT_META);
        } else {
            delete_post_meta($post_id, self::GALLERY_META);
            $this->update_member_default_thumbnail_state(
                $post_id,
                array(
                    'remove_default'  => $remove_default_image,
                    'restore_default' => $restore_default_image,
                )
            );
        }

        $changes = $this->build_member_log_changes(
            $before_meta,
            $this->get_member_meta($post_id),
            array(
                'before_category' => $before_category,
                'after_category'  => $this->get_member_category_id($post_id),
                'before_gallery'  => $before_gallery,
                'after_gallery'   => $gallery,
                'before_title'    => $before_post_title,
                'after_title'     => $display_title ? $display_title : get_the_title($post_id),
                'before_invite_url' => $before_invite_url,
                'after_invite_url'  => $this->get_invite_url($post_id),
                'before_exclude_from_count' => $before_exclude_from_count,
                'after_exclude_from_count'  => $this->is_excluded_from_member_count($post_id),
            )
        );

        if (! empty($changes)) {
            $this->logger->log(
                $was_managed_post ? 'member_updated' : 'member_created',
                'member',
                $post_id,
                $display_title ? $display_title : get_the_title($post_id),
                $changes
            );
        }

        if (empty($service_history)) {
            delete_post_meta($post_id, self::SERVICE_HISTORY_META);
        } else {
            update_post_meta($post_id, self::SERVICE_HISTORY_META, $service_history);
        }

        $archive_reason ? update_post_meta($post_id, self::ARCHIVE_REASON_META, $archive_reason) : delete_post_meta($post_id, self::ARCHIVE_REASON_META);
        $service_end_date ? update_post_meta($post_id, self::SERVICE_END_DATE_META, $service_end_date) : delete_post_meta($post_id, self::SERVICE_END_DATE_META);
        $exit_year ? update_post_meta($post_id, self::EXIT_YEAR_META, $exit_year) : delete_post_meta($post_id, self::EXIT_YEAR_META);

        $this->purge_plugin_cache(
            'member_saved',
            array($post_id),
            array_merge($before_gallery, $gallery, $uploaded_ids, $remove_ids)
        );

    }

    private function register_member_post_type() {
        register_post_type(self::POST_TYPE, array(
            'labels' => array(
                'name' => 'Mannschaft',
                'singular_name' => 'Teilnehmerprofil',
                'add_new' => 'Profil hinzufügen',
                'add_new_item' => 'Neues Teilnehmerprofil',
                'edit_item' => 'Teilnehmerprofil bearbeiten',
                'view_item' => 'Profil ansehen',
                'search_items' => 'Profile suchen',
                'not_found' => 'Keine Profile gefunden.',
                'not_found_in_trash' => 'Keine Profile im Papierkorb.',
                'all_items' => 'Alle Profile',
            ),
            'public' => true,
            'has_archive' => 'mannschaft',
            'rewrite' => array('slug' => 'mannschaft', 'with_front' => false),
            'query_var' => true,
            'show_in_rest' => false,
            'show_in_menu' => false,
            'show_in_nav_menus' => true,
            // Profile text is edited through our single guided form editor.
            'supports' => array('title', 'excerpt', 'thumbnail', 'revisions'),
            'taxonomies' => array('category'),
            'capability_type' => array('feuer_member', 'feuer_members'),
            'map_meta_cap' => true,
            'delete_with_user' => false,
        ));
    }

    private function get_service_history($post_id) {
        $events = get_post_meta(absint($post_id), self::SERVICE_HISTORY_META, true);
        return $this->sanitize_service_history(is_array($events) ? $events : array());
    }

    private function get_service_history_types() {
        return array(
            'entry'         => 'Eintritt',
            'rank'          => 'Dienstgrad',
            'function'      => 'Funktion',
            'department'    => 'Abteilung',
            'qualification' => 'Qualifikation',
            'award'         => 'Auszeichnung',
            'jubilee'       => 'Jubiläum',
            'exit'          => 'Austritt',
            'other'         => 'Sonstiges',
        );
    }

    private function sanitize_service_history($events) {
        if (! is_array($events)) {
            return array();
        }

        $types = $this->get_service_history_types();
        $clean = array();
        foreach ($events as $event) {
            if (! is_array($event)) {
                continue;
            }

            $date = isset($event['date']) ? sanitize_text_field((string) $event['date']) : '';
            $title = isset($event['title']) ? sanitize_text_field((string) $event['title']) : '';
            $description = isset($event['description']) ? sanitize_textarea_field((string) $event['description']) : '';
            $type = isset($event['type']) ? sanitize_key((string) $event['type']) : 'other';

            if (! isset($types[$type])) {
                $type = 'other';
            }
            if ($date && ! preg_match('/^\d{4}(?:-\d{2}(?:-\d{2})?)?$/', $date)) {
                $date = '';
            }
            if ('' === $date && '' === $title && '' === $description) {
                continue;
            }

            $clean[] = compact('date', 'type', 'title', 'description');
        }

        usort($clean, function ($left, $right) {
            return strcmp($right['date'], $left['date']);
        });

        return array_slice($clean, 0, 100);
    }
    private function update_member_status($post_id, $status) {
        $post = get_post($post_id);

        if (! $post instanceof WP_Post || ! $this->is_feuer_mannschaft_post($post)) {
            return false;
        }

        if (! in_array($status, array('publish', 'feuer_archived'), true)) {
            return false;
        }

        if ($post->post_status !== $status) {
            $result = wp_update_post(
                array(
                    'ID'          => $post_id,
                    'post_status' => $status,
                ),
                true
            );

            if (is_wp_error($result) || (int) $result !== (int) $post_id) {
                return false;
            }
        }

        if (get_post_status($post_id) !== $status) {
            return false;
        }

        // Keep the lifecycle workflow in sync with the archive action. Otherwise
        // a restored profile still carries the "archived" state and is archived
        // again the next time its workflow meta box is saved.
        if ('publish' === $status) {
            update_post_meta($post_id, '_feuer_mannschaft_lifecycle', 'active');
            delete_post_meta($post_id, '_feuer_mannschaft_archived_on');
        } else {
            update_post_meta($post_id, '_feuer_mannschaft_lifecycle', 'archived');
            if (! get_post_meta($post_id, '_feuer_mannschaft_archived_on', true)) {
                update_post_meta($post_id, '_feuer_mannschaft_archived_on', current_time('Y-m-d'));
            }
        }

        $this->logger->log(
            'publish' === $status ? 'member_unarchived' : 'member_archived',
            'member',
            $post_id,
            $this->get_member_display_name($post_id),
            array(
                array(
                    'field'  => 'Status',
                    'before' => 'publish' === $status ? 'Archiviert' : 'Aktiv',
                    'after'  => 'publish' === $status ? 'Aktiv' : 'Archiviert',
                ),
            )
        );

        $this->purge_plugin_cache('member_status_changed', array($post_id), $this->get_member_gallery($post_id));

        return true;
    }

    private function get_member_permalink($post_id, $single_template = '') {
        $custom_link = $this->get_invite_url($post_id);
        if ('' !== trim($custom_link)) {
            return $custom_link;
        }

        $url = get_permalink($post_id);

        if (! $url) {
            return '';
        }

        $template_slug = sanitize_key($single_template);
        if ('' === $template_slug) {
            return $url;
        }

        $template_slug = $this->sanitize_template_slug('single', $template_slug, '');
        if ('' === $template_slug) {
            return $url;
        }

        $settings         = $this->get_settings();
        $default_template = $this->sanitize_template_slug('single', $settings['single_template'], 'standard');

        if ($template_slug === $default_template || 'standard' === $template_slug) {
            return remove_query_arg('feuer_mannschaft_single_template', $url);
        }

        return add_query_arg('feuer_mannschaft_single_template', $template_slug, $url);
    }

    private function get_member_field_values_by_group($meta, $group) {
        $group    = is_array($group) ? $group : array();
        $group_id = isset($group['id']) ? $group['id'] : '';

        switch ($group_id) {
            case 'rank_options':
                $value = isset($meta['rank']) ? trim((string) $meta['rank']) : '';
                return '' === $value ? array() : array($value);

            case 'function_options':
                return isset($meta['function_values']) && is_array($meta['function_values'])
                    ? array_values(array_filter($meta['function_values']))
                    : array();

            case 'education_options':
                return isset($meta['education_values']) && is_array($meta['education_values'])
                    ? array_values(array_filter($meta['education_values']))
                    : array();

            case 'lehrgang_options':
                return isset($meta['lehrgang_values']) && is_array($meta['lehrgang_values'])
                    ? array_values(array_filter($meta['lehrgang_values']))
                    : array();
        }

        if ('custom' === (isset($group['source']) ? $group['source'] : '')) {
            $custom_key    = isset($group['custom_key']) ? $group['custom_key'] : '';
            $custom_fields = isset($meta['custom_fields']) && is_array($meta['custom_fields']) ? $meta['custom_fields'] : array();

            return isset($custom_fields[$custom_key]) && is_array($custom_fields[$custom_key])
                ? array_values(array_filter($custom_fields[$custom_key]))
                : array();
        }

        return array();
    }

    private function set_member_field_values_by_group($meta, $group, $values) {
        $values   = array_values(array_unique(array_filter(array_map('sanitize_text_field', (array) $values))));
        $group    = is_array($group) ? $group : array();
        $group_id = isset($group['id']) ? $group['id'] : '';

        switch ($group_id) {
            case 'rank_options':
                $meta['rank'] = isset($values[0]) ? $values[0] : '';
                break;

            case 'function_options':
                $meta['function_values'] = $values;
                $meta['function']        = implode(', ', $values);
                break;

            case 'education_options':
                $meta['education_values'] = $values;
                $meta['education']        = implode(', ', $values);
                break;

            case 'lehrgang_options':
                $meta['lehrgang_values'] = $values;
                $meta['lehrgang']        = implode("\n", $values);
                break;
        }

        if ('custom' === (isset($group['source']) ? $group['source'] : '')) {
            $custom_key    = isset($group['custom_key']) ? $group['custom_key'] : '';
            $custom_fields = isset($meta['custom_fields']) && is_array($meta['custom_fields']) ? $meta['custom_fields'] : array();

            if ('' !== $custom_key) {
                if (empty($values)) {
                    unset($custom_fields[$custom_key]);
                } else {
                    $custom_fields[$custom_key] = $values;
                }
            }

            $meta['custom_fields'] = $custom_fields;
        }

        return $meta;
    }

    private function persist_member_choice_meta($post_id, $meta_key, $value) {
        $storage_key = self::META_PREFIX . $meta_key;

        if (is_array($value)) {
            $value = array_values(array_unique(array_filter(array_map('sanitize_text_field', $value))));

            if (empty($value)) {
                delete_post_meta($post_id, $storage_key);
                return;
            }

            update_post_meta($post_id, $storage_key, $value);
            return;
        }

        $value = sanitize_text_field((string) $value);

        if ('' === $value) {
            delete_post_meta($post_id, $storage_key);
            return;
        }

        update_post_meta($post_id, $storage_key, $value);
    }

    private function persist_member_custom_fields_meta($post_id, $value) {
        $storage_key = self::META_PREFIX . 'custom_fields';
        $value       = $this->sanitize_member_custom_fields_value($value);

        if (empty($value)) {
            delete_post_meta($post_id, $storage_key);
            return;
        }

        update_post_meta($post_id, $storage_key, $value);
    }

    private function persist_member_contact_fields_meta($post_id, $value) {
        $storage_key = self::META_PREFIX . 'contact_fields';
        $value       = $this->sanitize_member_contact_fields_value($value);

        if (empty($value)) {
            delete_post_meta($post_id, $storage_key);
            return;
        }

        update_post_meta($post_id, $storage_key, $value);
    }

    private function get_member_post_ids($post_status = null) {
        $post_status = is_array($post_status) && ! empty($post_status)
            ? array_values(array_unique(array_map('sanitize_key', $post_status)))
            : array('publish', 'private', 'draft', 'pending', 'future', 'feuer_archived');

        $post_ids = get_posts(
            array(
                'post_type'      => self::POST_TYPE,
                'post_status'    => $post_status,
                'posts_per_page' => -1,
                'orderby'        => 'ID',
                'order'          => 'ASC',
                'fields'         => 'ids',
                'meta_query'     => array(
                    array(
                        'key'   => self::PROFILE_META,
                        'value' => '1',
                    ),
                ),
            )
        );

        return array_values(array_map('absint', (array) $post_ids));
    }

    private function sanitize_member_single_select_value($value, $setting_key) {
        $options = $this->get_member_setting_options($setting_key);
        $value   = $this->sanitize_member_multi_select_values($value);
        $value   = isset($value[0]) ? $value[0] : '';

        if ('' === $value) {
            return '';
        }

        if (! empty($options) && ! in_array($value, $options, true)) {
            return $value;
        }

        return sanitize_text_field((string) $value);
    }

    private function sanitize_member_multi_select_values($values, $split_string_values = false) {
        if (is_string($values)) {
            $decoded = maybe_unserialize($values);

            if (is_array($decoded)) {
                $values = $decoded;
            } elseif ('' === trim($values)) {
                $values = array();
            } elseif ($split_string_values) {
                $values = preg_split('/\r\n|\r|\n|,/', $values);
            } else {
                $values = array($values);
            }
        }

        if (! is_array($values)) {
            $values = array();
        }

        $values = array_map(
            function ($value) {
                return sanitize_text_field((string) $value);
            },
            $values
        );

        return array_values(array_unique(array_filter(array_map('trim', $values))));
    }

    /**
     * Lehrgänge aus dem Editor: angehakte Einträge der Lehrgang-Liste plus freie Zeilen aus „Weitere Lehrgänge“.
     */
    private function get_submitted_member_lehrgang_values($raw_meta, $fallback) {
        $raw_meta = is_array($raw_meta) ? $raw_meta : array();

        if (empty($raw_meta['lehrgang_submitted']) && ! isset($raw_meta['lehrgang'])) {
            return $fallback;
        }

        $selected = isset($raw_meta['lehrgang']) ? $this->sanitize_member_education_values($raw_meta['lehrgang']) : array();
        $extra    = isset($raw_meta['lehrgang_extra']) ? $this->sanitize_member_education_values((string) $raw_meta['lehrgang_extra']) : array();

        return array_values(array_unique(array_merge($selected, $extra)));
    }

    private function sanitize_member_education_values($values) {
        return $this->sanitize_member_multi_select_values($values, true);
    }

    private function normalize_member_education_meta($value) {
        return $this->sanitize_member_multi_select_values($value, true);
    }

    private function sanitize_member_custom_fields_value($value) {
        if (is_string($value)) {
            $decoded = maybe_unserialize($value);
            $value   = is_array($decoded) ? $decoded : array();
        }

        if (! is_array($value)) {
            return array();
        }

        $field_groups     = $this->get_field_option_groups();
        $custom_group_map = array();

        foreach ($field_groups as $group) {
            if ('custom' !== (isset($group['source']) ? $group['source'] : '')) {
                continue;
            }

            $custom_group_map[$group['custom_key']] = $group;
        }

        $sanitized = array();

        foreach ($value as $group_key => $group_values) {
            $group_key      = sanitize_key((string) $group_key);
            $selected_values = $this->sanitize_member_multi_select_values($group_values);

            if (isset($custom_group_map[$group_key]) && empty($custom_group_map[$group_key]['multiple'])) {
                $selected_values = isset($selected_values[0]) ? array($selected_values[0]) : array();
            }

            if (empty($selected_values)) {
                continue;
            }

            $sanitized[$group_key] = $selected_values;
        }

        return $sanitized;
    }

    private function sanitize_member_contact_fields_value($value) {
        if (is_string($value)) {
            $decoded = maybe_unserialize($value);
            $value   = is_array($decoded) ? $decoded : array();
        }

        if (! is_array($value)) {
            return array();
        }

        $sanitized = array();

        foreach ($this->get_contact_field_definitions() as $field_key => $definition) {
            unset($definition);

            if (! array_key_exists($field_key, $value)) {
                continue;
            }

            $raw_value = $value[$field_key];

            switch ($field_key) {
                case 'email':
                    $normalized = sanitize_email((string) $raw_value);
                    if ($normalized && is_email($normalized)) {
                        $sanitized[$field_key] = $normalized;
                    }
                    break;

                case 'instagram':
                case 'facebook':
                case 'telegram':
                    $normalized = $this->sanitize_contact_handle($raw_value);
                    if ('' !== $normalized) {
                        $sanitized[$field_key] = $normalized;
                    }
                    break;

                case 'whatsapp':
                    $normalized = $this->sanitize_whatsapp_contact_value($raw_value);
                    if ('' !== $normalized) {
                        $sanitized[$field_key] = $normalized;
                    }
                    break;

                case 'link':
                    $normalized = $this->sanitize_custom_contact_link_value($raw_value);
                    if (! empty($normalized['label']) && ! empty($normalized['url'])) {
                        $sanitized[$field_key] = $normalized;
                    }
                    break;
            }
        }

        return $sanitized;
    }

    private function sanitize_contact_handle($value) {
        $value = trim(wp_strip_all_tags((string) $value));

        if ('' === $value) {
            return '';
        }

        if (preg_match('#^(?:https?:)?//#i', $value)) {
            $path  = wp_parse_url($value, PHP_URL_PATH);
            $value = is_string($path) ? $path : '';
        }

        $value = trim((string) $value);

        if (false !== strpos($value, '/')) {
            $segments = array_values(array_filter(explode('/', trim($value, '/'))));
            $value    = empty($segments) ? '' : (string) end($segments);
        }

        if (false !== strpos($value, '?')) {
            $value = (string) strtok($value, '?');
        }

        if (false !== strpos($value, '#')) {
            $value = (string) strtok($value, '#');
        }

        $value = ltrim(trim($value), '@');
        $value = preg_replace('/[^A-Za-z0-9._-]/', '', (string) $value);

        return trim((string) $value);
    }

    private function sanitize_whatsapp_contact_value($value) {
        $value = trim(wp_strip_all_tags((string) $value));

        if ('' === $value) {
            return '';
        }

        if (preg_match('#^(?:wa\.me|chat\.whatsapp\.com)/#i', $value)) {
            $value = 'https://' . ltrim($value, '/');
        }

        if (
            preg_match('#^(?:https?:)?//wa\.me/#i', $value)
            || preg_match('#^(?:https?:)?//chat\.whatsapp\.com/#i', $value)
        ) {
            if (0 === strpos($value, '//')) {
                $value = 'https:' . $value;
            }

            return $this->sanitize_invite_url($value);
        }

        $normalized = preg_replace('/[^\d+]/', '', $value);

        return trim((string) $normalized);
    }

    private function sanitize_custom_contact_link_value($value) {
        if (is_string($value)) {
            $decoded = maybe_unserialize($value);
            $value   = is_array($decoded) ? $decoded : array();
        }

        if (! is_array($value)) {
            return array(
                'label' => '',
                'url'   => '',
            );
        }

        return array(
            'label' => isset($value['label']) ? sanitize_text_field((string) $value['label']) : '',
            'url'   => isset($value['url']) ? $this->sanitize_invite_url($value['url']) : '',
        );
    }

    private function build_member_log_changes($before_meta, $after_meta, $context = array()) {
        $changes = array();
        $labels  = array(
            'first_name' => 'Vorname',
            'last_name'  => 'Nachname',
            'entry_date' => 'Eintrittsjahr',
            'admin_note' => 'Administrator-Hinweis',
            'rank'       => 'Dienstgrad',
            'function'   => 'Funktion',
            'education'  => 'Ausbildung',
            'lehrgang'   => 'Lehrgang',
            'sort_order' => 'Position',
            'description'=> 'Beschreibung',
        );

        foreach ($labels as $key => $label) {
            $before = isset($before_meta[$key]) ? $before_meta[$key] : '';
            $after  = isset($after_meta[$key]) ? $after_meta[$key] : '';

            if (in_array($key, array('description', 'admin_note'), true)) {
                $before = wp_trim_words((string) $before, 12, '...');
                $after  = wp_trim_words((string) $after, 12, '...');
            }

            if ((string) $before !== (string) $after) {
                $changes[] = array(
                    'field'  => $label,
                    'before' => $this->stringify_log_value($before),
                    'after'  => $this->stringify_log_value($after),
                );
            }
        }

        foreach ($this->get_contact_field_definitions() as $field_key => $definition) {
            $before_value = $this->format_contact_field_value_for_log(
                $field_key,
                isset($before_meta['contact_fields'][$field_key]) ? $before_meta['contact_fields'][$field_key] : ''
            );
            $after_value = $this->format_contact_field_value_for_log(
                $field_key,
                isset($after_meta['contact_fields'][$field_key]) ? $after_meta['contact_fields'][$field_key] : ''
            );

            if ($before_value === $after_value) {
                continue;
            }

            $changes[] = array(
                'field'  => isset($definition['label']) ? $definition['label'] : $field_key,
                'before' => $before_value,
                'after'  => $after_value,
            );
        }

        $before_title = isset($context['before_title']) ? $context['before_title'] : '';
        $after_title  = isset($context['after_title']) ? $context['after_title'] : '';
        if ((string) $before_title !== (string) $after_title) {
            $changes[] = array(
                'field'  => 'Titel',
                'before' => $this->stringify_log_value($before_title),
                'after'  => $this->stringify_log_value($after_title),
            );
        }

        $before_invite_url = $this->stringify_log_value(isset($context['before_invite_url']) ? $context['before_invite_url'] : '');
        $after_invite_url  = $this->stringify_log_value(isset($context['after_invite_url']) ? $context['after_invite_url'] : '');
        if ($before_invite_url !== $after_invite_url) {
            $changes[] = array(
                'field'  => 'Eigener Link',
                'before' => $before_invite_url,
                'after'  => $after_invite_url,
            );
        }

        $before_exclude_from_count = ! empty($context['before_exclude_from_count']) ? 'ausgeschlossen' : 'mitgezählt';
        $after_exclude_from_count  = ! empty($context['after_exclude_from_count']) ? 'ausgeschlossen' : 'mitgezählt';
        if ($before_exclude_from_count !== $after_exclude_from_count) {
            $changes[] = array(
                'field'  => 'Teilnehmerzähler',
                'before' => $before_exclude_from_count,
                'after'  => $after_exclude_from_count,
            );
        }

        $before_category = $this->get_category_name_for_log(isset($context['before_category']) ? $context['before_category'] : 0);
        $after_category  = $this->get_category_name_for_log(isset($context['after_category']) ? $context['after_category'] : 0);
        if ($before_category !== $after_category) {
            $changes[] = array(
                'field'  => 'Kategorie',
                'before' => $before_category,
                'after'  => $after_category,
            );
        }

        $before_gallery = isset($context['before_gallery']) ? count((array) $context['before_gallery']) : 0;
        $after_gallery  = isset($context['after_gallery']) ? count((array) $context['after_gallery']) : 0;
        if ($before_gallery !== $after_gallery) {
            $changes[] = array(
                'field'  => 'Fotos',
                'before' => (string) $before_gallery,
                'after'  => (string) $after_gallery,
            );
        }

        foreach ($this->get_field_option_groups() as $group) {
            if ('custom' !== (isset($group['source']) ? $group['source'] : '')) {
                continue;
            }

            $custom_key    = isset($group['custom_key']) ? $group['custom_key'] : '';
            $before_values = isset($before_meta['custom_fields'][$custom_key]) ? (array) $before_meta['custom_fields'][$custom_key] : array();
            $after_values  = isset($after_meta['custom_fields'][$custom_key]) ? (array) $after_meta['custom_fields'][$custom_key] : array();

            if ($this->stringify_log_value($before_values) === $this->stringify_log_value($after_values)) {
                continue;
            }

            $changes[] = array(
                'field'  => isset($group['label']) ? $group['label'] : $custom_key,
                'before' => $this->stringify_log_value($before_values),
                'after'  => $this->stringify_log_value($after_values),
            );
        }

        return $changes;
    }

    private function format_contact_field_value_for_log($field_key, $value) {
        $field_key = sanitize_key((string) $field_key);

        if ('link' === $field_key) {
            $value = $this->sanitize_custom_contact_link_value($value);

            if (empty($value['label']) && empty($value['url'])) {
                return '';
            }

            if (empty($value['url'])) {
                return (string) $value['label'];
            }

            return trim((string) $value['label']) . ' -> ' . trim((string) $value['url']);
        }

        $contact_values = $this->sanitize_member_contact_fields_value(
            array(
                $field_key => $value,
            )
        );

        if (empty($contact_values[$field_key])) {
            return '';
        }

        $value = $contact_values[$field_key];

        if (in_array($field_key, array('instagram', 'facebook', 'telegram'), true)) {
            return '@' . ltrim((string) $value, '@');
        }

        return trim((string) $value);
    }

    private function stringify_log_value($value) {
        if (is_array($value)) {
            $value = array_values(
                array_filter(
                    array_map(
                        function ($item) {
                            return trim((string) $item);
                        },
                        $value
                    ),
                    function ($item) {
                        return '' !== $item;
                    }
                )
            );

            return empty($value) ? '' : implode(', ', $value);
        }

        return trim((string) $value);
    }

    private function get_category_name_for_log($category_id) {
        $category_id = absint($category_id);

        if (! $category_id) {
            return '';
        }

        $term = get_category($category_id);

        return $term instanceof WP_Term ? $term->name : '';
    }

    private function get_post_type_label_for_log($post_type) {
        $post_type = sanitize_key((string) $post_type);

        if ('' === $post_type) {
            return '';
        }

        $object = get_post_type_object($post_type);

        return $object && ! empty($object->labels->singular_name)
            ? $object->labels->singular_name
            : $post_type;
    }

    private function get_attachment_name_for_log($attachment_id) {
        $attachment_id = absint($attachment_id);

        if (! $attachment_id) {
            return '';
        }

        $title = trim((string) get_the_title($attachment_id));
        if ('' !== $title) {
            return $title;
        }

        $path = get_attached_file($attachment_id);

        return $path ? wp_basename($path) : (string) $attachment_id;
    }

    private function sanitize_member_meta($raw_meta) {
        $function_values  = $this->sanitize_member_multi_select_values(isset($raw_meta['function']) ? $raw_meta['function'] : array());
        $education_values = $this->sanitize_member_education_values(isset($raw_meta['education']) ? $raw_meta['education'] : array());
        $lehrgang_values = $this->sanitize_member_education_values(isset($raw_meta['lehrgang']) ? $raw_meta['lehrgang'] : array());
        $contact_fields   = $this->sanitize_member_contact_fields_value(isset($raw_meta['contact_fields']) ? $raw_meta['contact_fields'] : array());
        $custom_fields    = $this->sanitize_member_custom_fields_value(isset($raw_meta['custom_fields']) ? $raw_meta['custom_fields'] : array());

        return array(
            'first_name'  => isset($raw_meta['first_name']) ? sanitize_text_field($raw_meta['first_name']) : '',
            'last_name'   => isset($raw_meta['last_name']) ? sanitize_text_field($raw_meta['last_name']) : '',
            'job_title'   => isset($raw_meta['job_title']) ? sanitize_text_field($raw_meta['job_title']) : '',
            'entry_date'  => isset($raw_meta['entry_date']) ? $this->normalize_entry_year($raw_meta['entry_date']) : '',
            'admin_note'  => isset($raw_meta['admin_note']) ? $this->sanitize_member_admin_note($raw_meta['admin_note']) : '',
            'rank'        => $this->sanitize_member_single_select_value(isset($raw_meta['rank']) ? $raw_meta['rank'] : '', 'rank_options'),
            'function'    => $function_values,
            'education'   => $education_values,
            'lehrgang'    => $lehrgang_values,
            'contact_fields' => $contact_fields,
            'custom_fields' => $custom_fields,
            'sort_order'  => isset($raw_meta['sort_order']) ? absint($raw_meta['sort_order']) : 0,
            'description' => '',
        );
    }

    /** Listenfelder, deren Einträge ein Abschlussjahr haben können: Ausbildung und Lehrgang (fest oder als Zusatzfeld). */
    private function is_training_field_group($group) {
        $group_id = isset($group['id']) ? (string) $group['id'] : '';

        return in_array($group_id, array('education_options', 'lehrgang_options'), true)
            || ('custom' === (isset($group['source']) ? $group['source'] : '') && 1 === preg_match('/^Lehrg(a|ä)ng/iu', trim((string) (isset($group['label']) ? $group['label'] : ''))));
    }

    /** Bereinigt die Jahre je Ausbildung/Lehrgang; Einträge ohne gültiges Jahr entfallen. */
    private function sanitize_training_years($rows) {
        $years = array();
        foreach ((array) $rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $title = isset($row['title']) ? sanitize_text_field((string) $row['title']) : '';
            $year  = isset($row['year']) ? trim((string) $row['year']) : '';
            if ('' === $title || 1 !== preg_match('/\A\d{4}\z/', $year) || (int) $year < 1900 || (int) $year > (int) wp_date('Y') + 1) {
                continue;
            }
            $years[$title] = $year;
        }

        $clean = array();
        foreach ($years as $title => $year) {
            $clean[] = array('title' => (string) $title, 'year' => $year);
        }

        return $clean;
    }

    /** @return array<string,string> Jahr je Bezeichnung. */
    private function get_training_years($post_id) {
        return array_column($this->sanitize_training_years(get_post_meta(absint($post_id), self::META_PREFIX . 'training_years', true)), 'year', 'title');
    }

    private function save_training_years($post_id, $rows, $display_title) {
        // Nur Jahre zu tatsächlich ausgewählten Einträgen behalten.
        $meta     = $this->get_member_meta($post_id);
        $selected = array();
        foreach ($this->get_field_option_groups() as $group) {
            if ($this->is_training_field_group($group)) {
                $selected = array_merge($selected, $this->get_member_field_values_by_group($meta, $group));
            }
        }
        $years = array_values(array_filter($this->sanitize_training_years($rows), static function ($row) use ($selected) {
            return in_array($row['title'], $selected, true);
        }));

        $before = $this->sanitize_training_years(get_post_meta($post_id, self::META_PREFIX . 'training_years', true));
        if ($years === $before) {
            return;
        }
        empty($years)
            ? delete_post_meta($post_id, self::META_PREFIX . 'training_years')
            : update_post_meta($post_id, self::META_PREFIX . 'training_years', wp_slash($years));
        if ($this->logger instanceof Feuer_Mannschaft_Logger) {
            $this->logger->log('member_updated', 'member', $post_id, $display_title, array(array('message' => 'Jahre der Ausbildungen und Lehrgänge aktualisiert.')));
        }
    }

    private function sanitize_qualification_expiries($rows) {
        $safe_rows = array();
        foreach ((array) $rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $title = isset($row['title']) ? sanitize_text_field($row['title']) : '';
            $date  = isset($row['expires_on']) ? sanitize_text_field($row['expires_on']) : '';
            if ('' === $title) {
                continue;
            }
            if ('' === $date) {
                $safe_rows[] = array('title' => $title, 'expires_on' => '');
                continue;
            }
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                continue;
            }
            $parsed_date = DateTime::createFromFormat('!Y-m-d', $date);
            if (! $parsed_date || $parsed_date->format('Y-m-d') !== $date) {
                continue;
            }
            $safe_rows[] = array('title' => $title, 'expires_on' => $date);
        }
        return array_values($safe_rows);
    }

    private function sanitize_member_description($description) {
        return wp_kses_post((string) $description);
    }

    private function sanitize_member_admin_note($value) {
        return sanitize_textarea_field((string) $value);
    }

    private function parse_member_name_from_title($title) {
        $title = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags((string) $title)));

        if ('' === $title) {
            return array(
                'first_name' => '',
                'last_name'  => '',
            );
        }

        $parts = preg_split('/\s+/', $title);
        if (! is_array($parts) || empty($parts)) {
            return array(
                'first_name' => $title,
                'last_name'  => '',
            );
        }

        if (1 === count($parts)) {
            return array(
                'first_name' => sanitize_text_field($parts[0]),
                'last_name'  => '',
            );
        }

        $last_name  = array_pop($parts);
        $first_name = implode(' ', $parts);

        return array(
            'first_name' => sanitize_text_field($first_name),
            'last_name'  => sanitize_text_field($last_name),
        );
    }

    private function normalize_entry_year($value) {
        $value = trim(wp_strip_all_tags((string) $value));

        if ('' === $value) {
            return '';
        }

        if (preg_match('/\b(18|19|20|21)\d{2}\b/', $value, $matches)) {
            return $matches[0];
        }

        if (is_numeric($value)) {
            $year = absint($value);
            if ($year >= 1800 && $year <= ((int) wp_date('Y') + 10)) {
                return (string) $year;
            }
        }

        $timestamp = strtotime($value);
        if ($timestamp) {
            return wp_date('Y', $timestamp);
        }

        return '';
    }

    private function find_member_id_by_slug($slug, $category_ids = array()) {
        $slug = sanitize_title($slug);
        if ('' === $slug) {
            return 0;
        }

        $post = get_page_by_path($slug, OBJECT, self::POST_TYPE);
        if (! $post instanceof WP_Post) {
            return 0;
        }

        return $this->validate_shortcode_member_id($post->ID, $category_ids);
    }

    private function find_member_id_by_name($name, $category_ids = array()) {
        $needle = $this->normalize_member_lookup_value($name);
        if ('' === $needle) {
            return 0;
        }

        $post_ids = $this->get_ordered_member_ids($category_ids);
        if (empty($post_ids)) {
            return 0;
        }

        $partial_matches = array();

        foreach ($post_ids as $post_id) {
            $post        = get_post($post_id);
            $meta        = $this->get_member_meta($post_id);
            $candidates  = array(
                $this->get_member_display_name($post_id),
                $post instanceof WP_Post ? $post->post_title : '',
                $meta['first_name'],
                $meta['last_name'],
                trim($meta['first_name'] . ' ' . $meta['last_name']),
            );

            foreach ($candidates as $candidate) {
                $normalized_candidate = $this->normalize_member_lookup_value($candidate);
                if ('' === $normalized_candidate) {
                    continue;
                }

                if ($needle === $normalized_candidate) {
                    return (int) $post_id;
                }

                if (false !== strpos($normalized_candidate, $needle)) {
                    $partial_matches[(int) $post_id] = (int) $post_id;
                }
            }
        }

        // Keep legacy partial-name shortcodes working only when the result is unique.
        return 1 === count($partial_matches) ? (int) reset($partial_matches) : 0;
    }

    private function normalize_member_lookup_value($value) {
        $value = trim(wp_strip_all_tags((string) $value));
        if ('' === $value) {
            return '';
        }

        if (function_exists('mb_strtolower')) {
            $value = mb_strtolower($value, 'UTF-8');
        } else {
            $value = strtolower($value);
        }

        $value = remove_accents($value);
        $value = str_replace(
            array('ae', 'oe', 'ue', 'ss'),
            array('a', 'o', 'u', 's'),
            $value
        );
        $value = preg_replace('/\s+/', ' ', $value);

        return trim((string) $value);
    }

    private function sanitize_member_category($selected_category) {
        $selected_category = absint($selected_category);

        if (! $selected_category || ! term_exists($selected_category, 'category')) {
            return 0;
        }

        $allowed_categories = $this->get_allowed_category_ids();

        if (! empty($allowed_categories) && ! in_array($selected_category, $allowed_categories, true)) {
            return 0;
        }

        return $selected_category;
    }

    private function get_member_meta($post_id) {
        $function_values  = $this->sanitize_member_multi_select_values(get_post_meta($post_id, self::META_PREFIX . 'function', true));
        $education_values = $this->normalize_member_education_meta(get_post_meta($post_id, self::META_PREFIX . 'education', true));
        $lehrgang_values  = $this->sanitize_member_education_values(get_post_meta($post_id, self::META_PREFIX . 'lehrgang', true));
        $contact_fields   = $this->sanitize_member_contact_fields_value(get_post_meta($post_id, self::META_PREFIX . 'contact_fields', true));
        $custom_fields    = $this->sanitize_member_custom_fields_value(get_post_meta($post_id, self::META_PREFIX . 'custom_fields', true));

        $meta = array(
            'first_name'       => (string) get_post_meta($post_id, self::META_PREFIX . 'first_name', true),
            'last_name'        => (string) get_post_meta($post_id, self::META_PREFIX . 'last_name', true),
            'job_title'        => (string) get_post_meta($post_id, self::META_PREFIX . 'job_title', true),
            'entry_date'       => $this->normalize_entry_year(get_post_meta($post_id, self::META_PREFIX . 'entry_date', true)),
            'admin_note'       => $this->sanitize_member_admin_note(get_post_meta($post_id, self::META_PREFIX . 'admin_note', true)),
            'rank'             => (string) get_post_meta($post_id, self::META_PREFIX . 'rank', true),
            'function'         => implode(', ', $function_values),
            'function_values'  => $function_values,
            'education'        => implode(', ', $education_values),
            'education_values' => $education_values,
            'lehrgang'         => implode("\n", $lehrgang_values),
            'lehrgang_values'  => $lehrgang_values,
            'contact_fields'   => $contact_fields,
            'custom_fields'    => $custom_fields,
            'sort_order'       => (int) get_post_meta($post_id, self::META_PREFIX . 'sort_order', true),
            'description'      => (string) get_post_meta($post_id, self::META_PREFIX . 'description', true),
        );

        return apply_filters('feuer_mannschaft_member_meta', $meta, absint($post_id));
    }

    public function get_member_display_name($post_id) {
        $meta = $this->get_member_meta($post_id);
        $first_visible = (bool) apply_filters('feuer_mannschaft_field_visible', true, 'first_name', $post_id);
        $last_visible  = (bool) apply_filters('feuer_mannschaft_field_visible', true, 'last_name', $post_id);
        $name = $this->format_member_name(
            $first_visible ? $meta['first_name'] : '',
            $last_visible ? $meta['last_name'] : ''
        );

        if (! $name && $first_visible && $last_visible) {
            $name = get_post_field('post_title', $post_id);
        }

        return $name;
    }

    private function format_member_name($first_name, $last_name) {
        $first_name = trim((string) $first_name);
        $last_name  = trim((string) $last_name);
        $full_name  = trim($first_name . ' ' . $last_name);

        if ('initial' === $this->get_name_display_format() && $first_name && $last_name) {
            return $this->mb_char($first_name) . '. ' . $last_name;
        }

        return $full_name;
    }

    private function get_name_display_format() {
        if (null === $this->name_display_format_cache) {
            $saved = get_option(self::OPTION_KEY, array());
            $format = is_array($saved) && isset($saved['name_display_format']) ? sanitize_key($saved['name_display_format']) : 'full';
            $this->name_display_format_cache = in_array($format, array('full', 'initial'), true) ? $format : 'full';
        }

        return $this->name_display_format_cache;
    }

    private function get_member_initials($post_id) {
        $meta     = $this->get_member_meta($post_id);
        $first    = $meta['first_name'] ? $this->mb_char($meta['first_name']) : '';
        $last     = $meta['last_name'] ? $this->mb_char($meta['last_name']) : '';
        $initials = strtoupper(trim($first . $last));

        if (! $initials) {
            $title_words = preg_split('/\s+/', trim((string) get_the_title($post_id)));
            if (is_array($title_words) && ! empty($title_words)) {
                $title_first = isset($title_words[0]) ? $this->mb_char($title_words[0]) : '';
                $title_last  = isset($title_words[1]) ? $this->mb_char($title_words[1]) : '';
                $initials    = strtoupper(trim($title_first . $title_last));
            }
        }

        return $initials ? $initials : 'M';
    }

    /**
     * Endjahr eines Mitglieds. Ohne eigene Angabe gilt das Jahr des Dienstendes.
     *
     * @param int $post_id Profil-ID.
     * @return string Jahr (JJJJ) oder leer.
     */
    public function get_member_exit_year($post_id) {
        $year = $this->normalize_entry_year(get_post_meta($post_id, self::EXIT_YEAR_META, true));
        if ('' === $year) {
            $end_date = (string) get_post_meta($post_id, self::SERVICE_END_DATE_META, true);
            if (preg_match('/^(\d{4})-\d{2}-\d{2}$/', $end_date, $matches)) {
                $year = $matches[1];
            }
        }

        return $year;
    }

    /**
     * Endjahr aus dem gerade gesendeten Formular oder aus den gespeicherten Daten.
     *
     * @param int $post_id Profil-ID.
     * @return string Jahr (JJJJ) oder leer.
     */
    public function get_requested_member_exit_year($post_id) {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce wird vom aufrufenden Speichervorgang geprüft.
        if (isset($_POST['feuer_mannschaft_exit_year'])) {
            $year = $this->normalize_entry_year(sanitize_text_field(wp_unslash($_POST['feuer_mannschaft_exit_year'])));
            if ('' !== $year) {
                return $year;
            }
            $end_date = isset($_POST['feuer_mannschaft_service_end_date']) ? sanitize_text_field(wp_unslash($_POST['feuer_mannschaft_service_end_date'])) : '';

            return preg_match('/^(\d{4})-\d{2}-\d{2}$/', $end_date, $matches) ? $matches[1] : '';
        }

        return $this->get_member_exit_year($post_id);
    }

    private function format_entry_date($value) {
        return $this->normalize_entry_year($value);
    }

    private function get_related_member_ids($post_id, $limit = 4) {
        $limit    = max(0, (int) $limit);
        $post_ids = array_values(array_map('absint', (array) $this->get_ordered_member_ids($this->get_member_category_ids($post_id))));
        $count    = count($post_ids);

        if ($limit < 1 || $count < 2) {
            return array();
        }

        $current_index = array_search((int) $post_id, $post_ids, true);
        if (false === $current_index) {
            $post_ids = array_values(array_diff($post_ids, array((int) $post_id)));

            return array_slice($post_ids, 0, $limit);
        }

        $related_ids = array();

        for ($offset = 1; $offset < $count && count($related_ids) < $limit; $offset++) {
            $candidate = (int) $post_ids[($current_index + $offset) % $count];

            if ($candidate !== (int) $post_id) {
                $related_ids[] = $candidate;
            }
        }

        return $related_ids;
    }

    private function get_ordered_member_ids($category_ids = array()) {
        return $this->get_active_profile_ids($category_ids, true);
    }

    private function get_active_profile_ids($category_ids = array(), $exclude_custom_links = false) {
        $args = array(
            'post_type'      => self::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'meta_query'     => array(
                array(
                    'key'   => self::PROFILE_META,
                    'value' => '1',
                ),
            ),
            'meta_key'       => self::META_PREFIX . 'sort_order',
            'orderby'        => array(
                'meta_value_num' => 'ASC',
                'title'          => 'ASC',
            ),
            'order'          => 'ASC',
        );

        if (! empty($category_ids)) {
            $args['tax_query'] = array(
                array(
                    'taxonomy'         => 'category',
                    'field'            => 'term_id',
                    'terms'            => array_values(array_map('absint', $category_ids)),
                    'include_children' => true,
                ),
            );
        }

        if ($exclude_custom_links) {
            $args['meta_query'][] = array(
                'relation' => 'OR',
                array(
                    'key'     => self::INVITE_URL_META,
                    'compare' => 'NOT EXISTS',
                ),
                array(
                    'key'   => self::INVITE_URL_META,
                    'value' => '',
                ),
            );
        }

        return get_posts($args);
    }

    private function get_countable_member_ids($category_ids = array()) {
        $post_ids = $this->get_active_profile_ids($category_ids);

        return array_values(
            array_filter(
                array_map('absint', (array) $post_ids),
                function ($post_id) {
                    return ! $this->is_excluded_from_member_count($post_id);
                }
            )
        );
    }

    private function get_member_title_class($post_id) {
        return $this->is_excluded_from_member_count($post_id)
            ? 'feuer-mannschaft-title-excluded'
            : '';
    }

    private function get_member_title_style($post_id) {
        if (! $this->is_excluded_from_member_count($post_id)) {
            return '';
        }

        $settings = $this->get_settings();
        $color    = $this->sanitize_setting_color(
            isset($settings['excluded_title_color']) ? $settings['excluded_title_color'] : '#b22222',
            '#b22222'
        );

        return '' !== $color ? sprintf('color: %s;', $color) : '';
    }

    private function get_allowed_category_ids() {
        $settings = $this->get_settings();
        $allowed  = isset($settings['allowed_categories']) ? (array) $settings['allowed_categories'] : array();

        return array_values(array_unique(array_map('absint', $allowed)));
    }

    private function get_allowed_category_ids_or_null() {
        $allowed_ids = $this->get_allowed_category_ids();

        return empty($allowed_ids) ? null : $allowed_ids;
    }

    private function get_category_choices($allowed_ids = null) {
        $terms = get_categories(
            array(
                'taxonomy'   => 'category',
                'hide_empty' => false,
                'orderby'    => 'name',
                'order'      => 'ASC',
            )
        );

        if (empty($terms) || is_wp_error($terms)) {
            return array();
        }

        $children = array();
        foreach ($terms as $term) {
            $children[(int) $term->parent][] = $term;
        }

        foreach ($children as &$siblings) {
            usort(
                $siblings,
                function ($left, $right) {
                    return strnatcasecmp($left->name, $right->name);
                }
            );
        }
        unset($siblings);

        $choices = array();
        $visited = array();

        $walk = function ($parent_id, $depth) use (&$walk, &$choices, &$visited, $children, $allowed_ids) {
            if (empty($children[$parent_id])) {
                return;
            }

            foreach ($children[$parent_id] as $term) {
                if (isset($visited[$term->term_id])) {
                    continue;
                }

                $visited[$term->term_id] = true;

                if (null === $allowed_ids || in_array((int) $term->term_id, $allowed_ids, true)) {
                    $choices[] = array(
                        'term'  => $term,
                        'depth' => $depth,
                    );
                }

                $walk((int) $term->term_id, $depth + 1);
            }
        };

        $walk(0, 0);

        foreach ($terms as $term) {
            if (isset($visited[$term->term_id])) {
                continue;
            }

            if (null === $allowed_ids || in_array((int) $term->term_id, $allowed_ids, true)) {
                $choices[] = array(
                    'term'  => $term,
                    'depth' => 0,
                );
            }

            $walk((int) $term->term_id, 1);
        }

        return $choices;
    }

    private function get_member_category_id($post_id) {
        $category_ids = $this->get_member_category_ids($post_id);

        return empty($category_ids) ? 0 : (int) $category_ids[0];
    }

    private function get_member_category_ids($post_id) {
        $preferred_category = $this->get_preferred_member_category_id($post_id);

        return $preferred_category > 0 ? array($preferred_category) : array();
    }

    private function get_assigned_post_category_ids($post_id) {
        return array_values(array_map('absint', wp_get_post_categories($post_id, array('fields' => 'ids'))));
    }

    private function get_preferred_member_category_id($post_id) {
        return $this->get_preferred_category_id_from_ids($this->get_assigned_post_category_ids($post_id));
    }

    private function get_preferred_category_id_from_ids($category_ids) {
        $category_ids = array_values(array_filter(array_map('absint', (array) $category_ids)));
        $allowed_ids  = $this->get_allowed_category_ids();

        if (! empty($allowed_ids)) {
            $allowed_category_ids = array_values(array_intersect($category_ids, $allowed_ids));
            if (! empty($allowed_category_ids)) {
                $category_ids = $allowed_category_ids;
            }
        }

        if (empty($category_ids)) {
            return 0;
        }

        usort(
            $category_ids,
            function ($left, $right) {
                return $this->get_category_depth($right) <=> $this->get_category_depth($left);
            }
        );

        return (int) $category_ids[0];
    }

    private function get_category_depth($category_id) {
        return count(get_ancestors((int) $category_id, 'category', 'taxonomy'));
    }

    private function build_member_category_assignment_ids($selected_category, $preserve_ids = array()) {
        $selected_category = absint($selected_category);
        $preserve_ids      = array_values(array_filter(array_map('absint', (array) $preserve_ids)));

        if (! $selected_category || ! term_exists($selected_category, 'category')) {
            return $preserve_ids;
        }

        $assignment_ids = array_merge(
            $preserve_ids,
            array_values(array_map('absint', get_ancestors($selected_category, 'category', 'taxonomy'))),
            array($selected_category)
        );

        return array_values(array_unique(array_filter($assignment_ids)));
    }

    private function get_main_feuer_mannschaft_category_id() {
        $term = get_category_by_slug('feuer-mannschaft');

        return $term instanceof WP_Term ? (int) $term->term_id : 0;
    }

    private function is_relevant_member_category($category_id) {
        $category_id = absint($category_id);
        if (! $category_id || ! term_exists($category_id, 'category')) {
            return false;
        }

        $allowed_ids = $this->get_allowed_category_ids();
        $main_id     = $this->get_main_feuer_mannschaft_category_id();

        if ($main_id && ($category_id === $main_id || cat_is_ancestor_of($main_id, $category_id))) {
            return true;
        }

        if (in_array($category_id, $allowed_ids, true)) {
            return true;
        }

        foreach ($allowed_ids as $allowed_id) {
            if (cat_is_ancestor_of($category_id, $allowed_id) || cat_is_ancestor_of($allowed_id, $category_id)) {
                return true;
            }
        }

        return false;
    }

    private function is_feuer_mannschaft_post($post) {
        $post = get_post($post);

        return $post instanceof WP_Post
            && self::POST_TYPE === $post->post_type
            && '1' === (string) get_post_meta($post->ID, self::PROFILE_META, true);
    }

    private function is_member_post($post) {
        return $this->is_feuer_mannschaft_post($post);
    }

    private function get_invite_url($post_id) {
        return (string) get_post_meta($post_id, self::INVITE_URL_META, true);
    }

    private function is_excluded_from_member_count($post_id) {
        return '1' === (string) get_post_meta($post_id, self::EXCLUDE_FROM_COUNT_META, true);
    }

    private function sanitize_invite_url($value) {
        $value = trim((string) $value);

        if ('' === $value) {
            return '';
        }

        $sanitized = esc_url_raw($value, array('http', 'https', 'mailto', 'tel'));
        if ('' !== $sanitized) {
            return $sanitized;
        }

        return esc_url_raw(home_url('/' . ltrim($value, '/')), array('http', 'https'));
    }

    private function is_member_request() {
        $request_value = 0;

        if (isset($_GET['feuer_mannschaft_profile'])) {
            $request_value = absint(wp_unslash($_GET['feuer_mannschaft_profile']));
        } elseif (isset($_POST['feuer_mannschaft_profile'])) {
            $request_value = absint(wp_unslash($_POST['feuer_mannschaft_profile']));
        }

        return 1 === $request_value;
    }

    private function is_member_category_archive() {
        if (! is_category()) {
            return false;
        }

        $term = get_queried_object();

        return $term instanceof WP_Term && $this->is_relevant_member_category((int) $term->term_id);
    }

    private function mb_char($value) {
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, 1);
        }

        return substr($value, 0, 1);
    }

    private function clamp_int($value, $min, $max) {
        $value = absint($value);

        if ($value < $min) {
            return $min;
        }

        if ($value > $max) {
            return $max;
        }

        return $value;
    }
}

