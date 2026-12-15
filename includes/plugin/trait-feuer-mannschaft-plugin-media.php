<?php
/**
 * Uploads, gallery, watermark, default profile images and cache purging.
 *
 * Part of Feuer_Mannschaft_Plugin (split from the former single class file in 2.7.17).
 * Methods keep their original visibility; constants and properties stay in the class.
 * @package Feuer_Mannschaft
 * @author  Walter Färber <https://wdmin.com>
 */

if (! defined('ABSPATH')) {
    exit;
}

trait Feuer_Mannschaft_Plugin_Media {

    public function are_cache_purges_enabled() {
        return $this->is_cache_purge_enabled_in_settings($this->get_settings());
    }


    public function purge_plugin_cache($context = 'manual', $post_ids = array(), $attachment_ids = array(), $extra_urls = array(), $force = false) {
        if ($this->cache_purge_running) {
            return false;
        }

        if (! $force && ! $this->are_cache_purges_enabled()) {
            return false;
        }

        $this->cache_purge_running = true;

        try {
            $post_ids       = $this->normalize_cache_purge_ids($post_ids);
            $attachment_ids = $this->normalize_cache_purge_ids($attachment_ids);

            foreach ($post_ids as $post_id) {
                if (function_exists('clean_post_cache')) {
                    clean_post_cache($post_id);
                }

                if (function_exists('clean_object_term_cache')) {
                    clean_object_term_cache($post_id, self::POST_TYPE);
                }

                $attachment_ids = array_merge($attachment_ids, $this->get_member_gallery($post_id));
            }

            $attachment_ids = $this->normalize_cache_purge_ids($attachment_ids);

            foreach ($attachment_ids as $attachment_id) {
                if (function_exists('clean_post_cache')) {
                    clean_post_cache($attachment_id);
                }

                if (function_exists('clean_attachment_cache')) {
                    clean_attachment_cache($attachment_id);
                }
            }

            $shortcode_page_ids = $this->get_shortcode_page_ids();
            foreach ($shortcode_page_ids as $page_id) {
                if (function_exists('clean_post_cache')) {
                    clean_post_cache($page_id);
                }
            }

            $urls = $this->normalize_cache_purge_urls(
                array_merge(
                    (array) $extra_urls,
                    $this->get_member_cache_urls($post_ids),
                    $this->get_shortcode_page_urls($shortcode_page_ids),
                    array(home_url('/'))
                )
            );

            $this->purge_external_cache_plugins($post_ids, $attachment_ids, $urls, $context);

            do_action('feuer_mannschaft_cache_purged', $context, $post_ids, $attachment_ids, $urls);

            return true;
        } finally {
            $this->cache_purge_running = false;
        }
    }


