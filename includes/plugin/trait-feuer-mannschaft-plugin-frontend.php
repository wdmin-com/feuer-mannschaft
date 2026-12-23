<?php
/**
 * Shortcodes, templates, archive/single output and frontend helpers.
 *
 * Part of Feuer_Mannschaft_Plugin (split from the former single class file in 2.7.17).
 * Methods keep their original visibility; constants and properties stay in the class.
 * @package Feuer_Mannschaft
 * @author  Walter Färber <https://wdmin.com>
 */

if (! defined('ABSPATH')) {
    exit;
}

trait Feuer_Mannschaft_Plugin_Frontend {

    public function enqueue_frontend_assets() {
        if (! $this->should_load_frontend_assets()) {
            return;
        }

        $settings    = $this->get_settings();
        $card_width  = max(180, (int) $settings['card_image_width']);
        $card_height = max(180, (int) $settings['card_image_height']);
        $card_grayscale = $this->clamp_int(isset($settings['card_grayscale_strength']) ? $settings['card_grayscale_strength'] : 100, 0, 100);
        $excluded_title_color = $this->sanitize_setting_color(isset($settings['excluded_title_color']) ? $settings['excluded_title_color'] : '#b22222', '#b22222');
        $card_overlay = $this->clamp_int(isset($settings['card_overlay_opacity']) ? $settings['card_overlay_opacity'] : 65, 0, 100) / 100;
        $card_radius = $this->clamp_int(isset($settings['card_radius']) ? $settings['card_radius'] : 12, 0, 40);
        $card_name_size = $this->clamp_int(isset($settings['card_name_size']) ? $settings['card_name_size'] : 24, 16, 42);

        $frontend_css_path = FEUER_MANNSCHAFT_PLUGIN_DIR . 'assets/css/feuer-mannschaft.css';
        $frontend_css_version = file_exists($frontend_css_path) ? (string) filemtime($frontend_css_path) : FEUER_MANNSCHAFT_VERSION;

        wp_enqueue_style(
            'feuer-mannschaft-frontend',
            FEUER_MANNSCHAFT_PLUGIN_URL . 'assets/css/feuer-mannschaft.css',
            array(),
            $frontend_css_version
        );

        wp_add_inline_style(
            'feuer-mannschaft-frontend',
            sprintf(
                '.feuer-mannschaft-archive-page{--feuer-mannschaft-card-aspect-ratio:%1$d / %2$d;--feuer-mannschaft-card-grayscale:%3$d%%;--feuer-card-overlay:%5$s;--feuer-card-radius:%6$dpx;--feuer-card-name-size:%7$dpx;}.feuer-mannschaft-single-page{--feuer-mannschaft-single-height:%8$dpx;--feuer-mannschaft-excluded-title-color:%4$s;}',
                $card_width,
                $card_height,
                $card_grayscale,
                $excluded_title_color,
                $card_overlay,
                $card_radius,
                $card_name_size,
                $this->clamp_int(isset($settings['single_image_height']) ? $settings['single_image_height'] : 620, 240, 2000)
            )
        );

        wp_enqueue_script(
            'feuer-mannschaft-frontend',
            FEUER_MANNSCHAFT_PLUGIN_URL . 'assets/js/feuer-mannschaft.js',
            array(),
            FEUER_MANNSCHAFT_VERSION,
            true
        );

        wp_localize_script(
            'feuer-mannschaft-frontend',
            'feuerMannschaftData',
            array(
                'archiveStorageKey' => 'feuerMannschaftArchiveUrl',
            )
        );
    }


    public function tune_member_queries($query) {
        if (! $query instanceof WP_Query) {
            return;
        }

        if (! is_admin() || ! $query->is_main_query() || ! $this->is_member_list_request()) {
            return;
        }

        $meta_query = $query->get('meta_query');
        if (! is_array($meta_query)) {
            $meta_query = array();
        }

        $meta_query[] = array(
            'key'   => self::PROFILE_META,
            'value' => '1',
        );

        $query->set('meta_query', $meta_query);
        $query->set('meta_key', self::META_PREFIX . 'sort_order');
        $query->set(
            'orderby',
            array(
                'meta_value_num' => 'ASC',
                'title'          => 'ASC',
            )
        );
        $query->set('order', 'ASC');
    }


    public function template_include($template) {
        if (is_singular(self::POST_TYPE) && $this->is_member_post(get_queried_object_id())) {
            return FEUER_MANNSCHAFT_PLUGIN_DIR . 'templates/single-feuer-mannschaft-member.php';
        }

        if (is_post_type_archive(self::POST_TYPE)) {
            return FEUER_MANNSCHAFT_PLUGIN_DIR . 'templates/archive-feuer-mannschaft-member.php';
        }

        if ($this->is_profile_shortcode_page()) {
            return FEUER_MANNSCHAFT_PLUGIN_DIR . 'templates/page-feuer-mannschaft-profile.php';
        }

        if ($this->is_member_category_archive()) {
            return FEUER_MANNSCHAFT_PLUGIN_DIR . 'templates/archive-feuer-mannschaft-member.php';
        }

        return $template;
    }


    public function maybe_block_archived_member_access() {
        if (! is_singular(self::POST_TYPE)) {
            return;
        }

        $post_id = get_queried_object_id();
        if (! $post_id || ! $this->is_member_post($post_id) || 'feuer_archived' !== get_post_status($post_id)) {
            return;
        }

        global $wp_query;

        if ($wp_query instanceof WP_Query) {
            $wp_query->set_404();
        }

        status_header(404);
        nocache_headers();
        $template = get_404_template();
        if ($template) {
            include $template;
        }
        exit;
    }


    public function maybe_redirect_default_single_template_url() {
        if (! is_singular(self::POST_TYPE) || ! $this->is_member_post(get_queried_object_id())) {
            return;
        }

        if (! isset($_GET['feuer_mannschaft_single_template'])) {
            return;
        }

        $requested_template = $this->get_requested_single_template();
        $settings           = $this->get_settings();
        $default_template   = $this->sanitize_template_slug('single', $settings['single_template'], 'standard');

        if ('' === $requested_template || $requested_template === $default_template || 'standard' === $requested_template) {
            wp_safe_redirect(remove_query_arg('feuer_mannschaft_single_template', get_permalink(get_queried_object_id())), 301);
            exit;
        }
    }


    public function shortcode_list($atts) {
        $atts = shortcode_atts(
            array(
                'category'        => 0,
                'mode'            => '',
                'template'        => '',
                'single_template' => '',
            ),
            $atts,
            'feuer_mannschaft_list'
        );

        $template = sanitize_key($atts['template']);
        if ('' === $template && ! empty($atts['mode'])) {
            $template = $this->map_legacy_display_to_template(sanitize_key($atts['mode']));
        }

        return $this->get_credit_comment() . $this->get_archive_markup(
            (int) $atts['category'],
            $template,
            sanitize_key($atts['single_template'])
        );
    }


    public function shortcode_profile($atts) {
        $has_explicit_size = is_array($atts)
            && isset($atts['size'])
            && '' !== trim((string) $atts['size']);

        $atts = shortcode_atts(
            array(
                'id'       => 0,
                'slug'     => '',
                'name'     => '',
                'random'   => 0,
                'category' => '',
                'template' => '',
                'size'     => '',
            ),
            $atts,
            'feuer_mannschaft_profile'
        );

        $post_ids = $this->resolve_shortcode_member_ids(
            array(
                'id'       => $atts['id'],
                'slug'     => $atts['slug'],
                'name'     => $atts['name'],
                'random'   => $atts['random'],
                'count'    => 1,
                'category' => $atts['category'],
            )
        );

        $post_id            = empty($post_ids) ? 0 : (int) $post_ids[0];
        $has_explicit_match = ! empty($atts['id']) || ! empty($atts['slug']) || ! empty($atts['name']) || $this->is_truthy_shortcode_attr($atts['random']);

        if (! $post_id && ! $has_explicit_match && is_singular(self::POST_TYPE) && $this->is_member_post(get_queried_object_id())) {
            $post_id = get_queried_object_id();
        }

        if (! $post_id) {
            return '';
        }

        $template = sanitize_key($atts['template']);
        if (! $has_explicit_size) {
            return $this->get_single_markup($post_id, $template);
        }

        $size = sanitize_key($atts['size']);
        if (! in_array($size, array('compact', 'small', 'medium', 'large'), true)) {
            $size = 'compact';
        }

        if ('' === $template && in_array($size, array('compact', 'small'), true)) {
            $template = 'compact';
        }

        $profile_heights = array(
            'compact' => 240,
            'small'   => 200,
            'medium'  => 340,
            'large'   => 480,
        );
        $markup = $this->get_single_markup($post_id, $template);
        if ('' === $markup) {
            return '';
        }

        return '<div class="feuer-mannschaft-shortcode-profile feuer-mannschaft-shortcode-profile--' . esc_attr($size) . '" style="--feuer-mannschaft-shortcode-profile-height:' . esc_attr($profile_heights[$size]) . 'px">' . $markup . '</div>';
    }


