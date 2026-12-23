<?php
/**
 * Feuer-Mannschaft · Entwickelt von Walter Färber · https://wdmin.com
 *
 * Löschbestätigung (Art. 17 DSGVO): Beim endgültigen Löschen eines Profils werden
 * zugehörige Fotos, interne Nachweise, Verknüpfungen und Protokolldaten entfernt und
 * ein Löschprotokoll ohne Inhalte angelegt. Daraus erstellt die Administration eine
 * schriftliche Bestätigung als PDF für die betroffene Person.
 *
 * @package Feuer_Mannschaft
 * @author  Walter Färber <https://wdmin.com>
 */

if (! defined('ABSPATH')) {
    exit;
}

final class Feuer_Mannschaft_Deletion_Report {
    const RECORDS_OPTION  = 'feuer_mannschaft_deletion_records';
    const SETTINGS_OPTION = 'feuer_mannschaft_privacy';
    const PAGE_SLUG       = 'feuer-mannschaft-privacy';
    const NOTICE_TRANSIENT = 'feuer_mannschaft_deletion_notice_';
    const MAX_RECORDS     = 500;

    /** @var Feuer_Mannschaft_Logger|null */
    private $logger;

    /** @var array<int, array<string, mixed>> Inventory captured before WordPress removes a profile. */
    private $pending = array();

    public function __construct($logger = null) {
        $this->logger = $logger instanceof Feuer_Mannschaft_Logger ? $logger : null;
    }

    public function register_hooks() {
        add_action('before_delete_post', array($this, 'capture_before_delete'), 10, 2);
        add_action('deleted_post', array($this, 'finalize_after_delete'), 10, 2);
        add_action('admin_menu', array($this, 'register_admin_page'), 30);
        add_action('admin_notices', array($this, 'render_deletion_notice'));
        add_action('admin_post_feuer_mannschaft_deletion_pdf', array($this, 'handle_pdf_download'));
        add_action('admin_post_feuer_mannschaft_save_privacy', array($this, 'handle_save_settings'));
        add_action('admin_post_feuer_mannschaft_remove_deletion_record', array($this, 'handle_remove_record'));
    }

    /* ------------------------------------------------------------------ */
    /* Settings                                                            */
    /* ------------------------------------------------------------------ */

    /** @return array<string, string> */
    public static function default_settings() {
        $site_url    = function_exists('home_url') ? home_url('/') : '';
        $section_url = '';
        if (function_exists('get_post_type_archive_link')) {
            $archive     = get_post_type_archive_link(Feuer_Mannschaft_Plugin::POST_TYPE);
            $section_url = is_string($archive) ? $archive : '';
        }

        return array(
            'site_url'     => $site_url,
            'section_name' => 'Mannschaft',
            'section_url'  => '' !== $section_url ? $section_url : $site_url,
            'sender'       => function_exists('get_bloginfo') ? (string) get_bloginfo('name') : '',
            'contact'      => (string) get_option('admin_email', ''),
            'signer'       => '',
            'backup_note'  => 'Sicherungskopien des Datenbestands werden im Rahmen der regulären Rotation automatisch überschrieben. Eine Wiederherstellung der gelöschten Daten aus Sicherungskopien findet nicht statt.',
        );
    }

    /**
     * Merges saved values with the defaults and cleans them.
     *
     * @param mixed $saved
     * @return array<string, string>
     */
    public static function normalize_settings($saved) {
        $saved    = is_array($saved) ? $saved : array();
        $defaults = self::default_settings();
        $clean    = array();

        foreach ($defaults as $key => $default) {
            $value = isset($saved[$key]) ? trim((string) $saved[$key]) : '';
            if (in_array($key, array('site_url', 'section_url'), true)) {
                $value = '' !== $value ? self::clean_url($value) : '';
            } elseif (in_array($key, array('sender', 'backup_note'), true)) {
                $value = self::clean_multiline($value);
            } else {
                $value = sanitize_text_field($value);
            }
            $clean[$key] = '' !== $value ? $value : $default;
        }

        return $clean;
    }