    private function handle_gallery_uploads($post_id, $member_name) {
        if (empty($_FILES['feuer_mannschaft_gallery']) || empty($_FILES['feuer_mannschaft_gallery']['name']) || ! is_array($_FILES['feuer_mannschaft_gallery']['name'])) {
            return array();
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $uploaded_ids = array();
        $files        = $_FILES['feuer_mannschaft_gallery'];
        $file_count   = count($files['name']);

        for ($i = 0; $i < $file_count; $i++) {
            if (UPLOAD_ERR_NO_FILE === (int) $files['error'][$i]) {
                continue;
            }

            $file = array(
                'name'     => $files['name'][$i],
                'type'     => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error'    => $files['error'][$i],
                'size'     => $files['size'][$i],
            );

            add_filter('upload_dir', array($this, 'filter_upload_dir'));
            $uploaded = wp_handle_upload(
                $file,
                array(
                    'test_form' => false,
                    'mimes'     => array(
                        'jpg|jpeg|jpe' => 'image/jpeg',
                        'png'          => 'image/png',
                        'gif'          => 'image/gif',
                        'webp'         => 'image/webp',
                    ),
                )
            );
            remove_filter('upload_dir', array($this, 'filter_upload_dir'));

            if (! empty($uploaded['error']) || empty($uploaded['file'])) {
                continue;
            }

            $this->apply_watermark($uploaded['file'], $member_name);

            $attachment_id = wp_insert_attachment(
                array(
                    'guid'           => $uploaded['url'],
                    'post_mime_type' => $uploaded['type'],
                    'post_title'     => sanitize_file_name(pathinfo($file['name'], PATHINFO_FILENAME)),
                    'post_status'    => 'inherit',
                ),
                $uploaded['file'],
                $post_id
            );

            if (is_wp_error($attachment_id)) {
                continue;
            }

            $metadata = wp_generate_attachment_metadata($attachment_id, $uploaded['file']);
            wp_update_attachment_metadata($attachment_id, $metadata);
            $uploaded_ids[] = $attachment_id;
        }

        return $uploaded_ids;
    }


    public function filter_upload_dir($uploads) {
        $subdir = '/' . self::MEMBER_UPLOAD_SUBDIR;

        $uploads['subdir'] = $subdir;
        $uploads['path']   = $uploads['basedir'] . $subdir;
        $uploads['url']    = $uploads['baseurl'] . $subdir;

        $this->prepare_storage_directory($uploads['path'], $this->get_member_upload_htaccess_content());

        return $uploads;
    }


    private function apply_watermark($file_path, $member_name) {
        if (! file_exists($file_path)) {
            return false;
        }

        $settings       = $this->get_settings();
        $watermark_text = trim($member_name . ' ' . $settings['watermark_text']);

        if ('' === trim($watermark_text)) {
            return false;
        }

        $extension = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
        $image     = $this->create_image_resource($file_path, $extension);

        if (! $image) {
            return false;
        }

        $width  = imagesx($image);
        $height = imagesy($image);

        if (! $width || ! $height) {
            imagedestroy($image);
            return false;
        }

        imagealphablending($image, true);
        imagesavealpha($image, true);

        $font = 5;
        $text = $this->prepare_watermark_text($watermark_text, $width, $font);

        $padding     = 14;
        $text_width  = imagefontwidth($font) * strlen($text);
        $text_height = imagefontheight($font);
        $bar_height  = $text_height + ($padding * 2);
        $x           = max(10, (int) floor(($width - $text_width) / 2));
        $y           = $height - $bar_height + $padding;

        $overlay_color = imagecolorallocatealpha($image, 0, 0, 0, 55);
        $text_color    = imagecolorallocatealpha($image, 255, 255, 255, 0);

        imagefilledrectangle($image, 0, $height - $bar_height, $width, $height, $overlay_color);
        imagestring($image, $font, $x, $y, $text, $text_color);

        $saved = $this->save_image_resource($image, $file_path, $extension);
        imagedestroy($image);

        return $saved;
    }


    private function create_image_resource($file_path, $extension) {
        if ('jpg' === $extension || 'jpeg' === $extension || 'jpe' === $extension) {
            return function_exists('imagecreatefromjpeg') ? imagecreatefromjpeg($file_path) : false;
        }

        if ('png' === $extension) {
            return function_exists('imagecreatefrompng') ? imagecreatefrompng($file_path) : false;
        }

        if ('gif' === $extension) {
            return function_exists('imagecreatefromgif') ? imagecreatefromgif($file_path) : false;
        }

        if ('webp' === $extension) {
            return function_exists('imagecreatefromwebp') ? imagecreatefromwebp($file_path) : false;
        }

        return false;
    }


    private function save_image_resource($image, $file_path, $extension) {
        if ('jpg' === $extension || 'jpeg' === $extension || 'jpe' === $extension) {
            return imagejpeg($image, $file_path, 90);
        }

        if ('png' === $extension) {
            return imagepng($image, $file_path, 6);
        }

        if ('gif' === $extension) {
            return imagegif($image, $file_path);
        }

        if ('webp' === $extension && function_exists('imagewebp')) {
            return imagewebp($image, $file_path, 90);
        }

        return false;
    }


    private function prepare_watermark_text($text, $width, $font) {
        $safe_text = $text;

        if (function_exists('iconv')) {
            $converted = iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $text);
            if (false !== $converted) {
                $safe_text = $converted;
            }
        }

        $max_chars = (int) floor(max(20, ($width - 24)) / imagefontwidth($font));
        if (strlen($safe_text) > $max_chars) {
            $safe_text = substr($safe_text, 0, max(0, $max_chars - 3)) . '...';
        }

        return $safe_text;
    }