    public function shortcode_members($atts) {
        $atts = shortcode_atts(array(
            'category' => '', 'group' => '', 'department' => '', 'specialty' => '',
            'limit' => -1, 'mentioned_in' => '', 'template' => '',
        ), $atts, 'feuer_members');

        $query_args = array(
            'post_type' => self::POST_TYPE, 'post_status' => 'publish',
            'posts_per_page' => -1 === (int) $atts['limit'] ? -1 : min(100, max(1, absint($atts['limit']))),
            'fields' => 'ids', 'orderby' => array('menu_order' => 'ASC', 'title' => 'ASC'),
            'meta_query' => array(array('key' => self::PROFILE_META, 'value' => '1')),
        );
        $tax_query = array();
        foreach (array('category' => 'category', 'group' => 'feuer_group', 'department' => 'feuer_department', 'specialty' => 'feuer_specialty') as $attribute => $taxonomy) {
            if ('' !== trim((string) $atts[$attribute])) {
                $tax_query[] = array('taxonomy' => $taxonomy, 'field' => 'slug', 'terms' => array_map('sanitize_title', explode(',', $atts[$attribute])));
            }
        }
        if ($tax_query) { $query_args['tax_query'] = array_merge(array('relation' => 'AND'), $tax_query); }
        if ('current' === sanitize_key($atts['mentioned_in']) && get_the_ID()) {
            $ids = get_post_meta(get_the_ID(), Feuer_Mannschaft_Mentions::META_KEY, true);
            $query_args['post__in'] = array_filter(array_map('absint', (array) $ids));
            if (empty($query_args['post__in'])) { return ''; }
        }
        $ids = get_posts($query_args);
        return empty($ids) ? '' : $this->get_selected_members_markup($ids, sanitize_key($atts['template']));
    }


    public function shortcode_org_chart($atts) {
        $atts = shortcode_atts(array('show_empty' => '0'), $atts, 'feuer_org_chart');
        $departments = get_terms(array(
            'taxonomy'   => 'feuer_department',
            'hide_empty' => ! $this->is_truthy_shortcode_attr($atts['show_empty']),
            'orderby'    => 'name',
        ));

        if (is_wp_error($departments) || empty($departments)) {
            return '';
        }

        $sections = array();
        foreach ($departments as $department) {
            $member_ids = get_posts(array(
                'post_type'      => self::POST_TYPE,
                'post_status'    => 'publish',
                'posts_per_page' => -1,
                'fields'         => 'ids',
                'orderby'        => array('menu_order' => 'ASC', 'title' => 'ASC'),
                'tax_query'      => array(array(
                    'taxonomy' => 'feuer_department',
                    'field'    => 'term_id',
                    'terms'    => array($department->term_id),
                )),
                'meta_query'     => array(array('key' => self::PROFILE_META, 'value' => '1')),
            ));

            if (empty($member_ids) && ! $this->is_truthy_shortcode_attr($atts['show_empty'])) {
                continue;
            }

            $sections[] = array('term' => $department, 'member_ids' => $member_ids);
        }

        return $this->render_frontend_template('org-chart', array('sections' => $sections));
    }


    public function shortcode_service_history($atts) {
        $atts = shortcode_atts(array('id' => 0), $atts, 'feuer_service_history');
        $post_id = absint($atts['id']);
        if (! $post_id && is_singular(self::POST_TYPE)) {
            $post_id = get_queried_object_id();
        }

        return $this->render_service_timeline($post_id);
    }


    public function shortcode_function_member($atts) {
        $atts = shortcode_atts(array('funktion' => ''), $atts, 'feuer_mannschaft_funktion');
        $function = sanitize_text_field($atts['funktion']);
        if ('' === trim($function)) {
            return '';
        }

        $matches = $this->find_active_members_by_functions(array($function));
        $member_id = isset($matches[$this->normalize_shortcode_function_label($function)])
            ? absint($matches[$this->normalize_shortcode_function_label($function)])
            : 0;

        return $member_id ? $this->get_selected_members_markup(array($member_id)) : '';
    }


    public function shortcode_officials($atts) {
        $atts = shortcode_atts(
            array(
                'haupt'          => '',
                'stellvertreter' => '',
            ),
            $atts,
            'feuer_mannschaft_verantwortliche'
        );

        $functions = array(
            sanitize_text_field($atts['haupt']),
            sanitize_text_field($atts['stellvertreter']),
        );
        $matches = $this->find_active_members_by_functions($functions);
        $member_ids = array();

        foreach ($functions as $function) {
            $key = $this->normalize_shortcode_function_label($function);
            if ('' !== $key && isset($matches[$key])) {
                $member_id = absint($matches[$key]);
                if ($member_id && ! in_array($member_id, $member_ids, true)) {
                    $member_ids[] = $member_id;
                }
            }
        }

        return empty($member_ids) ? '' : $this->get_selected_members_markup($member_ids);
    }


    private function find_active_members_by_functions($functions) {
        $requested = array();
        foreach ((array) $functions as $function) {
            $key = $this->normalize_shortcode_function_label($function);
            if ('' !== $key) {
                $requested[$key] = true;
            }
        }

        if (empty($requested)) {
            return array();
        }

        $matches = array();
        foreach ($this->get_ordered_member_ids() as $member_id) {
            $meta = $this->get_member_meta($member_id);
            foreach ((array) $meta['function_values'] as $function_value) {
                $key = $this->normalize_shortcode_function_label($function_value);
                if (isset($requested[$key]) && ! isset($matches[$key])) {
                    $matches[$key] = absint($member_id);
                }
            }

            if (count($matches) === count($requested)) {
                break;
            }
        }

        return $matches;
    }


    private function normalize_shortcode_function_label($function) {
        $function = trim((string) $function);
        if ('' === $function) {
            return '';
        }

        if (function_exists('remove_accents')) {
            $function = remove_accents($function);
        }

        $function = strtolower($function);
        $function = preg_replace('/[\s\p{Pd}_]+/u', ' ', $function);

        return trim((string) $function);
    }


    /**
     * [feuer_mannschaft_gruppe] – aktive Profile nach Dienstgrad, Funktion,
     * Ausbildung, Lehrgang oder einem eigenen Zusatzfeld auswählen.
     *
     * Mehrere Werte je Feld mit Komma oder | trennen (einer genügt).
     * Mehrere Felder müssen alle passen, mit verknuepfung="oder" genügt eines.
     * Ein * im Wert ist ein Platzhalter, z. B. funktion="*Förderverein*".
     */
    public function shortcode_filtered_members($atts) {
        $raw_atts = is_array($atts) ? $atts : array();
        $atts     = shortcode_atts(
            array(
                'dienstgrad'      => '',
                'funktion'        => '',
                'ausbildung'      => '',
                'lehrgang'        => '',
                'feld'            => '',
                'wert'            => '',
                'verknuepfung'    => 'und',
                'kategorie'       => '',
                'category'        => '',
                'limit'           => 0,
                'template'        => '',
                'single_template' => '',
                'titel'           => '',
                'title'           => '',
                'beschreibung'    => '',
                'description'     => '',
                'leer'            => '',
            ),
            $atts,
            'feuer_mannschaft_gruppe'
        );

        $member_ids = $this->get_filtered_shortcode_member_ids($atts, $raw_atts, false);
        if (null === $member_ids) {
            return '';
        }

        $limit = absint($atts['limit']);
        if ($limit > 0) {
            $member_ids = array_slice($member_ids, 0, $limit);
        }

        if (empty($member_ids)) {
            return '' !== trim((string) $atts['leer'])
                ? '<p class="feuer-mannschaft-empty">' . esc_html($atts['leer']) . '</p>'
                : '';
        }

        $title       = '' !== trim((string) $atts['titel']) ? $atts['titel'] : $atts['title'];
        $description = '' !== trim((string) $atts['beschreibung']) ? $atts['beschreibung'] : $atts['description'];

        return $this->get_credit_comment() . $this->get_selected_members_markup(
            $member_ids,
            sanitize_key($atts['template']),
            sanitize_key($atts['single_template']),
            sanitize_text_field($title),
            sanitize_text_field($description)
        );
    }


    /**
     * Liefert die passenden aktiven Profil-IDs in der Reihenfolge der Mannschaftsliste,
     * oder null, wenn der Kurzcode keinen Feldfilter enthält.
     */
    private function get_filtered_shortcode_member_ids($atts, $raw_atts, $countable_only) {
        $criteria = $this->build_member_field_filter_criteria($atts, $raw_atts);
        if (empty($criteria)) {
            return null;
        }

        $category_value = isset($atts['kategorie']) && '' !== trim((string) $atts['kategorie'])
            ? $atts['kategorie']
            : (isset($atts['category']) ? $atts['category'] : '');
        $category_ids = $this->normalize_shortcode_category_ids($category_value);
        if ($this->has_shortcode_category_filter($category_value) && empty($category_ids)) {
            return array();
        }

        $candidate_ids = $countable_only
            ? $this->get_countable_member_ids($category_ids)
            : $this->get_ordered_member_ids($category_ids);
        $candidate_ids = array_values(array_filter(array_map('absint', (array) $candidate_ids)));
        if (empty($candidate_ids)) {
            return array();
        }

        if (function_exists('update_meta_cache')) {
            update_meta_cache('post', $candidate_ids);
        }

        $match_any = in_array(
            $this->normalize_shortcode_function_label(isset($atts['verknuepfung']) ? $atts['verknuepfung'] : ''),
            array('oder', 'or', 'eines', 'any'),
            true
        );

        $matches = array();
        foreach ($candidate_ids as $member_id) {
            if ($this->member_matches_field_filter($member_id, $criteria, $match_any)) {
                $matches[] = $member_id;
            }
        }

        return $matches;
    }