    /** @return array<string, string> */
    public function get_settings() {
        return self::normalize_settings(get_option(self::SETTINGS_OPTION, array()));
    }

    private static function clean_url($value) {
        $value = trim((string) $value);
        if ('' !== $value && ! preg_match('#^https?://#i', $value)) {
            $value = 'https://' . ltrim($value, '/');
        }

        return function_exists('esc_url_raw') ? esc_url_raw($value, array('http', 'https')) : filter_var($value, FILTER_SANITIZE_URL);
    }

    private static function clean_multiline($value) {
        $lines = preg_split('/\r\n|\r|\n/', (string) $value);
        $lines = array_map('sanitize_text_field', $lines ?: array());

        return trim(implode("\n", $lines));
    }

    /* ------------------------------------------------------------------ */
    /* Capture and clean up on permanent deletion                          */
    /* ------------------------------------------------------------------ */

    /**
     * Runs before WordPress deletes a post: remembers what existed for the profile.
     *
     * @param int          $post_id
     * @param WP_Post|null $post
     */
    public function capture_before_delete($post_id, $post = null) {
        $post = $post instanceof WP_Post ? $post : get_post($post_id);
        if (! $post instanceof WP_Post || Feuer_Mannschaft_Plugin::POST_TYPE !== $post->post_type) {
            return;
        }
        // Rolling back a CSV import removes profiles that were just created: no deletion request, no protocol.
        if (doing_action('admin_post_feuer_complete_import_rollback')) {
            return;
        }

        $this->pending[(int) $post->ID] = $this->collect_inventory($post);
    }

    /**
     * Runs after WordPress deleted the post: removes leftovers and stores the protocol.
     *
     * @param int $post_id
     */
    public function finalize_after_delete($post_id, $post = null) {
        unset($post);
        $post_id = (int) $post_id;
        if (! isset($this->pending[$post_id])) {
            return;
        }

        $inventory = $this->pending[$post_id];
        unset($this->pending[$post_id]);

        $items = $inventory['items'];
        $notes = array();

        // Photos and gallery images that belong to this profile only.
        $media_ids     = $inventory['media_ids'];
        $media_deleted = 0;
        $media_kept    = 0;
        foreach ($media_ids as $attachment_id) {
            if (! get_post($attachment_id)) {
                continue;
            }
            if ($this->is_attachment_used_elsewhere($attachment_id, $post_id)) {
                $media_kept++;
                continue;
            }
            if (wp_delete_attachment($attachment_id, true)) {
                $media_deleted++;
            }
        }
        if ($media_kept > 0) {
            $notes[] = sprintf(
                1 === $media_kept
                    ? '%d Bild wurde nicht gelöscht, weil es zusätzlich an anderer Stelle der Website verwendet wird. Die Verbindung zu Ihrem Profil wurde entfernt.'
                    : '%d Bilder wurden nicht gelöscht, weil sie zusätzlich an anderer Stelle der Website verwendet werden. Die Verbindung zu Ihrem Profil wurde entfernt.',
                $media_kept
            );
        }
        if ($media_deleted > 0) {
            $items[] = array(
                'label'  => 'Bilddateien',
                'detail' => sprintf(1 === $media_deleted ? '%d Bilddatei inklusive aller Größenvarianten vom Server gelöscht' : '%d Bilddateien inklusive aller Größenvarianten vom Server gelöscht', $media_deleted),
            );
        }

        // Internal documents (stored outside the web root).
        $documents_deleted = 0;
        $directory         = trailingslashit(dirname(untrailingslashit(ABSPATH))) . 'feuer-mannschaft-private';
        foreach ($inventory['document_files'] as $file) {
            $path = $directory . '/' . basename((string) $file);
            if ('' !== basename((string) $file) && is_file($path)) {
                wp_delete_file($path);
                if (! file_exists($path)) {
                    $documents_deleted++;
                }
            }
        }
        if ($documents_deleted > 0) {
            $items[] = array(
                'label'  => 'Interne Nachweise und Dokumente',
                'detail' => sprintf(1 === $documents_deleted ? '%d Datei vom Server gelöscht' : '%d Dateien vom Server gelöscht', $documents_deleted),
            );
        }

        // Mentions of the person in posts and pages.
        $mentions_removed = $this->remove_mentions($post_id);
        if ($mentions_removed > 0) {
            $items[] = array(
                'label'  => 'Verknüpfungen in Beiträgen und Seiten',
                'detail' => sprintf(1 === $mentions_removed ? 'Verknüpfung in %d Beitrag entfernt' : 'Verknüpfungen in %d Beiträgen entfernt', $mentions_removed),
            );
        }

        // Change history: keep the entries, remove name and changed values.
        $label             = 'Gelöschtes Profil #' . $post_id;
        $logs_anonymized   = $this->logger ? $this->logger->anonymize_entity('member', $post_id, $label) : 0;
        if ($logs_anonymized > 0) {
            $items[] = array(
                'label'  => 'Änderungsprotokoll',
                'detail' => sprintf('%d Einträge anonymisiert (Name und geänderte Werte entfernt)', $logs_anonymized),
            );
        }

        $user   = function_exists('wp_get_current_user') ? wp_get_current_user() : null;
        $record = array(
            'id'          => substr(md5(uniqid((string) $post_id, true)), 0, 12),
            'member_id'   => $post_id,
            'name'        => $inventory['name'],
            'permalink'   => $inventory['permalink'],
            'deleted_at'  => time(),
            'deleted_by'  => $user instanceof WP_User && $user->exists() ? $user->display_name : '',
            'deleted_by_id' => $user instanceof WP_User && $user->exists() ? (int) $user->ID : 0,
            'items'       => $items,
            'notes'       => $notes,
        );

        $records = $this->get_records();
        array_unshift($records, $record);
        update_option(self::RECORDS_OPTION, array_slice($records, 0, self::MAX_RECORDS), false);

        $user_id = get_current_user_id();
        if ($user_id > 0) {
            $queued   = get_transient(self::NOTICE_TRANSIENT . $user_id);
            $queued   = is_array($queued) ? $queued : array();
            $queued[] = $record['id'];
            set_transient(self::NOTICE_TRANSIENT . $user_id, array_slice($queued, -50), HOUR_IN_SECONDS);
        }

        if ($this->logger) {
            $this->logger->log('member_deletion_recorded', 'member', 0, $label, array(array('message' => 'Löschprotokoll angelegt (' . count($items) . ' Datenkategorien).')));
        }
    }