    public function get_member_gallery($post_id) {
        $gallery = get_post_meta($post_id, self::GALLERY_META, true);
        if (! is_array($gallery)) {
            return array();
        }

        return array_values(
            array_filter(
                array_map(
                    'absint',
                    $gallery
                )
            )
        );
    }


    private function is_cache_purge_enabled_in_settings($settings) {
        return ! empty($settings['enable_cache_purge']);
    }


    private function normalize_cache_purge_ids($ids) {
        return array_values(array_unique(array_filter(array_map('absint', (array) $ids))));
    }


    private function normalize_cache_purge_urls($urls) {
        $normalized = array();

        foreach ((array) $urls as $url) {
            $url = is_string($url) ? trim($url) : '';
            if ('' === $url) {
                continue;
            }

            $url = esc_url_raw($url);
            if ('' !== $url) {
                $normalized[] = $url;
            }
        }

        return array_values(array_unique($normalized));
    }


    private function get_shortcode_page_ids() {
        if (is_array($this->shortcode_page_ids_cache)) {
            return $this->shortcode_page_ids_cache;
        }

        global $wpdb;

        $post_types = get_post_types(array('public' => true), 'names');
        $post_types = array_values(array_diff((array) $post_types, array('attachment')));

        if (empty($post_types)) {
            $this->shortcode_page_ids_cache = array();

            return $this->shortcode_page_ids_cache;
        }

        $placeholders = implode(', ', array_fill(0, count($post_types), '%s'));
        $like         = '%' . $wpdb->esc_like('feuer_mannschaft') . '%';
        $query        = $wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE post_status IN ('publish', 'private') AND post_type IN ({$placeholders}) AND post_content LIKE %s",
            array_merge($post_types, array($like))
        );

        $candidate_ids = array_values(array_map('absint', (array) $wpdb->get_col($query)));
        $shortcodes    = $this->get_all_frontend_shortcode_tags();
        $page_ids      = array();

        foreach ($candidate_ids as $page_id) {
            $content = (string) get_post_field('post_content', $page_id);

            foreach ($shortcodes as $shortcode) {
                if (function_exists('has_shortcode') && has_shortcode($content, $shortcode)) {
                    $page_ids[] = $page_id;
                    break;
                }

                if (false !== strpos($content, '[' . $shortcode)) {
                    $page_ids[] = $page_id;
                    break;
                }
            }
        }

        $this->shortcode_page_ids_cache = array_values(array_unique(array_filter($page_ids)));