    /**
     * Wandelt die Kurzcode-Attribute in Filterkriterien um:
     * array( array('field' => 'rank', 'visibility' => 'rank', 'patterns' => array(...)), ... )
     */
    private function build_member_field_filter_criteria($atts, $raw_atts = array()) {
        $criteria = array();
        $fixed    = array(
            'dienstgrad' => 'rank',
            'funktion'   => 'function',
            'ausbildung' => 'education',
            'lehrgang'   => 'lehrgang',
        );

        foreach ($fixed as $attribute => $field) {
            $patterns = $this->parse_member_filter_patterns(isset($atts[$attribute]) ? $atts[$attribute] : '');
            if (! empty($patterns)) {
                $criteria[] = array('field' => $field, 'visibility' => $field, 'patterns' => $patterns);
            }
        }

        $custom_groups = array();
        foreach ($this->get_field_option_groups() as $group) {
            if ('custom' === (isset($group['source']) ? $group['source'] : '') && ! empty($group['custom_key'])) {
                $custom_groups[] = $group;
            }
        }

        // feld="Fachgebiet" wert="Funk": eigenes Zusatzfeld nach Bezeichnung oder Schlüssel.
        $field_name = isset($atts['feld']) ? trim((string) $atts['feld']) : '';
        if ('' !== $field_name) {
            $group    = $this->find_custom_field_group_for_filter($custom_groups, $field_name);
            $patterns = $this->parse_member_filter_patterns(isset($atts['wert']) && '' !== trim((string) $atts['wert']) ? $atts['wert'] : '*');
            if (null === $group) {
                // Unbekanntes Feld: nichts anzeigen statt die ganze Mannschaft.
                $criteria[] = array('field' => '__none__', 'visibility' => '__none__', 'patterns' => $patterns);
            } else {
                $criteria[] = array('field' => 'custom:' . $group['custom_key'], 'visibility' => $group['custom_key'], 'patterns' => $patterns);
            }
        }

        // Zusatzfelder auch direkt über ihren Schlüssel, z. B. fachgebiet="Funk".
        foreach ($custom_groups as $group) {
            $key = $group['custom_key'];
            if (isset($fixed[$key]) || in_array($key, array('feld', 'wert'), true) || ! isset($raw_atts[$key])) {
                continue;
            }

            $patterns = $this->parse_member_filter_patterns($raw_atts[$key]);
            if (! empty($patterns)) {
                $criteria[] = array('field' => 'custom:' . $key, 'visibility' => $key, 'patterns' => $patterns);
            }
        }

        return $criteria;
    }


    private function find_custom_field_group_for_filter($custom_groups, $field_name) {
        $wanted_label = $this->normalize_shortcode_function_label($field_name);
        $wanted_key   = sanitize_key($field_name);

        foreach ($custom_groups as $group) {
            if ($wanted_key === $group['custom_key'] || $wanted_label === $this->normalize_shortcode_function_label($group['label'])) {
                return $group;
            }
        }

        return null;
    }


    private function parse_member_filter_patterns($value) {
        $value = sanitize_text_field((string) $value);
        if ('' === trim($value)) {
            return array();
        }

        $patterns = array();
        foreach (preg_split('/\s*[,|]\s*/u', $value) as $token) {
            $token = $this->normalize_shortcode_function_label($token);
            if ('' !== $token) {
                $patterns[$token] = $token;
            }
        }

        return array_values($patterns);
    }


    private function member_matches_field_filter($member_id, $criteria, $match_any = false) {
        $meta = $this->get_member_meta($member_id);

        foreach ($criteria as $criterion) {
            $is_match = false;
            if ((bool) apply_filters('feuer_mannschaft_field_visible', true, $criterion['visibility'], absint($member_id))) {
                foreach ($this->get_member_filter_field_values($meta, $criterion['field']) as $value) {
                    if ($this->member_filter_value_matches($value, $criterion['patterns'])) {
                        $is_match = true;
                        break;
                    }
                }
            }

            if ($match_any && $is_match) {
                return true;
            }

            if (! $match_any && ! $is_match) {
                return false;
            }
        }

        return ! $match_any;
    }


    private function get_member_filter_field_values($meta, $field) {
        switch ($field) {
            case 'rank':
                return '' !== trim((string) $meta['rank']) ? array((string) $meta['rank']) : array();
            case 'function':
                return (array) $meta['function_values'];
            case 'education':
                return (array) $meta['education_values'];
            case 'lehrgang':
                return (array) $meta['lehrgang_values'];
        }

        if (0 === strpos($field, 'custom:')) {
            $key = substr($field, 7);
            return isset($meta['custom_fields'][$key]) ? (array) $meta['custom_fields'][$key] : array();
        }

        return array();
    }


    private function member_filter_value_matches($value, $patterns) {
        $value = $this->normalize_shortcode_function_label($value);
        if ('' === $value) {
            return false;
        }

        foreach ((array) $patterns as $pattern) {
            if (false === strpos($pattern, '*')) {
                if ($pattern === $value) {
                    return true;
                }

                continue;
            }

            $regex = '/^' . str_replace('\*', '.*', preg_quote($pattern, '/')) . '$/u';
            if (preg_match($regex, $value)) {
                return true;
            }
        }

        return false;
    }


    public function shortcode_archived_members($atts) {
        $atts = shortcode_atts(array('limit' => -1), $atts, 'feuer_archived_members');
        $limit = -1 === (int) $atts['limit'] ? -1 : min(100, max(1, absint($atts['limit'])));
        $member_ids = get_posts(array(
            'post_type'      => self::POST_TYPE,
            'post_status'    => 'feuer_archived',
            'posts_per_page' => $limit,
            'fields'         => 'ids',
            'orderby'        => 'title',
            'order'          => 'ASC',
            'meta_query'     => array(array('key' => self::PROFILE_META, 'value' => '1')),
        ));

        if (empty($member_ids)) {
            return '';
        }

        return $this->render_frontend_template('archived-members', array(
            'member_ids' => $member_ids,
        ));
    }


    public function render_service_timeline($post_id) {
        if (! apply_filters('feuer_mannschaft_field_visible', true, 'service_history', absint($post_id))) {
            return '';
        }
        $events = $this->get_service_history($post_id);
        if (empty($events)) {
            return '';
        }

        return $this->render_frontend_template('service-timeline', array(
            'events'      => $events,
            'event_types' => $this->get_service_history_types(),
            'post_id'     => absint($post_id),
        ));
    }


    public function shortcode_count($atts) {
        $raw_atts = is_array($atts) ? $atts : array();
        $atts     = shortcode_atts(
            array(
                'category'     => '',
                'kategorie'    => '',
                'text'         => '',
                'dienstgrad'   => '',
                'funktion'     => '',
                'ausbildung'   => '',
                'lehrgang'     => '',
                'feld'         => '',
                'wert'         => '',
                'verknuepfung' => 'und',
            ),
            $atts,
            'feuer_mannschaft_count'
        );

        $filtered_ids = $this->get_filtered_shortcode_member_ids($atts, $raw_atts, true);
        if (null !== $filtered_ids) {
            $count = count($filtered_ids);
        } else {
            $category_value = '' !== trim((string) $atts['kategorie']) ? $atts['kategorie'] : $atts['category'];
            $category_ids   = $this->normalize_shortcode_category_ids($category_value);
            $count          = $this->has_shortcode_category_filter($category_value) && empty($category_ids)
                ? 0
                : count($this->get_countable_member_ids($category_ids));
        }

        if ('' !== trim((string) $atts['text'])) {
            return esc_html($this->format_shortcode_count_text($atts['text'], $count));
        }

        return (string) $count;
    }