    /**
     * Lists the data categories present on the profile, without storing their values.
     *
     * @return array{name: string, permalink: string, items: array<int, array{label: string, detail: string}>, media_ids: array<int, int>, document_files: array<int, string>}
     */
    private function collect_inventory(WP_Post $post) {
        $id     = (int) $post->ID;
        $prefix = Feuer_Mannschaft_Plugin::META_PREFIX;
        $meta   = static function ($key) use ($id) {
            return get_post_meta($id, $key, true);
        };
        $filled = static function ($value) {
            if (is_array($value)) {
                return count(array_filter($value, static function ($item) {
                    return is_array($item) ? ! empty($item) : '' !== trim((string) $item);
                }));
            }

            return '' !== trim((string) $value) ? 1 : 0;
        };

        $first = trim((string) $meta($prefix . 'first_name'));
        $last  = trim((string) $meta($prefix . 'last_name'));
        $name  = trim($first . ' ' . $last);
        if ('' === $name) {
            $name = trim(wp_strip_all_tags((string) $post->post_title));
        }

        $items   = array();
        $items[] = array(
            'label'  => 'Profileintrag mit Name',
            'detail' => trim(('' !== $first ? 'Vorname' : '') . ('' !== $first && '' !== $last ? ', ' : '') . ('' !== $last ? 'Nachname' : '')) ?: 'Name / Titel des Profils',
        );

        $fields = array(
            'rank'                   => 'Dienstgrad',
            'function'               => 'Funktionen',
            'education'              => 'Ausbildungen und Qualifikationen',
            'lehrgang'               => 'Lehrgänge',
            'training_years'         => 'Jahre der Ausbildungen und Lehrgänge',
            'qualification_expiries' => 'Gültigkeitsdaten von Qualifikationen',
            'job_title'              => 'Beruf',
            'entry_date'             => 'Eintrittsjahr',
            'exit_year'              => 'Endjahr',
        );
        foreach ($fields as $key => $label) {
            $count = $filled(maybe_unserialize($meta($prefix . $key)));
            if ($count > 0) {
                $items[] = array('label' => $label, 'detail' => $count > 1 ? $count . ' Angaben' : '');
            }
        }

        $contact_labels = array(
            'email'     => 'E-Mail-Adresse',
            'whatsapp'  => 'WhatsApp',
            'telegram'  => 'Telegram',
            'instagram' => 'Instagram',
            'facebook'  => 'Facebook',
            'link'      => 'Weblink',
        );
        $contacts = maybe_unserialize($meta($prefix . 'contact_fields'));
        $present  = array();
        foreach (is_array($contacts) ? $contacts : array() as $key => $value) {
            if (! empty($value)) {
                $present[] = isset($contact_labels[$key]) ? $contact_labels[$key] : ucfirst((string) $key);
            }
        }
        if ($present) {
            $items[] = array('label' => 'Kontaktdaten', 'detail' => implode(', ', $present));
        }

        $custom = maybe_unserialize($meta($prefix . 'custom_fields'));
        if (is_array($custom) && $custom) {
            $items[] = array('label' => 'Weitere Profilangaben', 'detail' => count($custom) . (1 === count($custom) ? ' Feld' : ' Felder'));
        }

        if ('' !== trim(wp_strip_all_tags((string) $meta($prefix . 'description'))) || '' !== trim(wp_strip_all_tags((string) $post->post_content))) {
            $items[] = array('label' => 'Profilbeschreibung', 'detail' => '');
        }

        $history = maybe_unserialize($meta(Feuer_Mannschaft_Plugin::SERVICE_HISTORY_META));
        if (is_array($history) && $history) {
            $items[] = array('label' => 'Dienstverlauf', 'detail' => count($history) . (1 === count($history) ? ' Eintrag' : ' Einträge'));
        }
        if ('' !== trim((string) $meta(Feuer_Mannschaft_Plugin::SERVICE_END_DATE_META)) || '' !== trim((string) $meta(Feuer_Mannschaft_Plugin::ARCHIVE_REASON_META))) {
            $items[] = array('label' => 'Austrittsdatum und Grund des Ausscheidens', 'detail' => '');
        }
        if ('' !== trim((string) $meta($prefix . 'admin_note'))) {
            $items[] = array('label' => 'Interne Notiz der Verwaltung', 'detail' => '');
        }
        $org = maybe_unserialize($meta('_feuer_mannschaft_org'));
        if (is_array($org) && $org) {
            $items[] = array('label' => 'Position im Organigramm', 'detail' => '');
        }
        $seo = maybe_unserialize($meta('_feuer_mannschaft_seo'));
        if (is_array($seo) && array_filter($seo)) {
            $items[] = array('label' => 'Suchmaschinen-Angaben (SEO)', 'detail' => '');
        }

        $term_names = array();
        foreach (array('feuer_department', 'feuer_group', 'feuer_specialty', 'category') as $taxonomy) {
            if (! taxonomy_exists($taxonomy)) {
                continue;
            }
            $terms = wp_get_object_terms($id, $taxonomy, array('fields' => 'names'));
            if (is_array($terms)) {
                $term_names = array_merge($term_names, array_map('strval', $terms));
            }
        }
        if ($term_names) {
            $items[] = array('label' => 'Zuordnung zu Abteilungen und Gruppen', 'detail' => implode(', ', array_unique($term_names)));
        }

        // Photo and gallery: only images the person provided, never the shared default image.
        $media_ids  = array();
        $plugin_settings = get_option(Feuer_Mannschaft_Plugin::OPTION_KEY, array());
        $default_id = is_array($plugin_settings) && isset($plugin_settings['default_profile_image_id']) ? absint($plugin_settings['default_profile_image_id']) : 0;
        $thumb_id   = (int) get_post_thumbnail_id($id);
        $is_managed = '1' === (string) $meta(Feuer_Mannschaft_Plugin::DEFAULT_IMAGE_MANAGED_META);
        if ($thumb_id > 0 && $thumb_id !== $default_id && ! $is_managed) {
            $media_ids[] = $thumb_id;
            $items[]     = array('label' => 'Profilfoto', 'detail' => '');
        }
        $gallery = maybe_unserialize($meta(Feuer_Mannschaft_Plugin::GALLERY_META));
        $gallery = array_values(array_diff(array_filter(array_map('absint', is_array($gallery) ? $gallery : array())), array($default_id)));
        if ($gallery) {
            $media_ids = array_merge($media_ids, $gallery);
            $items[]   = array('label' => 'Bildergalerie', 'detail' => count($gallery) . (1 === count($gallery) ? ' Bild' : ' Bilder'));
        }

        $documents = maybe_unserialize($meta('_feuer_mannschaft_private_documents'));
        $files     = array();
        foreach (is_array($documents) ? $documents : array() as $document) {
            if (is_array($document) && ! empty($document['file'])) {
                $files[] = (string) $document['file'];
            }
        }

        $revisions = function_exists('wp_get_post_revisions') ? count(wp_get_post_revisions($id, array('fields' => 'ids'))) : 0;
        if ($revisions > 0) {
            $items[] = array('label' => 'Frühere Bearbeitungsstände', 'detail' => $revisions . (1 === $revisions ? ' Version' : ' Versionen'));
        }

        // Trashed posts carry a "__trashed" suffix in their slug; show the address the person knew.
        $permalink = get_permalink($post);
        $permalink = is_string($permalink) ? (string) preg_replace('/__trashed(-\d+)?(?=\/|$|\?)/', '', $permalink) : '';

        return array(
            'name'           => $name,
            'permalink'      => $permalink,
            'items'          => $items,
            'media_ids'      => array_values(array_unique(array_map('intval', $media_ids))),
            'document_files' => $files,
        );
    }