        return $this->shortcode_page_ids_cache;
    }


    private function get_shortcode_page_urls($page_ids) {
        $urls = array();

        foreach ($this->normalize_cache_purge_ids($page_ids) as $page_id) {
            $url = get_permalink($page_id);
            if (is_string($url) && '' !== $url && ! is_wp_error($url)) {
                $urls[] = $url;
            }
        }

        return $this->normalize_cache_purge_urls($urls);
    }


    private function get_member_cache_urls($post_ids = array()) {
        $urls         = array();
        $category_ids = array();
        $post_ids     = $this->normalize_cache_purge_ids($post_ids);

        foreach ($post_ids as $post_id) {
            $url = get_permalink($post_id);
            if (is_string($url) && '' !== $url && ! is_wp_error($url)) {
                $urls[] = $url;
            }

            $category_ids = array_merge($category_ids, $this->get_member_category_ids($post_id));
        }

        if (empty($category_ids)) {
            $category_ids = $this->get_allowed_category_ids();
        }

        foreach ($this->normalize_cache_purge_ids($category_ids) as $category_id) {
            $url = get_category_link($category_id);
            if (is_string($url) && '' !== $url && ! is_wp_error($url)) {
                $urls[] = $url;
            }
        }

        return $this->normalize_cache_purge_urls($urls);
    }


    private function purge_external_cache_plugins($post_ids, $attachment_ids, $urls, $context) {
        $post_ids       = $this->normalize_cache_purge_ids($post_ids);
        $attachment_ids = $this->normalize_cache_purge_ids($attachment_ids);
        $urls           = $this->normalize_cache_purge_urls($urls);

        foreach ($post_ids as $post_id) {
            do_action('litespeed_purge_post', $post_id);

            if (function_exists('rocket_clean_post')) {
                rocket_clean_post($post_id);
            }

            if (function_exists('w3tc_flush_post')) {
                w3tc_flush_post($post_id);
            }

            if (function_exists('wp_cache_post_change')) {
                wp_cache_post_change($post_id);
            }
        }

        foreach ($urls as $url) {
            do_action('litespeed_purge_url', $url);

            if (function_exists('w3tc_flush_url')) {
                w3tc_flush_url($url);
            }
        }

        if (! empty($urls) && function_exists('rocket_clean_files')) {
            rocket_clean_files($urls);
        }

        if (function_exists('wp_cache_clear_cache') && (empty($post_ids) || 'settings_updated' === $context || 'backup_restored' === $context)) {
            wp_cache_clear_cache();
        }

        if (function_exists('w3tc_flush_all') && ! function_exists('w3tc_flush_post') && ! function_exists('w3tc_flush_url')) {
            w3tc_flush_all();
        }

        if (function_exists('sg_cachepress_purge_cache')) {
            sg_cachepress_purge_cache();
        }

        if (function_exists('sg_cachepress_purge_everything') && in_array($context, array('settings_updated', 'backup_restored'), true)) {
            sg_cachepress_purge_everything();
        }

        do_action('siteground_optimizer_flush_cache');
        do_action('siteground_optimizer_purge_cache');
        do_action('feuer_mannschaft_cache_purge_external', $context, $post_ids, $attachment_ids, $urls);
    }


    private function ensure_member_upload_storage() {
        $upload_dir = wp_upload_dir();

        if (empty($upload_dir['basedir'])) {
            return;
        }

        $directory = trailingslashit($upload_dir['basedir']) . self::MEMBER_UPLOAD_SUBDIR;
        $this->prepare_storage_directory($directory, $this->get_member_upload_htaccess_content());
    }


    private function prepare_storage_directory($directory, $htaccess_content = '') {
        $directory = (string) $directory;

        if ('' === $directory) {
            return;
        }

        if (! file_exists($directory)) {
            wp_mkdir_p($directory);
        }

        if (! is_dir($directory)) {
            return;
        }

        $index_file = trailingslashit($directory) . 'index.php';
        if (! file_exists($index_file)) {
            file_put_contents($index_file, "<?php\n// Silence is golden.\n");
        }

        if ('' !== $htaccess_content) {
            $htaccess_file = trailingslashit($directory) . '.htaccess';
            if (! file_exists($htaccess_file) || (string) file_get_contents($htaccess_file) !== $htaccess_content) {
                file_put_contents($htaccess_file, $htaccess_content);
            }
        }
    }


    private function get_member_upload_htaccess_content() {
        return "Options -Indexes\n<FilesMatch \"\\.(?:php|php[0-9]?|phtml|phar|cgi|pl|asp|aspx|jsp)$\">\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n</FilesMatch>\n";
    }


    private function sanitize_attachment_image_id($attachment_id) {
        $attachment_id = absint($attachment_id);

        return $attachment_id > 0 && wp_attachment_is_image($attachment_id)
            ? $attachment_id
            : 0;
    }


    private function get_default_profile_image_id() {
        $settings = $this->get_settings();

        return isset($settings['default_profile_image_id'])
            ? absint($settings['default_profile_image_id'])
            : 0;
    }


    private function get_default_profile_image_markup($size = 'large', $class = '') {
        $image_id = $this->get_default_profile_image_id();

        if (! $image_id) {
            return '';
        }

        return wp_get_attachment_image(
            $image_id,
            $size,
            false,
            array(
                'class'   => trim('img-fluid ' . $class),
                'loading' => 'lazy',
            )
        );
    }


    private function is_member_using_managed_default_image($post_id) {
        return '1' === (string) get_post_meta($post_id, self::DEFAULT_IMAGE_MANAGED_META, true);
    }


    private function is_member_default_image_opted_out($post_id) {
        return '1' === (string) get_post_meta($post_id, self::DEFAULT_IMAGE_OPT_OUT_META, true);
    }


    private function sync_default_profile_image_assignments($old_default_image_id, $new_default_image_id) {
        $member_ids = $this->get_member_post_ids();

        foreach ($member_ids as $member_id) {
            $this->update_member_default_thumbnail_state(
                $member_id,
                array(
                    'default_image_id'     => absint($new_default_image_id),
                    'previous_image_id'    => absint($old_default_image_id),
                    'respect_existing_opt' => true,
                )
            );
        }
    }


    public function sync_restored_member_default_thumbnail($post_id) {
        $this->update_member_default_thumbnail_state(
            $post_id,
            array(
                'respect_existing_opt' => true,
            )
        );
    }


    private function update_member_default_thumbnail_state($post_id, $args = array()) {
        $defaults = array(
            'default_image_id'     => $this->get_default_profile_image_id(),
            'previous_image_id'    => 0,
            'remove_default'       => false,
            'restore_default'      => false,
            'respect_existing_opt' => true,
        );
        $args = wp_parse_args($args, $defaults);

        $post_id           = absint($post_id);
        $default_image_id  = absint($args['default_image_id']);
        $previous_image_id = absint($args['previous_image_id']);
        $remove_default    = ! empty($args['remove_default']);
        $restore_default   = ! empty($args['restore_default']);
        $respect_opt_out   = ! empty($args['respect_existing_opt']);

        if (! $post_id || ! $this->is_member_post($post_id)) {
            return;
        }

        if (! empty($this->get_member_gallery($post_id))) {
            delete_post_meta($post_id, self::DEFAULT_IMAGE_MANAGED_META);
            delete_post_meta($post_id, self::DEFAULT_IMAGE_OPT_OUT_META);

            return;
        }

        $managed_thumbnail = $this->is_member_using_managed_default_image($post_id);
        $opted_out         = $this->is_member_default_image_opted_out($post_id);
        $current_thumbnail = (int) get_post_thumbnail_id($post_id);
        $managed_ids       = array_filter(array_unique(array_map('absint', array($default_image_id, $previous_image_id))));
        $has_custom_thumb  = $current_thumbnail > 0 && ! $managed_thumbnail && ! in_array($current_thumbnail, $managed_ids, true);

        if ($restore_default) {
            $opted_out = false;
            delete_post_meta($post_id, self::DEFAULT_IMAGE_OPT_OUT_META);
        }

        if ($remove_default) {
            update_post_meta($post_id, self::DEFAULT_IMAGE_OPT_OUT_META, 1);

            if ($managed_thumbnail || in_array($current_thumbnail, $managed_ids, true)) {
                delete_post_thumbnail($post_id);
            }

            delete_post_meta($post_id, self::DEFAULT_IMAGE_MANAGED_META);

            return;
        }

        if ($respect_opt_out && $opted_out) {
            if ($managed_thumbnail) {
                delete_post_thumbnail($post_id);
            }

            delete_post_meta($post_id, self::DEFAULT_IMAGE_MANAGED_META);

            return;
        }

        if ($has_custom_thumb) {
            delete_post_meta($post_id, self::DEFAULT_IMAGE_MANAGED_META);

            return;
        }

        if ($default_image_id > 0) {
            set_post_thumbnail($post_id, $default_image_id);
            update_post_meta($post_id, self::DEFAULT_IMAGE_MANAGED_META, 1);
            delete_post_meta($post_id, self::DEFAULT_IMAGE_OPT_OUT_META);

            return;
        }

        if ($managed_thumbnail || in_array($current_thumbnail, $managed_ids, true)) {
            delete_post_thumbnail($post_id);
        }

        delete_post_meta($post_id, self::DEFAULT_IMAGE_MANAGED_META);
    }
}