    public function shortcode_cards($atts) {
        $has_explicit_card_sizing = is_array($atts)
            && (isset($atts['size']) || isset($atts['columns']) || isset($atts['image_height']) || isset($atts['image_fit']));
        $has_card_options = is_array($atts)
            && (isset($atts['card_text']) || isset($atts['show_name']) || isset($atts['show_rank']) || isset($atts['show_function']) || isset($atts['show_job_title']) || isset($atts['width']));

        $atts = shortcode_atts(
            array(
                'id'              => 0,
                'slug'            => '',
                'name'            => '',
                'random'          => 0,
                'count'           => 1,
                'category'        => '',
                'design'          => '',
                'template'        => '',
                'single_template' => '',
                'title'           => '',
                'description'     => '',
                'size'            => 'small',
                'columns'         => 4,
                'image_height'    => 0,
                'image_fit'       => '',
                'card_text'       => '',
                'show_name'       => 1,
                'show_rank'       => 1,
                'show_function'   => 1,
                'show_job_title'  => 0,
                'width'           => 0,
            ),
            $atts,
            'feuer_mannschaft_cards'
        );

        $post_ids = $this->resolve_shortcode_member_ids(
            array(
                'id'       => $atts['id'],
                'slug'     => $atts['slug'],
                'name'     => $atts['name'],
                'random'   => $atts['random'],
                'count'    => $atts['count'],
                'category' => $atts['category'],
            )
        );

        if (empty($post_ids)) {
            return '';
        }

        // Render the same full-size card component used by the main Mannschaft list.
        // Per-shortcode size, columns, image and visibility options are intentionally ignored.
        if ('card' === sanitize_key($atts['design'])) {
            $settings = $this->get_settings();
            $classes = $this->get_archive_card_display_classes($settings);
            $markup = '<div class="container py-5 feuer-mannschaft-archive-page ' . esc_attr($classes) . ' feuer-mannschaft-template-team-grid feuer-mannschaft-shortcode-card-match">';
            $markup .= '<div class="feuer-mannschaft-member-grid">';

            foreach ($post_ids as $post_id) {
                $markup .= $this->get_member_team_card_markup($post_id, '');
            }

            $markup .= '</div></div>';

            return $markup;
        }

        if (! $has_explicit_card_sizing && ! $has_card_options) {
            return $this->get_selected_members_markup(
                $post_ids,
                sanitize_key($atts['template']),
                sanitize_key($atts['single_template']),
                sanitize_text_field($atts['title']),
                sanitize_text_field($atts['description'])
            );
        }

        $size = sanitize_key($atts['size']);
        if (! in_array($size, array('small', 'medium', 'large'), true)) {
            $size = 'small';
        }

        $columns = min(4, max(1, absint($atts['columns'])));
        $default_image_height = array(
            'small'  => 220,
            'medium' => 300,
            'large'  => 380,
        );
        $image_height = absint($atts['image_height']);
        if ($image_height < 120) {
            $image_height = $default_image_height[$size];
        }
        $image_height = min(600, $image_height);
        $image_fit = sanitize_key($atts['image_fit']);
        if (! in_array($image_fit, array('cover', 'contain'), true)) {
            $image_fit = 'cover';
        }

        $style = sprintf(
            '--feuer-mannschaft-shortcode-columns:%1$d;--feuer-mannschaft-shortcode-image-height:%2$dpx;',
            $columns,
            $image_height
        );
        $card_width = 0;
        if (preg_match('/^\s*(\d{2,4})(?:px)?\s*$/i', (string) $atts['width'], $width_match)) {
            $card_width = min(1200, max(120, absint($width_match[1])));
            $style .= '--feuer-mannschaft-shortcode-card-width:' . $card_width . 'px;';
        }
        $archive_template = sanitize_key($atts['template']);

        $previous_card_context = $this->shortcode_card_context;
        if ($has_card_options) {
            $this->shortcode_card_context = array(
                'text'           => sanitize_text_field($atts['card_text']),
                'show_name'      => ! in_array(strtolower((string) $atts['show_name']), array('0', 'false', 'no', 'off'), true),
                'show_rank'      => ! in_array(strtolower((string) $atts['show_rank']), array('0', 'false', 'no', 'off'), true),
                'show_function'  => ! in_array(strtolower((string) $atts['show_function']), array('0', 'false', 'no', 'off'), true),
                'show_job_title' => in_array(strtolower((string) $atts['show_job_title']), array('1', 'true', 'yes', 'on'), true),
            );
        }
        try {
            $markup = $this->get_selected_members_markup(
                $post_ids,
                $archive_template,
                sanitize_key($atts['single_template']),
                sanitize_text_field($atts['title']),
                sanitize_text_field($atts['description'])
            );
        } finally {
            $this->shortcode_card_context = $previous_card_context;
        }

        if ('' === $markup) {
            return '';
        }

        $width_class = $card_width ? ' feuer-mannschaft-shortcode-cards--fixed-width' : '';
        return '<div class="feuer-mannschaft-shortcode-cards feuer-mannschaft-shortcode-cards--' . esc_attr($size) . ' feuer-mannschaft-shortcode-cards--columns-' . esc_attr($columns) . ' feuer-mannschaft-shortcode-cards--image-fit-' . esc_attr($image_fit) . $width_class . '" style="' . esc_attr($style) . '">' . $markup . '</div>';
    }