    private function is_attachment_used_elsewhere($attachment_id, $deleted_post_id) {
        global $wpdb;

        $attachment_id = (int) $attachment_id;
        $thumbnail     = $wpdb->get_var($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_thumbnail_id' AND meta_value = %s AND post_id <> %d LIMIT 1", (string) $attachment_id, (int) $deleted_post_id));
        if ($thumbnail) {
            return true;
        }

        $galleries = $wpdb->get_col($wpdb->prepare("SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND post_id <> %d", Feuer_Mannschaft_Plugin::GALLERY_META, (int) $deleted_post_id));
        foreach ((array) $galleries as $gallery) {
            $ids = maybe_unserialize($gallery);
            if (is_array($ids) && in_array($attachment_id, array_map('absint', $ids), true)) {
                return true;
            }
        }

        $url  = wp_get_attachment_url($attachment_id);
        $like = array('%wp-image-' . $attachment_id . '"%', '%wp-image-' . $attachment_id . ' %');
        $sql  = "SELECT ID FROM {$wpdb->posts} WHERE post_type NOT IN ('attachment', 'revision') AND post_status NOT IN ('trash', 'auto-draft') AND (post_content LIKE %s OR post_content LIKE %s";
        if ($url) {
            $like[] = '%' . $wpdb->esc_like($url) . '%';
            $sql   .= ' OR post_content LIKE %s';
        }
        $sql .= ') LIMIT 1';

        return (bool) $wpdb->get_var($wpdb->prepare($sql, $like));
    }

    /** Removes the deleted person from the "mentioned persons" of all posts. Returns the number of posts changed. */
    private function remove_mentions($member_id) {
        global $wpdb;

        $member_id = (int) $member_id;
        $keys      = array(Feuer_Mannschaft_Mentions::META_KEY, '_feuer_mannschaft_hidden_mentions');
        $changed   = array();

        foreach ($keys as $key) {
            $rows = $wpdb->get_results($wpdb->prepare("SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s", $key));
            foreach ((array) $rows as $row) {
                $ids = maybe_unserialize($row->meta_value);
                if (! is_array($ids)) {
                    continue;
                }
                $ids  = array_map('absint', $ids);
                $kept = array_values(array_diff($ids, array($member_id)));
                if (count($kept) === count($ids)) {
                    continue;
                }
                if ($kept) {
                    $value = Feuer_Mannschaft_Mentions::META_KEY === $key ? array_map('strval', $kept) : $kept;
                    update_post_meta((int) $row->post_id, $key, $value);
                } else {
                    delete_post_meta((int) $row->post_id, $key);
                }
                if (Feuer_Mannschaft_Mentions::META_KEY === $key) {
                    $changed[(int) $row->post_id] = true;
                }
            }
        }

        return count($changed);
    }

    /* ------------------------------------------------------------------ */
    /* Records                                                             */
    /* ------------------------------------------------------------------ */

    /** @return array<int, array<string, mixed>> */
    public function get_records() {
        $records = get_option(self::RECORDS_OPTION, array());

        return is_array($records) ? array_values(array_filter($records, 'is_array')) : array();
    }

    /** @return array<string, mixed>|null */
    public function find_record($record_id) {
        foreach ($this->get_records() as $record) {
            if (isset($record['id']) && hash_equals((string) $record['id'], (string) $record_id)) {
                return $record;
            }
        }

        return null;
    }

    /* ------------------------------------------------------------------ */
    /* PDF                                                                 */
    /* ------------------------------------------------------------------ */

    /**
     * Builds the confirmation letter.
     *
     * @param array<string, mixed>  $record
     * @param array<string, string> $settings
     * @param array<string, string> $options recipient, request_date (Y-m-d)
     */
    public static function build_pdf($record, $settings, $options = array()) {
        $recipient    = isset($options['recipient']) && '' !== trim((string) $options['recipient']) ? trim((string) $options['recipient']) : (string) $record['name'];
        $request_date = isset($options['request_date']) ? self::format_request_date($options['request_date']) : '';
        $deleted_at   = (int) $record['deleted_at'];
        $site_url     = (string) $settings['site_url'];
        $site_label   = (string) preg_replace('#^https?://(www\.)?#i', '', rtrim($site_url, '/'));
        $section      = (string) $settings['section_name'];

        $pdf = new Feuer_Mannschaft_Pdf('Bestätigung der Datenlöschung – ' . $recipient);
        $pdf->set_producer('Feuer-Mannschaft · ' . Feuer_Mannschaft_Plugin::AUTHOR_NAME . ' · wdmin.com');
        $pdf->set_footer('Bestätigung der Datenlöschung · ' . $site_label . ' · Seite {page} von {pages}');
        $pdf->accent_bar();

        if ('' !== trim((string) $settings['sender'])) {
            $pdf->text((string) $settings['sender'], array('size' => 9.5, 'gray' => true, 'leading' => 13));
        }
        $pdf->text(wp_date('d.m.Y', time()), array('size' => 10, 'align' => 'right'));
        $pdf->space(18);
        $pdf->text('An: ' . $recipient, array('size' => 10.5));
        $pdf->space(22);
        $pdf->heading('Bestätigung der Löschung Ihrer personenbezogenen Daten');
        $pdf->space(14);

        $pdf->text('Guten Tag ' . $recipient . ',');
        $pdf->space(8);
        $intro = '' !== $request_date
            ? 'auf Ihren Antrag vom ' . $request_date . ' hin bestätigen wir Ihnen, dass Ihre personenbezogenen Daten gemäß Art. 17 DSGVO aus dem Bereich „' . $section . '“ unserer Website ' . $site_label . ' gelöscht wurden.'
            : 'wir bestätigen Ihnen, dass Ihre personenbezogenen Daten gemäß Art. 17 DSGVO aus dem Bereich „' . $section . '“ unserer Website ' . $site_label . ' gelöscht wurden.';
        $pdf->text($intro);
        $pdf->space(14);

        $pdf->row('Website', $site_label, $site_url);
        $pdf->row('Bereich', $section);
        $pdf->row('Link zum Bereich', (string) $settings['section_url'], (string) $settings['section_url']);
        if ('' !== $request_date) {
            $pdf->row('Antrag vom', $request_date);
        }
        $pdf->row('Gelöscht am', wp_date('d.m.Y', $deleted_at) . ', ' . wp_date('H:i', $deleted_at) . ' Uhr');
        if (! empty($record['permalink'])) {
            $pdf->row('Ehemalige Profilseite', (string) $record['permalink'] . ' (nicht mehr erreichbar)');
        }
        $pdf->rule(12);

        $pdf->heading('Folgende Daten wurden gelöscht', 12);
        $pdf->space(6);
        foreach ((array) $record['items'] as $item) {
            if (is_array($item) && ! empty($item['label'])) {
                $pdf->bullet((string) $item['label'], isset($item['detail']) ? (string) $item['detail'] : '');
            }
        }

        $notes = array_values(array_filter(array_map('strval', isset($record['notes']) ? (array) $record['notes'] : array())));
        if ('' !== trim((string) $settings['backup_note'])) {
            $notes[] = (string) $settings['backup_note'];
        }
        if ($notes) {
            $pdf->space(6);
            $pdf->heading('Hinweise', 12);
            $pdf->space(4);
            foreach ($notes as $note) {
                $pdf->text($note, array('size' => 10, 'gray' => true));
                $pdf->space(4);
            }
        }

        $pdf->space(10);
        if ('' !== trim((string) $settings['contact'])) {
            $pdf->text('Bei Fragen erreichen Sie uns unter: ' . $settings['contact']);
            $pdf->space(10);
        }
        $pdf->text('Mit freundlichen Grüßen');
        $signer = self::resolve_signer($record, $settings, $options);
        if ('' !== trim($signer)) {
            $pdf->space(18);
            $pdf->text($signer);
        }
        $first_sender_line = strtok((string) $settings['sender'], "\n");
        if (is_string($first_sender_line) && '' !== trim($first_sender_line)) {
            $pdf->text($first_sender_line, array('gray' => true, 'size' => 10));
        }

        return $pdf->output();
    }

    /**
     * Signature line: explicit option, then the "Unterzeichnet von" setting,
     * then the administrator who deleted the profile (stored in the protocol).
     *
     * @param array<string, mixed>  $record
     * @param array<string, string> $settings
     * @param array<string, string> $options
     */
    public static function resolve_signer($record, $settings, $options = array()) {
        foreach (array(
            isset($options['signer']) ? $options['signer'] : '',
            isset($settings['signer']) ? $settings['signer'] : '',
            isset($record['deleted_by']) ? $record['deleted_by'] : '',
        ) as $candidate) {
            $candidate = trim((string) $candidate);
            if ('' !== $candidate) {
                return $candidate;
            }
        }

        return '';
    }

    /** Y-m-d → d.m.Y, empty for anything else. */
    public static function format_request_date($value) {
        $value = trim((string) $value);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts) && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return $parts[3] . '.' . $parts[2] . '.' . $parts[1];
        }

        return '';
    }

    public static function pdf_filename($record) {
        $name = sanitize_title((string) $record['name']);

        return 'Loeschbestaetigung-' . ('' !== $name ? $name : 'profil-' . (int) $record['member_id']) . '-' . gmdate('Y-m-d', (int) $record['deleted_at']) . '.pdf';
    }

    /* ------------------------------------------------------------------ */
    /* Admin                                                               */
    /* ------------------------------------------------------------------ */

    public function register_admin_page() {
        add_submenu_page(
            'feuer-mannschaft',
            'Löschbestätigungen',
            'Löschbestätigungen',
            Feuer_Mannschaft_Plugin::CAP_SETTINGS,
            self::PAGE_SLUG,
            array($this, 'render_admin_page')
        );
    }

    public function page_url($args = array()) {
        return add_query_arg(array_merge(array('page' => self::PAGE_SLUG), $args), admin_url('admin.php'));
    }

    public function render_deletion_notice() {
        if (! current_user_can(Feuer_Mannschaft_Plugin::CAP_SETTINGS)) {
            return;
        }
        $user_id = get_current_user_id();
        $queued  = get_transient(self::NOTICE_TRANSIENT . $user_id);
        if (! is_array($queued) || ! $queued) {
            return;
        }
        delete_transient(self::NOTICE_TRANSIENT . $user_id);
        $count   = count($queued);
        $message = 1 === $count
            ? 'Für das endgültig gelöschte Profil wurde ein Löschprotokoll angelegt.'
            : sprintf('Für %d endgültig gelöschte Profile wurden Löschprotokolle angelegt.', $count);
        printf(
            '<div class="notice notice-success is-dismissible"><p>%s <a href="%s">Löschbestätigung als PDF erstellen</a></p></div>',
            esc_html($message),
            esc_url($this->page_url())
        );
    }

    public function render_admin_page() {
        if (! current_user_can(Feuer_Mannschaft_Plugin::CAP_SETTINGS)) {
            return;
        }
        $records  = $this->get_records();
        $settings = $this->get_settings();
        $notice   = isset($_GET['fm_notice']) ? sanitize_key(wp_unslash($_GET['fm_notice'])) : '';

        include FEUER_MANNSCHAFT_PLUGIN_DIR . 'templates/admin/deletion-confirmations.php';
    }

    public function handle_save_settings() {
        if (! current_user_can(Feuer_Mannschaft_Plugin::CAP_SETTINGS)) {
            wp_die('Sie haben keine Berechtigung für diese Aktion.', 403);
        }
        check_admin_referer('feuer_mannschaft_save_privacy');

        $raw = isset($_POST['feuer_privacy']) && is_array($_POST['feuer_privacy']) ? wp_unslash($_POST['feuer_privacy']) : array();
        update_option(self::SETTINGS_OPTION, self::normalize_settings($raw), false);

        wp_safe_redirect($this->page_url(array('fm_notice' => 'saved')));
        exit;
    }

    public function handle_remove_record() {
        if (! current_user_can(Feuer_Mannschaft_Plugin::CAP_SETTINGS)) {
            wp_die('Sie haben keine Berechtigung für diese Aktion.', 403);
        }
        $record_id = isset($_GET['record']) ? sanitize_key(wp_unslash($_GET['record'])) : '';
        check_admin_referer('feuer_mannschaft_remove_deletion_record_' . $record_id);

        $records = array_values(array_filter($this->get_records(), static function ($record) use ($record_id) {
            return ! isset($record['id']) || (string) $record['id'] !== $record_id;
        }));
        update_option(self::RECORDS_OPTION, $records, false);

        wp_safe_redirect($this->page_url(array('fm_notice' => 'removed')));
        exit;
    }

    public function handle_pdf_download() {
        if (! current_user_can(Feuer_Mannschaft_Plugin::CAP_SETTINGS)) {
            wp_die('Sie haben keine Berechtigung für diese Aktion.', 403);
        }
        $record_id = isset($_GET['record']) ? sanitize_key(wp_unslash($_GET['record'])) : '';
        check_admin_referer('feuer_mannschaft_deletion_pdf_' . $record_id);

        $record = $this->find_record($record_id);
        if (! $record) {
            wp_die('Das Löschprotokoll wurde nicht gefunden.', 404);
        }

        $pdf = self::build_pdf(
            $record,
            $this->get_settings(),
            array(
                'recipient'    => isset($_GET['recipient']) ? sanitize_text_field(wp_unslash($_GET['recipient'])) : '',
                'request_date' => isset($_GET['request_date']) ? sanitize_text_field(wp_unslash($_GET['request_date'])) : '',
            )
        );

        if ($this->logger) {
            $this->logger->log('deletion_confirmation_created', 'member', 0, 'Gelöschtes Profil #' . (int) $record['member_id'], array(array('message' => 'Löschbestätigung als PDF erstellt.')));
        }

        nocache_headers();
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . self::pdf_filename($record) . '"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binary PDF.
        exit;
    }
}