    public function render_archive_page() {
        $category_id = 0;

        if ($this->is_member_category_archive()) {
            $term = get_queried_object();
            if ($term instanceof WP_Term) {
                $category_id = (int) $term->term_id;
            }
        }

        echo $this->get_archive_markup($category_id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }


    public function render_single_page() {
        echo $this->get_single_markup(get_queried_object_id(), $this->get_requested_single_template()); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }


    public function maybe_redirect_legacy_profile_url() {
        if (! is_404()) {
            return;
        }

        $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
        if ('' === $request_uri) {
            return;
        }

        $matches = get_posts(
            array(
                'post_type'      => self::POST_TYPE,
                'post_status'    => array('publish', 'private', 'draft', 'pending', 'future', 'feuer_archived'),
                'posts_per_page' => 1,
                'fields'         => 'ids',
                'meta_query'     => array(
                    array(
                        'key'   => self::OLD_PERMALINK_META,
                        'value' => untrailingslashit((string) wp_parse_url($request_uri, PHP_URL_PATH)),
                    ),
                ),
            )
        );

        if (! empty($matches)) {
            wp_safe_redirect(get_permalink((int) $matches[0]), 301);
            exit;
        }
    }


    public function get_archive_markup($preset_category = 0, $preset_template = '', $preset_single_template = '') {
        $settings         = $this->get_settings();
        $archive_template = $this->sanitize_template_slug('archive', $preset_template, $settings['archive_template']);
        $single_template  = $this->sanitize_template_slug('single', $preset_single_template, $settings['single_template']);
        $query            = $this->get_members_query($preset_category);
        $term             = $preset_category > 0 ? get_category($preset_category) : null;
        $title            = $term instanceof WP_Term ? $term->name : 'Mannschaft';
        $description      = $this->get_archive_description($term);

        $output = $this->render_template_file(
            'archive',
            $archive_template,
            array(
                'settings'         => $settings,
                'card_display_classes' => $this->get_archive_card_display_classes($settings),
                'query'            => $query,
                'term'             => $term,
                'category_id'      => (int) $preset_category,
                'title'            => $title,
                'description'      => $description,
                'archive_template' => $archive_template,
                'single_template'  => $single_template,
            )
        );

        wp_reset_postdata();

        return $output;
    }


    private function get_archive_card_display_classes($settings) {
        $settings = is_array($settings) ? $settings : array();
        $preset = isset($settings['card_preset']) ? sanitize_html_class($settings['card_preset']) : 'classic';
        $position = isset($settings['card_text_position']) ? sanitize_html_class($settings['card_text_position']) : 'bottom';
        $classes = array('feuer-card-preset-' . $preset, 'feuer-card-text-' . $position);

        if (empty($settings['card_show_rank'])) {
            $classes[] = 'feuer-card-hide-rank';
        }
        if (empty($settings['card_show_function'])) {
            $classes[] = 'feuer-card-hide-function';
        }

        if (empty($settings['card_overlay_enabled'])) {
            $classes[] = 'feuer-card-darkening-disabled';
        }

        if (empty($settings['card_gradient_enabled'])) {
            $classes[] = 'feuer-card-gradient-disabled';
        }

        return implode(' ', $classes);
    }


    private function get_archive_description($term) {
        if ($term instanceof WP_Term) {
            $description = trim((string) wp_strip_all_tags((string) term_description($term, 'category')));
            if ($description !== '') {
                return $description;
            }

            return 'Hier stellen wir unser Team vor';
        }

        return 'Hier stellen wir unser Team vor';
    }


    public function get_single_markup($post_id, $preset_template = '') {
        $post = get_post($post_id);
        if (! $post instanceof WP_Post || ! $this->is_member_post($post)) {
            return '';
        }
        $post = clone $post;
        if (! apply_filters('feuer_mannschaft_field_visible', true, 'content', $post_id)) {
            $post->post_content = '';
        }

        $settings        = $this->get_settings();
        $single_template = $this->resolve_single_template_slug($preset_template);
        $meta            = $this->get_member_meta($post_id);
        $gallery         = $this->get_member_gallery($post_id);
        if (! apply_filters('feuer_mannschaft_field_visible', true, 'gallery', $post_id)) {
            $gallery = array();
        }
        $nav             = ! empty($settings['single_navigation_enabled'])
            ? $this->get_adjacent_members($post_id)
            : array('prev' => 0, 'next' => 0);
        $back_url        = $this->get_member_back_url($post_id);
        $name            = $this->get_member_display_name($post_id);
        $has_slider      = (int) $settings['enable_gallery'] === 1 && count($gallery) > 1;
        $media_style     = esc_attr(sprintf('--feuer-mannschaft-single-height: %dpx;', (int) $settings['single_image_height']));
        $related_ids     = $this->get_related_member_ids($post_id, 3);
        $detail_rows     = $this->get_single_detail_rows($post_id);
        $contact_buttons_markup = $this->get_member_contact_buttons_markup($post_id, $settings);
        $admin_notice_markup    = $this->get_member_admin_notice_markup($post_id);

        return $this->render_template_file(
            'single',
            $single_template,
            array(
                'settings'        => $settings,
                'single_template' => $single_template,
                'post'            => $post,
                'post_id'         => $post_id,
                'meta'            => $meta,
                'gallery'         => $gallery,
                'nav'             => $nav,
                'back_url'        => $back_url,
                'name'            => $name,
                'has_slider'      => $has_slider,
                'media_style'     => $media_style,
                'related_ids'     => $related_ids,
                'detail_rows'     => $detail_rows,
                'contact_buttons_markup' => $contact_buttons_markup,
                'admin_notice_markup'    => $admin_notice_markup,
                'title_class'     => $this->get_member_title_class($post_id),
                'title_style'     => $this->get_member_title_style($post_id),
            )
        );
    }


    private function get_archive_card_markup($post_id, $display_mode, $single_template = '') {
        $meta        = $this->get_member_meta($post_id);
        $name        = $this->get_member_display_name($post_id);
        $description = $meta['description'] ? wp_trim_words($meta['description'], 24, '...') : '';
        $modal_id    = 'feuerMannschaftModal-' . $post_id;
        $detail_rows = $this->get_single_detail_rows($post_id, 4);
        $function    = trim((string) $meta['function']);
        $profile_url = $this->get_member_permalink($post_id, $single_template);
        $card_context = is_array($this->shortcode_card_context) ? $this->shortcode_card_context : array();

        return $this->render_template_file(
            'uebersicht',
            'member-card',
            array(
                'post_id'      => $post_id,
                'meta'         => $meta,
                'name'         => $name,
                'description'  => $description,
                'modal_id'     => $modal_id,
                'detail_rows'  => $detail_rows,
                'function'     => $function,
                'profile_url'  => $profile_url,
                'display_mode' => $display_mode,
                'title_class'  => $this->get_member_title_class($post_id),
                'title_style'  => $this->get_member_title_style($post_id),
                'card_text'    => isset($card_context['text']) ? $card_context['text'] : '',
                'card_options' => $card_context,
            )
        );
    }


    private function get_archive_row_markup($post_id, $single_template = '') {
        $meta         = $this->get_member_meta($post_id);
        $name         = $this->get_member_display_name($post_id);
        $detail_rows  = $this->get_single_detail_rows($post_id, 3);
        $description  = $meta['description'] ? wp_trim_words($meta['description'], 18, '...') : '';
        $profile_url  = $this->get_member_permalink($post_id, $single_template);
        $role_caption = $meta['function'] ? $meta['function'] : $meta['rank'];

        return $this->render_template_file(
            'uebersicht',
            'member-row',
            array(
                'post_id'      => $post_id,
                'name'         => $name,
                'detail_rows'  => $detail_rows,
                'description'  => $description,
                'profile_url'  => $profile_url,
                'role_caption' => $role_caption,
                'title_class'  => $this->get_member_title_class($post_id),
                'title_style'  => $this->get_member_title_style($post_id),
            )
        );
    }


    private function get_archive_grid_markup($post_id, $layout, $single_template = '') {
        if ('team-grid' === $layout) {
            return $this->get_member_team_card_markup($post_id, $single_template);
        }

        return $this->get_member_standard_card_markup($post_id, $single_template);
    }


    private function get_member_standard_card_markup($post_id, $single_template = '') {
        $meta         = $this->get_member_meta($post_id);
        $name         = $this->get_member_display_name($post_id);
        $profile_url  = $this->get_member_permalink($post_id, $single_template);
        $role_caption = $meta['function'];
        $rank_caption = $meta['rank'];

        return $this->render_frontend_template(
            'member-standard-card',
            array(
                'member_id'    => $post_id,
                'name'         => $name,
                'profile_url'  => $profile_url,
                'role_caption' => $role_caption,
                'rank_caption' => $rank_caption,
                'title_class'  => $this->get_member_title_class($post_id),
                'title_style'  => $this->get_member_title_style($post_id),
            )
        );
    }


    private function get_member_team_card_markup($post_id, $single_template = '') {
        $meta         = $this->get_member_meta($post_id);
        $name         = $this->get_member_display_name($post_id);
        $role_caption = $meta['function'];
        $rank_caption = $meta['rank'];
        $profile_url  = $this->get_member_permalink($post_id, $single_template);

        return $this->render_frontend_template(
            'member-team-card',
            array(
                'member_id'    => $post_id,
                'name'         => $name,
                'role_caption' => $role_caption,
                'rank_caption' => $rank_caption,
                'profile_url'  => $profile_url,
                'title_class'  => $this->get_member_title_class($post_id),
                'title_style'  => $this->get_member_title_style($post_id),
            )
        );
    }


    private function get_members_query($category_id = 0) {
        $args = array(
            'post_type'      => self::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => -1,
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

        if ($category_id > 0) {
            $args['tax_query'] = array(
                array(
                    'taxonomy'         => 'category',
                    'field'            => 'term_id',
                    'terms'            => array((int) $category_id),
                    'include_children' => true,
                ),
            );
        }

        return new WP_Query($args);
    }


    private function get_members_query_by_ids($post_ids) {
        $post_ids = array_values(array_filter(array_map('absint', (array) $post_ids)));

        if (empty($post_ids)) {
            return new WP_Query(
                array(
                    'post_type'      => self::POST_TYPE,
                    'post_status'    => 'publish',
                    'posts_per_page' => 0,
                )
            );
        }

        return new WP_Query(
            array(
                'post_type'           => self::POST_TYPE,
                'post_status'         => 'publish',
                'posts_per_page'      => count($post_ids),
                'post__in'            => $post_ids,
                'orderby'             => 'post__in',
                'ignore_sticky_posts' => true,
                'meta_query'          => array(
                    array(
                        'key'   => self::PROFILE_META,
                        'value' => '1',
                    ),
                ),
            )
        );
    }


    private function get_current_url_without_filter() {
        $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
        $base_url    = home_url($request_uri);

        return remove_query_arg('feuer_mannschaft_category', $base_url);
    }


    private function map_legacy_display_to_template($display_mode) {
        switch (sanitize_key($display_mode)) {
            case 'modal':
                return 'cards-modal';
            case 'list':
                return 'list';
            default:
                return 'cards';
        }
    }


    private function get_requested_single_template() {
        if (! isset($_GET['feuer_mannschaft_single_template'])) {
            return '';
        }

        return sanitize_key(wp_unslash($_GET['feuer_mannschaft_single_template']));
    }


    private function resolve_single_template_slug($preset_template = '') {
        $settings = $this->get_settings();
        $preset   = sanitize_key($preset_template);

        if ('' === $preset) {
            $preset = $this->get_requested_single_template();
        }

        return $this->sanitize_template_slug('single', $preset, $settings['single_template']);
    }


    private function get_selected_members_markup($post_ids, $preset_template = '', $preset_single_template = '', $title = '', $description = '') {
        $post_ids = array_values(array_filter(array_map('absint', (array) $post_ids)));
        if (empty($post_ids)) {
            return '';
        }

        $settings         = $this->get_settings();
        $archive_template = $this->sanitize_template_slug('archive', $preset_template, $settings['archive_template']);
        $single_template  = $this->sanitize_template_slug('single', $preset_single_template, $settings['single_template']);
        $query            = $this->get_members_query_by_ids($post_ids);

        $output = $this->render_template_file(
            'archive',
            $archive_template,
            array(
                'settings'         => $settings,
                'card_display_classes' => $this->get_archive_card_display_classes($settings),
                'query'            => $query,
                'term'             => null,
                'category_id'      => 0,
                'title'            => $title,
                'description'      => $description,
                'archive_template' => $archive_template,
                'single_template'  => $single_template,
            )
        );

        wp_reset_postdata();

        return $output;
    }


    private function render_template_file($type, $slug, $context = array()) {
        $file = $this->get_template_file($type, $slug);
        if (! $file) {
            return '';
        }

        if (! empty($context)) {
            extract($context, EXTR_SKIP);
        }

        ob_start();
        include $file;

        return ob_get_clean();
    }


    private function render_admin_template($slug, $context = array()) {
        $file = $this->get_admin_template_file($slug);

        if (! $file) {
            return '';
        }

        if (! empty($context)) {
            extract($context, EXTR_SKIP);
        }

        ob_start();
        include $file;

        return ob_get_clean();
    }


    private function render_frontend_template($slug, $context = array()) {
        $file = $this->get_frontend_template_file($slug);

        if (! $file) {
            return '';
        }

        if (! empty($context)) {
            extract($context, EXTR_SKIP);
        }

        ob_start();
        include $file;

        return ob_get_clean();
    }


    public function render_mentions_block($post_id) {
        return $this->mentions->render_mentions_block($post_id);
    }


    private function get_admin_template_file($slug) {
        $slug = trim((string) $slug, '/');
        $file = FEUER_MANNSCHAFT_PLUGIN_DIR . 'templates/admin/' . $slug . '.php';

        return file_exists($file) ? $file : '';
    }


    private function get_frontend_template_file($slug) {
        $slug = trim((string) $slug, '/');
        $file = FEUER_MANNSCHAFT_PLUGIN_DIR . 'templates/frontend/' . $slug . '.php';

        return file_exists($file) ? $file : '';
    }


    private function get_template_choices($type) {
        $type = sanitize_key($type);

        if (isset($this->template_choices_cache[$type])) {
            return $this->template_choices_cache[$type];
        }

        $directory = $this->get_template_directory($type);
        if (! is_dir($directory)) {
            $this->template_choices_cache[$type] = array();

            return $this->template_choices_cache[$type];
        }

        $files = glob(trailingslashit($directory) . '*.php');
        if (empty($files)) {
            $this->template_choices_cache[$type] = array();

            return $this->template_choices_cache[$type];
        }

        natcasesort($files);

        $choices = array();
        foreach ($files as $file) {
            $slug    = sanitize_key(wp_basename($file, '.php'));
            $headers = $this->read_template_headers($file);

            $choices[$slug] = array(
                'slug'        => $slug,
                'label'       => '' !== $headers['name'] ? $headers['name'] : ucwords(str_replace(array('-', '_'), ' ', $slug)),
                'description' => $headers['description'],
                'file'        => $file,
            );
        }

        $this->template_choices_cache[$type] = $choices;

        return $this->template_choices_cache[$type];
    }


    private function get_template_file($type, $slug) {
        $choices = $this->get_template_choices($type);
        $slug    = $this->sanitize_template_slug($type, $slug);

        return isset($choices[$slug]['file']) ? $choices[$slug]['file'] : '';
    }


    private function sanitize_template_slug($type, $slug, $fallback = '') {
        $choices  = $this->get_template_choices($type);
        $slug     = sanitize_key($slug);
        $fallback = sanitize_key($fallback);

        if ('' !== $slug && isset($choices[$slug])) {
            return $slug;
        }

        if ('' !== $fallback && isset($choices[$fallback])) {
            return $fallback;
        }

        $available = array_keys($choices);

        return empty($available) ? '' : (string) reset($available);
    }


    private function get_template_directory($type) {
        $type = sanitize_key($type);

        if ('archive' === $type) {
            $type = 'uebersicht';
        } elseif ('single' === $type) {
            $type = 'profil';
        }

        return FEUER_MANNSCHAFT_PLUGIN_DIR . 'templates/' . $type;
    }


    private function read_template_headers($file) {
        $defaults = array(
            'name'        => '',
            'description' => '',
        );

        $contents = file_exists($file) ? (string) file_get_contents($file, false, null, 0, 8192) : '';
        if ('' === $contents) {
            return $defaults;
        }

        $map = array(
            'name'        => '/^[ \t\/*#@]*Template Name:\s*(.+)$/mi',
            'description' => '/^[ \t\/*#@]*(?:Description|Beschreibung):\s*(.+)$/mi',
        );

        foreach ($map as $key => $pattern) {
            if (preg_match($pattern, $contents, $matches)) {
                $defaults[$key] = trim(wp_strip_all_tags($matches[1]));
            }
        }

        return $defaults;
    }


    private function resolve_shortcode_member_ids($args = array()) {
        $defaults = array(
            'id'       => 0,
            'slug'     => '',
            'name'     => '',
            'random'   => 0,
            'count'    => 1,
            'category' => '',
        );

        $args               = wp_parse_args($args, $defaults);
        $category_requested = $this->has_shortcode_category_filter($args['category']);
        $category_ids       = $this->normalize_shortcode_category_ids($args['category']);
        $count              = $this->normalize_shortcode_count($args['count']);
        $member_id          = 0;
        $has_explicit_selector = ! empty($args['id'])
            || '' !== trim((string) $args['slug'])
            || '' !== trim((string) $args['name']);

        if ($category_requested && empty($category_ids)) {
            return array();
        }

        if (! empty($args['id'])) {
            $member_id = $this->validate_shortcode_member_id(absint($args['id']), $category_ids);
        }

        if (! $member_id && ! empty($args['slug'])) {
            $member_id = $this->find_member_id_by_slug($args['slug'], $category_ids);
        }

        if (! $member_id && ! empty($args['name'])) {
            $member_id = $this->find_member_id_by_name($args['name'], $category_ids);
        }

        if ($member_id) {
            return array($member_id);
        }

        // Never substitute the first profile when an explicit selector did not match.
        if ($has_explicit_selector) {
            return array();
        }

        $post_ids = $this->get_ordered_member_ids($category_ids);
        if (empty($post_ids)) {
            return array();
        }

        if ($this->is_truthy_shortcode_attr($args['random'])) {
            shuffle($post_ids);
        }

        return array_slice($post_ids, 0, $count);
    }


    private function normalize_shortcode_category_ids($value) {
        if (is_array($value)) {
            $tokens = $value;
        } elseif (is_string($value)) {
            $tokens = preg_split('/\s*,\s*/', trim($value));
        } elseif (is_numeric($value)) {
            $tokens = array((string) $value);
        } else {
            $tokens = array();
        }

        $resolved = array();
        foreach ((array) $tokens as $token) {
            $token = is_scalar($token) ? trim((string) $token) : '';
            if ('' === $token) {
                continue;
            }

            if (ctype_digit($token)) {
                $category_id = absint($token);
                if ($category_id && term_exists($category_id, 'category')) {
                    $resolved[] = $category_id;
                }

                continue;
            }

            $term = get_category_by_slug(sanitize_title($token));
            if (! $term instanceof WP_Term) {
                $term = get_term_by('name', $token, 'category');
            }

            if ($term instanceof WP_Term) {
                $resolved[] = (int) $term->term_id;
            }
        }

        $resolved = array_values(array_unique(array_filter(array_map('absint', $resolved))));
        $allowed  = $this->get_allowed_category_ids();

        if (! empty($allowed)) {
            $resolved = array_values(array_intersect($resolved, $allowed));
        }

        return $resolved;
    }


    private function has_shortcode_category_filter($value) {
        if (is_array($value)) {
            foreach ($value as $item) {
                if ('' !== trim((string) $item)) {
                    return true;
                }
            }

            return false;
        }

        if (is_numeric($value)) {
            return absint($value) > 0;
        }

        return '' !== trim((string) $value);
    }


    private function normalize_shortcode_count($value) {
        $count = absint($value);

        if ($count < 1) {
            $count = 1;
        }

        return min($count, 5000);
    }


    private function validate_shortcode_member_id($post_id, $category_ids = array()) {
        $post = get_post($post_id);
        if (! $post instanceof WP_Post || ! $this->is_member_post($post) || 'publish' !== $post->post_status) {
            return 0;
        }

        if (! empty($category_ids)) {
            $member_categories = $this->get_member_category_ids($post_id);
            if (empty(array_intersect($member_categories, $category_ids))) {
                return 0;
            }
        }

        return (int) $post_id;
    }


    private function is_truthy_shortcode_attr($value) {
        if (is_bool($value)) {
            return $value;
        }

        $value = strtolower(trim((string) $value));

        return in_array($value, array('1', 'true', 'yes', 'ja', 'on', 'zufall'), true);
    }


    private function format_shortcode_count_text($text, $count) {
        $text = sanitize_text_field($text);
        if (false !== strpos($text, '%d')) {
            return sprintf($text, (int) $count);
        }

        return $text . ' ' . (int) $count;
    }


    public function filter_frontend_member_title($title, $post_id) {
        $post_id = absint($post_id);
        if (is_admin() || ! is_singular(self::POST_TYPE) || ! $post_id || $post_id !== absint(get_queried_object_id())) {
            return $title;
        }

        $display_name = $this->get_member_display_name($post_id);
        return '' !== $display_name ? $display_name : $title;
    }


    public function filter_frontend_document_title($title) {
        $post_id = absint(get_queried_object_id());
        if (is_admin() || ! is_singular(self::POST_TYPE) || ! $post_id) {
            return $title;
        }

        $display_name = $this->get_member_display_name($post_id);
        $stored_title = trim((string) get_post_field('post_title', $post_id));
        if ('' === $display_name || '' === $stored_title) {
            return $title;
        }

        if ('' === (string) $title) {
            return $display_name;
        }

        return str_replace($stored_title, $display_name, (string) $title);
    }


    private function get_member_visual_markup($post_id, $size = 'large', $class = '') {
        $gallery = $this->get_member_gallery($post_id);

        $attachment_id = ! empty($gallery) ? absint($gallery[0]) : 0;
        $attachment_id = absint(apply_filters('feuer_mannschaft_visual_attachment_id', $attachment_id, $post_id, $size, $class));

        if ($attachment_id) {
            return wp_get_attachment_image($attachment_id, $size, false, array('class' => trim('img-fluid ' . $class), 'loading' => 'lazy'));
        }

        $default_image = $this->get_default_profile_image_markup($size, $class);
        if ('' !== $default_image) {
            return $default_image;
        }

        return $this->render_frontend_template(
            'member-placeholder',
            array(
                'class_name' => trim($class),
                'label'      => $this->get_member_initials($post_id),
            )
        );
    }


    private function get_member_contact_buttons_markup($post_id, $settings = null) {
        $buttons = $this->get_member_contact_buttons($post_id, $settings);

        if (empty($buttons)) {
            return '';
        }

        return $this->render_frontend_template(
            'contact-buttons',
            array(
                'buttons' => $buttons,
            )
        );
    }


    private function get_member_admin_notice_markup($post_id) {
        if (! $this->current_user_can_manage_member_admin_note()) {
            return '';
        }

        $meta = $this->get_member_meta($post_id);
        $note = isset($meta['admin_note']) ? trim((string) $meta['admin_note']) : '';

        if ('' === $note) {
            return '';
        }

        return $this->render_frontend_template(
            'admin-note',
            array(
                'note' => $note,
            )
        );
    }


    private function get_member_contact_buttons($post_id, $settings = null) {
        $meta         = $this->get_member_meta($post_id);
        $definitions  = $this->get_enabled_contact_field_definitions($settings);
        $contact_data = isset($meta['contact_fields']) && is_array($meta['contact_fields']) ? $meta['contact_fields'] : array();
        $buttons      = array();

        foreach ($definitions as $field_key => $definition) {
            if (! apply_filters('feuer_mannschaft_field_visible', true, $field_key, absint($post_id))) {
                continue;
            }
            if (! isset($contact_data[$field_key])) {
                continue;
            }

            $button = $this->build_member_contact_button($field_key, $contact_data[$field_key], $definition);

            if (! empty($button)) {
                $buttons[] = $button;
            }
        }

        return $buttons;
    }


    private function build_member_contact_button($field_key, $value, $definition) {
        $field_key = sanitize_key((string) $field_key);
        $url       = $this->build_contact_button_url($field_key, $value);

        if ('' === $url) {
            return array();
        }

        $label = isset($definition['button_label']) ? (string) $definition['button_label'] : (isset($definition['label']) ? (string) $definition['label'] : ucfirst($field_key));

        if ('link' === $field_key) {
            $value = $this->sanitize_custom_contact_link_value($value);
            $label = ! empty($value['label']) ? (string) $value['label'] : $label;
        }

        $scheme      = strtolower((string) wp_parse_url($url, PHP_URL_SCHEME));
        $external    = in_array($scheme, array('http', 'https'), true);
        $button_type = sanitize_html_class($field_key, 'contact');

        return array(
            'label'  => sanitize_text_field($label),
            'url'    => $url,
            'target' => $external ? '_blank' : '',
            'rel'    => $external ? 'noopener noreferrer' : '',
            'type'   => $button_type,
        );
    }


    private function build_contact_button_url($field_key, $value) {
        $field_key = sanitize_key((string) $field_key);

        switch ($field_key) {
            case 'email':
                $email = sanitize_email((string) $value);
                return $email && is_email($email) ? 'mailto:' . rawurlencode($email) : '';

            case 'instagram':
                $handle = $this->sanitize_contact_handle($value);
                return '' !== $handle ? 'https://www.instagram.com/' . rawurlencode($handle) . '/' : '';

            case 'facebook':
                $handle = $this->sanitize_contact_handle($value);
                return '' !== $handle ? 'https://www.facebook.com/' . rawurlencode($handle) . '/' : '';

            case 'telegram':
                $handle = $this->sanitize_contact_handle($value);
                return '' !== $handle ? 'https://t.me/' . rawurlencode($handle) : '';

            case 'whatsapp':
                $value = $this->sanitize_whatsapp_contact_value($value);

                if ('' === $value) {
                    return '';
                }

                if (preg_match('#^(?:https?:)?//#i', $value)) {
                    return $this->sanitize_invite_url($value);
                }

                $digits = preg_replace('/\D/', '', $value);

                return '' !== $digits ? 'https://wa.me/' . $digits : '';

            case 'link':
                $link = $this->sanitize_custom_contact_link_value($value);
                return ! empty($link['url']) ? (string) $link['url'] : '';
        }

        return '';
    }


    private function get_single_detail_rows($post_id, $limit = 0) {
        $meta         = $this->get_member_meta($post_id);
        $field_groups = $this->get_field_option_groups();
        $years        = $this->get_training_years($post_id);
        $rows         = array();

        $entry_year = $this->format_entry_date($meta['entry_date']);
        $exit_year  = $this->get_member_exit_year($post_id);
        if (('' !== trim((string) $entry_year) || '' !== $exit_year) && apply_filters('feuer_mannschaft_field_visible', true, 'entry_date', absint($post_id))) {
            if ('' === $exit_year) {
                $year_label = 'Eintrittsjahr';
                $year_value = $entry_year;
            } else {
                $year_label = 'Dienstzeit';
                $year_value = '' !== trim((string) $entry_year) ? $entry_year . ' – ' . $exit_year : 'bis ' . $exit_year;
            }
            $rows[] = array(
                'field'  => 'entry_date',
                'label'  => $year_label,
                'value'  => $year_value,
                'values' => array(),
                'items'  => array(),
            );
        }

        foreach ($field_groups as $group_key => $group) {
            $field_key = sanitize_key(isset($group['id']) ? $group['id'] : $group_key);
            if ('lehrgang_options' === $field_key) {
                // Lehrgänge werden weiter unten zusammen mit der Ausbildung ausgegeben.
                continue;
            }
            if (! apply_filters('feuer_mannschaft_field_visible', true, $field_key, absint($post_id))) {
                continue;
            }
            $selected_values = $this->get_member_field_values_by_group($meta, $group);

            if (empty($selected_values)) {
                continue;
            }

            $option_map = array();
            foreach ($this->sanitize_setting_option_entries(isset($group['options']) ? $group['options'] : array()) as $option) {
                $option_map[$option['label']] = $option;
            }

            $has_years = $this->is_training_field_group($group);
            $items     = array();
            foreach ($selected_values as $selected_value) {
                $items[] = array(
                    'year'  => $has_years && isset($years[$selected_value]) ? $years[$selected_value] : '',
                    'label' => $selected_value,
                    'url'   => isset($option_map[$selected_value]['url']) ? $this->sanitize_invite_url($option_map[$selected_value]['url']) : '',
                );
            }

            $rows[] = array(
                'field'  => $field_key,
                'label'  => isset($group['label']) ? $group['label'] : '',
                'value'  => implode(', ', array_map('trim', $selected_values)),
                'values' => $selected_values,
                'items'  => $items,
            );
        }

        $lehrgang_values = $this->sanitize_member_education_values($meta['lehrgang_values']);
        if (! empty($lehrgang_values) && apply_filters('feuer_mannschaft_field_visible', true, 'lehrgang', absint($post_id))) {
            $course_values = array_map(function ($value) {
                return 'Lehrgang: ' . $value;
            }, $lehrgang_values);
            $education_row_index = null;
            foreach ($rows as $index => $row) {
                if ('education_options' === $row['field']) {
                    $education_row_index = $index;
                    break;
                }
            }
            if (null === $education_row_index) {
                $rows[] = array('field' => 'education', 'label' => 'Ausbildung', 'value' => '', 'values' => array(), 'items' => array());
                $education_row_index = count($rows) - 1;
            }
            $rows[$education_row_index]['values'] = array_merge($rows[$education_row_index]['values'], $course_values);
            $rows[$education_row_index]['items'] = array_merge($rows[$education_row_index]['items'], array_map(function ($value) use ($years) {
                return array('label' => 'Lehrgang: ' . $value, 'url' => '', 'year' => isset($years[$value]) ? $years[$value] : '');
            }, $lehrgang_values));
            $rows[$education_row_index]['value'] = implode(', ', $rows[$education_row_index]['values']);
        }

        $qualification_row = $this->get_public_qualification_row($post_id);
        if (! empty($qualification_row)) {
            $rows[] = $qualification_row;
        }

        if ($limit > 0) {
            $rows = array_slice($rows, 0, $limit);
        }

        return $rows;
    }


    /** Befristete Qualifikationen für das Profil: nur wenn in den Einstellungen aktiviert, nur gültige Einträge. */
    private function get_public_qualification_row($post_id) {
        $settings = $this->get_settings();
        if (empty($settings['single_show_qualifications']) || ! apply_filters('feuer_mannschaft_field_visible', true, 'qualifications', absint($post_id))) {
            return array();
        }
        $today  = current_time('Y-m-d');
        $format = get_option('date_format');
        $values = array();
        $items  = array();
        foreach ($this->sanitize_qualification_expiries(get_post_meta($post_id, self::META_PREFIX . 'qualification_expiries', true)) as $row) {
            $title = isset($row['title']) ? trim((string) $row['title']) : '';
            $date  = isset($row['expires_on']) ? (string) $row['expires_on'] : '';
            if ('' === $title || ('' !== $date && $date < $today)) {
                continue;
            }
            $note     = '' === $date ? '' : 'gültig bis ' . wp_date($format, strtotime($date));
            $value    = '' === $note ? $title : $title . ' (' . $note . ')';
            $values[] = $value;
            $items[]  = array('label' => $value, 'url' => '', 'title' => $title, 'note' => $note);
        }
        if (empty($values)) {
            return array();
        }
        return array(
            'field'  => 'qualifications',
            'label'  => 'Befristete Qualifikationen',
            'value'  => implode(', ', $values),
            'values' => $values,
            'items'  => $items,
        );
    }


    /**
     * Ordnet die sichtbaren Profildaten als Zeitleiste: Eintritt, Ausbildung, Lehrgänge, weitere Angaben, Heute.
     * Grundlage sind ausschließlich die Zeilen aus get_single_detail_rows(), damit Sichtbarkeit und Einstellungen gelten.
     */
    private function get_single_timeline($detail_rows) {
        $entry = $training = $courses = $qualifications = $rank = $function = $other = array();

        foreach ((array) $detail_rows as $row) {
            $items = array();
            foreach ($row['items'] as $item) {
                $items[] = array(
                    'label' => (string) (isset($item['title']) ? $item['title'] : $item['label']),
                    'url'   => (string) $item['url'],
                    'note'  => isset($item['note']) ? (string) $item['note'] : '',
                    'year'  => isset($item['year']) ? (string) $item['year'] : '',
                );
            }

            if ('entry_date' === $row['field']) {
                $entry = $row;
            } elseif ('rank_options' === $row['field']) {
                $rank = $items;
            } elseif ('function_options' === $row['field']) {
                $function = $items;
            } elseif ('qualifications' === $row['field']) {
                $qualifications = $items;
            } elseif ('education_options' === $row['field'] || 'education' === $row['field']) {
                // Frei eingetragene Lehrgänge hängen mit Präfix an der Ausbildung.
                foreach ($items as $item) {
                    if (0 === strpos($item['label'], 'Lehrgang: ')) {
                        $item['label'] = substr($item['label'], strlen('Lehrgang: '));
                        $courses[]     = $item;
                    } else {
                        $training[] = $item;
                    }
                }
            } elseif ('lehrgang_options' === $row['field'] || preg_match('/^Lehrg(a|ä)ng/iu', trim((string) $row['label']))) {
                $courses = array_merge($courses, $items);
            } else {
                $other[] = array('type' => 'other', 'title' => (string) $row['label'], 'text' => '', 'items' => $items);
            }
        }

        // Derselbe Lehrgang kann im Listenfeld und als Freitext stehen.
        $unique = array();
        foreach ($courses as $item) {
            if (! isset($unique[$item['label']]) || '' === $unique[$item['label']]['url']) {
                $item['year']           = '' !== $item['year'] || ! isset($unique[$item['label']]) ? $item['year'] : $unique[$item['label']]['year'];
                $unique[$item['label']] = $item;
            }
        }

        // Fristen direkt am passenden Lehrgang zeigen, übrige Qualifikationen als eigener Punkt.
        $remaining = array();
        foreach ($qualifications as $item) {
            if (isset($unique[$item['label']])) {
                $unique[$item['label']]['note'] = $item['note'];
            } else {
                $remaining[] = $item;
            }
        }

        $steps  = array();
        $exited = ! empty($entry) && 'Dienstzeit' === $entry['label'];
        if (! empty($entry)) {
            $steps[] = array(
                'type'  => 'entry',
                'title' => (string) $entry['value'],
                'text'  => $exited ? 'Dienstzeit in der Mannschaft' : 'Eintritt in die Mannschaft',
                'items' => array(),
            );
        }
        if (! empty($training)) {
            $steps[] = array('type' => 'training', 'title' => 'Ausbildung', 'text' => '') + $this->split_timeline_items_by_year($training);
        }
        if (! empty($unique)) {
            $steps[] = array('type' => 'courses', 'title' => 'Lehrgänge', 'text' => '') + $this->split_timeline_items_by_year(array_values($unique));
        }
        if (! empty($remaining)) {
            $steps[] = array('type' => 'qualifications', 'title' => 'Befristete Qualifikationen', 'text' => '', 'items' => $remaining);
        }
        $steps = array_merge($steps, $other);

        $today = array();
        foreach (array('Funktion' => $function, 'Dienstgrad' => $rank) as $kind => $items) {
            foreach ($items as $item) {
                $today[] = $item + array('kind' => $kind);
            }
        }
        if (! $exited && ! empty($today)) {
            $steps[] = array('type' => 'today', 'title' => 'Heute', 'text' => '', 'items' => $today);
        }

        return array(
            'roles' => array_merge($function, $rank),
            'steps' => $steps,
        );
    }


    /** Einträge mit Jahr werden zu eigenen Stufen (älteste zuerst), Einträge ohne Jahr bleiben eine gemeinsame Gruppe. */
    private function split_timeline_items_by_year($items) {
        $stages  = array();
        $undated = array();
        foreach ($items as $item) {
            if ('' === $item['year']) {
                $undated[] = $item;
            } else {
                $stages[$item['year']][] = $item;
            }
        }
        ksort($stages, SORT_NUMERIC);

        return array('stages' => $stages, 'items' => $undated);
    }


    private function current_user_can_manage_member_admin_note() {
        return current_user_can('manage_options');
    }


    private function get_detail_value_markup($detail, $single_value_class = '') {
        $items = isset($detail['items']) && is_array($detail['items'])
            ? array_values(
                array_filter(
                    array_map(
                        function ($item) {
                            if (! is_array($item)) {
                                return null;
                            }

                            $label = isset($item['label']) ? sanitize_text_field((string) $item['label']) : '';
                            if ('' === $label) {
                                return null;
                            }

                            return array(
                                'label' => $label,
                                'url'   => isset($item['url']) ? $this->sanitize_invite_url($item['url']) : '',
                            );
                        },
                        $detail['items']
                    )
                )
            )
            : array();

        $values = isset($detail['values']) && is_array($detail['values'])
            ? array_values(array_filter(array_map('sanitize_text_field', $detail['values'])))
            : array();

        if (! empty($items) && count($items) > 1) {
            return $this->render_frontend_template(
                'detail-tags',
                array(
                    'items' => $items,
                )
            );
        }

        $single_value_class = trim((string) $single_value_class);

        if (! empty($items)) {
            return $this->render_frontend_template(
                'detail-value',
                array(
                    'class_name' => $single_value_class,
                    'value'      => $items[0]['label'],
                    'url'        => $items[0]['url'],
                )
            );
        }

        if (! empty($values)) {
            $fallback_items = array_map(
                function ($value) {
                    return array(
                        'label' => $value,
                        'url'   => '',
                    );
                },
                $values
            );

            if (count($fallback_items) > 1) {
                return $this->render_frontend_template(
                    'detail-tags',
                    array(
                        'items' => $fallback_items,
                    )
                );
            }

            return $this->render_frontend_template(
                'detail-value',
                array(
                    'class_name' => $single_value_class,
                    'value'      => $values[0],
                    'url'        => '',
                )
            );
        }

        return $this->render_frontend_template(
            'detail-value',
            array(
                'class_name' => $single_value_class,
                'value'      => isset($detail['value']) ? (string) $detail['value'] : '',
                'url'        => '',
            )
        );
    }


    private function get_adjacent_members($post_id) {
        $post_ids = $this->get_ordered_member_ids($this->get_member_category_ids($post_id));

        $index = array_search($post_id, $post_ids, true);
        if (false === $index) {
            return array(
                'prev' => 0,
                'next' => 0,
            );
        }

        return array(
            'prev' => isset($post_ids[$index - 1]) ? (int) $post_ids[$index - 1] : 0,
            'next' => isset($post_ids[$index + 1]) ? (int) $post_ids[$index + 1] : 0,
        );
    }


    private function should_load_frontend_assets() {
        if (is_admin()) {
            return false;
        }

        if (is_post_type_archive(self::POST_TYPE)) {
            return true;
        }

        if (is_singular(self::POST_TYPE) && $this->is_member_post(get_queried_object_id())) {
            return true;
        }

        if ($this->is_member_category_archive()) {
            return true;
        }

        $post = get_post();

        if (! $post instanceof WP_Post) {
            return false;
        }

        foreach ($this->get_all_frontend_shortcode_tags() as $shortcode) {
            if (has_shortcode($post->post_content, $shortcode)) {
                return true;
            }
        }

        return false;
    }


    private function get_list_shortcode_tags() {
        return array(
            'feuer_mannschaft',
            'feuer_mannschaft_list',
            'feuer_mannschaft_liste',
            'feuer_mannschaft_uebersicht',
            'feuer_mannschaft_gesamtliste',
        );
    }


    private function get_profile_shortcode_tags() {
        return array(
            'feuer_mannschaft_profile',
            'feuer_mannschaft_profil',
        );
    }


    private function get_count_shortcode_tags() {
        return array(
            'feuer_mannschaft_count',
            'feuer_mannschaft_anzahl',
        );
    }


    private function get_cards_shortcode_tags() {
        return array(
            'feuer_mannschaft_cards',
            'feuer_mannschaft_karten',
        );
    }


    private function get_all_frontend_shortcode_tags() {
        return array_values(
            array_unique(
                array_merge(
                    $this->get_list_shortcode_tags(),
                    $this->get_profile_shortcode_tags(),
                    $this->get_count_shortcode_tags(),
                    $this->get_cards_shortcode_tags(),
                    array(
                        'feuer_mannschaft_person',
                        'feuer_mannschaft_person_link',
                        'feuer_mannschaft_funktion',
                        'feuer_mannschaft_verantwortliche',
                        'feuer_member',
                        'feuer_members',
                        'feuer_org_chart',
                        'feuer_mannschaft_org_chart',
                        'feuer_service_history',
                        'feuer_mannschaft_dienstverlauf',
                        'feuer_archived_members',
                        'feuer_mannschaft_ehemalige',
                    )
                )
            )
        );
    }


    private function get_member_back_url($post_id) {
        $archive_url = get_post_type_archive_link(self::POST_TYPE);
        if ($archive_url) {
            return $archive_url;
        }

        $category_id = $this->get_member_category_id($post_id);

        if ($category_id > 0) {
            $category_link = get_category_link($category_id);
            if (! is_wp_error($category_link)) {
                return $category_link;
            }
        }

        $posts_page_id = (int) get_option('page_for_posts');
        if ($posts_page_id > 0) {
            $posts_page_url = get_permalink($posts_page_id);
            if ($posts_page_url) {
                return $posts_page_url;
            }
        }

        return home_url('/');
    }


    public function filter_frontend_body_class($classes) {
        if (is_admin()) {
            return $classes;
        }

        if ((is_singular(self::POST_TYPE) && $this->is_member_post(get_queried_object_id())) || $this->is_shortcode_profile_context()) {
            $classes[] = 'feuer-mannschaft-single-layout';
        }

        $settings = $this->get_settings();
        $classes[] = 'feuer-card-preset-' . sanitize_html_class(isset($settings['card_preset']) ? $settings['card_preset'] : 'classic');
        $classes[] = 'feuer-card-text-' . sanitize_html_class(isset($settings['card_text_position']) ? $settings['card_text_position'] : 'bottom');
        if (empty($settings['card_show_rank'])) { $classes[] = 'feuer-card-hide-rank'; }
        if (empty($settings['card_show_function'])) { $classes[] = 'feuer-card-hide-function'; }

        return $classes;
    }


    private function is_shortcode_profile_context() {
        if (! is_singular()) {
            return false;
        }

        $post = get_post();
        if (! $post instanceof WP_Post) {
            return false;
        }

        foreach ($this->get_profile_shortcode_tags() as $shortcode) {
            if (has_shortcode($post->post_content, $shortcode)) {
                return true;
            }
        }

        return false;
    }


    private function is_profile_shortcode_page() {
        if (! is_page()) {
            return false;
        }

        return $this->is_shortcode_profile_context();
    }
}
