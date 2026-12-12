<?php
/** Admin screens and publication/profile relations. · @author Walter Färber <https://wdmin.com> */
if (! defined('ABSPATH')) {
    exit;
}

trait Feuer_Mannschaft_Complete_Admin {
    public function register_mention_visibility_box() {
        if (! current_user_can('edit_feuer_mentions')) {
            return;
        }
        $types = get_post_types(array('public' => true), 'names');
        unset($types[Feuer_Mannschaft_Plugin::POST_TYPE], $types['attachment']);
        foreach ($types as $type) {
            add_meta_box('feuer-hidden-profile-mentions', __('Sichtbarkeit der Profil-Erwähnungen', 'feuer-mannschaft'), array($this, 'render_mention_visibility_box'), $type, 'side', 'default');
        }
    }

    public function render_mention_visibility_box($post) {
        $linked = array_values(array_filter(array_map('absint', (array) get_post_meta($post->ID, Feuer_Mannschaft_Mentions::META_KEY, true))));
        $hidden = array_values(array_filter(array_map('absint', (array) get_post_meta($post->ID, self::HIDDEN_MENTIONS_META, true))));
        wp_nonce_field('feuer_hidden_mentions_' . $post->ID, 'feuer_hidden_mentions_nonce');
        echo '<p class="description">Der Beitrag bleibt verknüpft. Aktivierte Personen zeigen diesen Beitrag jedoch nicht im Profil.</p>';
        if (! $linked) {
            echo '<p>Erst Teilnehmer im Feld „Erwähnte Personen“ auswählen.</p>';
            return;
        }
        foreach ($linked as $id) {
            printf('<label class="feuer-check-row"><input type="checkbox" name="feuer_hidden_mentions[]" value="%1$d" %2$s> %3$s</label>', $id, checked(in_array($id, $hidden, true), true, false), esc_html(get_the_title($id)));
        }
    }

    public function save_hidden_mentions($post_id, $post) {
        if (! $post instanceof WP_Post || Feuer_Mannschaft_Plugin::POST_TYPE === $post->post_type || wp_is_post_revision($post_id)) {
            return;
        }
        if (! isset($_POST['feuer_hidden_mentions_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['feuer_hidden_mentions_nonce'])), 'feuer_hidden_mentions_' . $post_id) || ! current_user_can('edit_post', $post_id)) {
            return;
        }
        $linked = array_values(array_filter(array_map('absint', (array) get_post_meta($post_id, Feuer_Mannschaft_Mentions::META_KEY, true))));
        $requested = isset($_POST['feuer_hidden_mentions']) ? array_map('absint', (array) wp_unslash($_POST['feuer_hidden_mentions'])) : array();
        update_post_meta($post_id, self::HIDDEN_MENTIONS_META, array_values(array_intersect($linked, $requested)));
    }

    public function replace_admin_pages() {
        // The member post type has no own admin menu (show_in_menu=false), so the
        // tool pages are attached to the visible Mannschaft menu.
        $parent = 'feuer-mannschaft';
        add_submenu_page($parent, 'Import / Export', 'Import / Export', Feuer_Mannschaft_Plugin::CAP_MANAGE, 'feuer-mannschaft-csv', array($this, 'render_import_page'));
        add_submenu_page($parent, 'Datenqualität', 'Datenqualität', Feuer_Mannschaft_Plugin::CAP_MANAGE, 'feuer-mannschaft-quality', array($this, 'render_quality_page'));
        add_submenu_page($parent, 'Automatisierung', 'Automatisierung', Feuer_Mannschaft_Plugin::CAP_MANAGE, 'feuer-mannschaft-automation', array($this, 'render_automation_page'));
    }

    /** Shared page header for the Mannschaft tool pages (same look as the overview). */
    private function render_tool_header($eyebrow, $title, $lede, $actions = array()) {
        ?>
        <header class="fm-dash-head">
            <div class="fm-dash-head-copy">
                <p class="fm-dash-eyebrow"><span class="dashicons dashicons-groups" aria-hidden="true"></span><?php echo esc_html($eyebrow); ?></p>
                <h1><?php echo esc_html($title); ?></h1>
                <?php if ('' !== $lede) : ?>
                    <p class="fm-dash-lede"><?php echo esc_html($lede); ?></p>
                <?php endif; ?>
            </div>
            <?php if ($actions) : ?>
                <div class="fm-dash-head-actions">
                    <?php foreach ($actions as $action) : ?>
                        <a class="button<?php echo ! empty($action['primary']) ? ' button-primary' : ''; ?>" href="<?php echo esc_url($action['url']); ?>"><?php if (! empty($action['icon'])) : ?><span class="dashicons dashicons-<?php echo esc_attr($action['icon']); ?>" aria-hidden="true"></span><?php endif; ?><?php echo esc_html($action['label']); ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </header>
        <?php
    }

    public function render_import_page() {
        if (! current_user_can(Feuer_Mannschaft_Plugin::CAP_MANAGE)) {
            return;
        }
        $preview      = get_transient(self::IMPORT_TRANSIENT . get_current_user_id());
        $result       = get_transient(self::IMPORT_TRANSIENT . get_current_user_id() . '_result');
        $has_rollback = (bool) get_transient(self::IMPORT_ROLLBACK_TRANSIENT . get_current_user_id());
        ?>
        <div class="wrap feuer-mannschaft-dashboard feuer-complete-admin">
            <div class="fm-dash">
                <?php $this->render_tool_header('Mannschaft', 'Import / Export', 'Profile per CSV einlesen oder den vollständigen Datenbestand als ZIP sichern.'); ?>
                <?php $this->render_admin_result($result); ?>
                <div class="fm-dash-grid fm-dash-grid-even">
                    <section class="fm-panel" aria-labelledby="fm-import-check">
                        <header class="fm-panel-head">
                            <h2 id="fm-import-check"><span class="fm-step">1</span>CSV prüfen</h2>
                        </header>
                        <p class="fm-muted">UTF-8, maximal 5 MB und 2.000 Datensätze. Trennzeichen werden automatisch erkannt. Die Vorschau verändert keine Daten.</p>
                        <form class="fm-upload" enctype="multipart/form-data" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                            <input type="hidden" name="action" value="feuer_complete_import_preview">
                            <?php wp_nonce_field('feuer_complete_import_preview'); ?>
                            <label class="fm-upload-field">
                                <span class="dashicons dashicons-media-spreadsheet" aria-hidden="true"></span>
                                <span>CSV-Datei auswählen</span>
                                <input type="file" name="csv" accept=".csv,text/csv" required>
                            </label>
                            <?php submit_button('Vorschau erstellen', 'primary', 'submit', false); ?>
                        </form>
                    </section>

                    <section class="fm-panel" aria-labelledby="fm-import-export">
                        <header class="fm-panel-head">
                            <h2 id="fm-import-export">Vollständiger Export</h2>
                        </header>
                        <p class="fm-muted">ZIP mit CSV, Beziehungen, Manifest und vorhandenen Bildern.</p>
                        <p>
                            <a class="button button-secondary" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=feuer_complete_export'), 'feuer_complete_export')); ?>"><span class="dashicons dashicons-download" aria-hidden="true"></span> ZIP herunterladen</a>
                        </p>
                        <?php if ($has_rollback) : ?>
                            <div class="fm-empty">
                                <span class="dashicons dashicons-undo" aria-hidden="true"></span>
                                <p>Der letzte Import kann 24 Stunden lang zurückgenommen werden. <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=feuer_complete_import_rollback'), 'feuer_complete_import_rollback')); ?>">Letzten Import zurückrollen</a></p>
                            </div>
                        <?php endif; ?>
                    </section>
                </div>
                <?php
                if (is_array($preview)) {
                    $this->render_import_mapping($preview);
                }
                ?>
            </div>
        </div>
        <?php
    }

    private function render_import_mapping($preview) {
        $targets = $this->import_targets();
        $header  = isset($preview['header']) && is_array($preview['header']) ? $preview['header'] : array();
        $rows    = isset($preview['rows']) && is_array($preview['rows']) ? $preview['rows'] : array();
        ?>
        <section class="fm-panel fm-panel-spaced" aria-labelledby="fm-import-mapping">
            <header class="fm-panel-head">
                <h2 id="fm-import-mapping"><span class="fm-step">2</span>Zuordnung und Ausführung</h2>
                <span class="fm-muted"><?php echo esc_html(sprintf('%d Datensätze erkannt', count($rows))); ?></span>
            </header>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="feuer_complete_import_execute">
                <?php wp_nonce_field('feuer_complete_import_execute'); ?>
                <div class="fm-mapping">
                    <?php foreach ($targets as $key => $label) : ?>
                        <label class="fm-mapping-row">
                            <span><?php echo esc_html($label); ?></span>
                            <select name="mapping[<?php echo esc_attr($key); ?>]">
                                <option value="">— nicht importieren —</option>
                                <?php foreach ($header as $column) : ?>
                                    <option value="<?php echo esc_attr($column); ?>" <?php selected($this->auto_map_column($key, $header), $column); ?>><?php echo esc_html($column); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p><label><input type="checkbox" name="dry_run" value="1" checked> Nur prüfen (Dry Run), keine Daten ändern</label></p>
                <?php submit_button('Import prüfen / ausführen', 'primary', 'submit', false); ?>
            </form>

            <h3 class="fm-subhead">Beispieldaten</h3>
            <div class="feuer-table-scroll">
                <table class="widefat striped fm-table">
                    <thead><tr><?php foreach ($header as $column) : ?><th><?php echo esc_html($column); ?></th><?php endforeach; ?></tr></thead>
                    <tbody>
                        <?php foreach (array_slice($rows, 0, 10) as $row) : ?>
                            <tr><?php foreach ($header as $column) : ?><td><?php echo esc_html($row[$column] ?? ''); ?></td><?php endforeach; ?></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php
    }

    public function render_quality_page() {
        if (! current_user_can(Feuer_Mannschaft_Plugin::CAP_MANAGE)) {
            return;
        }
        $audit    = $this->get_dashboard_audit();
        $result   = get_transient(self::IMPORT_TRANSIENT . get_current_user_id() . '_result');
        $rows     = isset($audit['rows']) && is_array($audit['rows']) ? $audit['rows'] : array();
        $issue    = isset($_GET['issue']) ? sanitize_text_field(wp_unslash($_GET['issue'])) : '';
        $counts   = array();
        foreach ($rows as $row) {
            foreach ((array) $row['issues'] as $row_issue) {
                $counts[$row_issue] = ($counts[$row_issue] ?? 0) + 1;
            }
        }
        arsort($counts);
        if ('' !== $issue) {
            $rows = array_values(array_filter($rows, static function ($row) use ($issue) {
                return in_array($issue, (array) $row['issues'], true);
            }));
        } else {
            $rows = array_values(array_filter($rows, static function ($row) {
                return ! empty($row['issues']);
            }));
        }
        $per_page = 50;
        $pages    = max(1, (int) ceil(count($rows) / $per_page));
        $paged    = min($pages, max(1, absint($_GET['paged'] ?? 1)));
        $visible  = array_slice($rows, ($paged - 1) * $per_page, $per_page);
        $base_url = admin_url('admin.php?page=feuer-mannschaft-quality');
        $score    = max(0, min(100, (int) ($audit['score'] ?? 0)));
        $state    = $score >= 85 ? 'is-good' : ($score >= 60 ? 'is-fair' : 'is-poor');
        ?>
        <div class="wrap feuer-mannschaft-dashboard feuer-complete-admin">
            <div class="fm-dash">
                <?php
                $this->render_tool_header(
                    'Mannschaft',
                    'Datenqualität',
                    ! empty($audit['time']) ? sprintf('Zuletzt geprüft am %s', wp_date(get_option('date_format') . ', ' . get_option('time_format'), (int) $audit['time'])) : 'Noch nicht geprüft',
                    array(
                        array('label' => 'Bildvarianten aktualisieren', 'url' => wp_nonce_url(admin_url('admin-post.php?action=feuer_complete_media_process'), 'feuer_complete_media_process'), 'icon' => 'images-alt2'),
                        array('label' => 'Prüfung erneut ausführen', 'url' => wp_nonce_url(admin_url('admin-post.php?action=feuer_complete_run_audit'), 'feuer_complete_run_audit'), 'icon' => 'update', 'primary' => true),
                    )
                );
                $this->render_admin_result($result);
                ?>
                <section class="fm-dash-kpis" aria-label="Kennzahlen">
                    <div class="fm-kpi fm-kpi-score <?php echo esc_attr($state); ?>">
                        <span class="fm-ring" style="--fm-score: <?php echo esc_attr($score); ?>" aria-hidden="true"><span><?php echo esc_html($score); ?></span></span>
                        <span class="fm-kpi-label">Qualitätswert</span>
                        <strong class="fm-kpi-value"><?php echo esc_html($score); ?><small>/100</small></strong>
                    </div>
                    <div class="fm-kpi is-neutral">
                        <span class="fm-kpi-label">Geprüfte Profile</span>
                        <strong class="fm-kpi-value"><?php echo esc_html(number_format_i18n((int) ($audit['profiles'] ?? 0))); ?></strong>
                    </div>
                    <div class="fm-kpi <?php echo ! empty($audit['issues']) ? 'is-amber' : 'is-neutral'; ?>">
                        <span class="fm-kpi-label">Hinweise</span>
                        <strong class="fm-kpi-value"><?php echo esc_html(number_format_i18n((int) ($audit['issues'] ?? 0))); ?></strong>
                    </div>
                    <div class="fm-kpi <?php echo ! empty($audit['broken_mentions']) || ! empty($audit['legacy_profiles']) ? 'is-amber' : 'is-neutral'; ?>">
                        <span class="fm-kpi-label">Ungültige Verknüpfungen</span>
                        <strong class="fm-kpi-value"><?php echo esc_html(number_format_i18n((int) ($audit['broken_mentions'] ?? 0))); ?></strong>
                        <?php if (! empty($audit['legacy_profiles'])) : ?>
                            <span class="fm-kpi-note"><?php echo esc_html(sprintf('%d nicht migrierte Altprofile', (int) $audit['legacy_profiles'])); ?></span>
                        <?php endif; ?>
                    </div>
                </section>

                <section class="fm-panel" aria-labelledby="fm-quality-list">
                    <header class="fm-panel-head">
                        <h2 id="fm-quality-list">Profile mit Hinweisen</h2>
                        <span class="fm-muted"><?php echo esc_html(sprintf('%d Profile', count($rows))); ?></span>
                    </header>
                    <?php if ($counts) : ?>
                        <nav class="fm-filter" aria-label="Nach Hinweis filtern">
                            <a class="fm-filter-chip<?php echo '' === $issue ? ' is-active' : ''; ?>" href="<?php echo esc_url($base_url); ?>">Alle</a>
                            <?php foreach ($counts as $label => $count) : ?>
                                <a class="fm-filter-chip<?php echo $label === $issue ? ' is-active' : ''; ?>" href="<?php echo esc_url(add_query_arg('issue', rawurlencode($label), $base_url)); ?>"><?php echo esc_html($label); ?> <span><?php echo esc_html($count); ?></span></a>
                            <?php endforeach; ?>
                        </nav>
                    <?php endif; ?>
                    <?php if ($visible) : ?>
                        <ul class="fm-list">
                            <?php foreach ($visible as $row) : ?>
                                <?php $edit_url = (string) get_edit_post_link((int) $row['id'], 'url'); ?>
                                <li class="fm-list-row">
                                    <span class="fm-score-dot <?php echo esc_attr($row['score'] >= 85 ? 'is-good' : ($row['score'] >= 60 ? 'is-fair' : 'is-poor')); ?>"><?php echo esc_html((int) $row['score']); ?></span>
                                    <span class="fm-list-main">
                                        <a class="fm-list-title" href="<?php echo esc_url($edit_url); ?>"><?php echo esc_html($row['name']); ?></a>
                                        <span class="fm-chips"><?php foreach ((array) $row['issues'] as $row_issue) : ?><span class="fm-chip"><?php echo esc_html($row_issue); ?></span><?php endforeach; ?></span>
                                    </span>
                                    <a class="fm-list-action" href="<?php echo esc_url($edit_url); ?>">Bearbeiten<span class="screen-reader-text"> <?php echo esc_html($row['name']); ?></span></a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php $this->render_pagination($paged, $pages, '' !== $issue ? add_query_arg('issue', rawurlencode($issue), $base_url) : $base_url); ?>
                    <?php else : ?>
                        <div class="fm-empty is-good">
                            <span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
                            <p><strong>Alles gepflegt.</strong> Kein Profil braucht gerade Aufmerksamkeit.</p>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </div>
        <?php
    }

    private function render_pagination($paged, $pages, $base_url) {
        if ($pages <= 1) {
            return;
        }
        $links = paginate_links(
            array(
                'base'      => add_query_arg('paged', '%#%', $base_url),
                'format'    => '',
                'current'   => $paged,
                'total'     => $pages,
                'prev_text' => '‹',
                'next_text' => '›',
            )
        );
        if ($links) {
            echo '<nav class="fm-pagination" aria-label="Seiten">' . wp_kses_post($links) . '</nav>';
        }
    }

    private function automation_task_labels() {
        return array(
            'notify_errors'            => array('Integritätsfehler melden', 'Mail, sobald die tägliche Prüfung Hinweise findet.'),
            'weekly_email'             => array('Wochenbericht senden', 'Kurze Zusammenfassung mit Qualitätswert.'),
            'weekly_backup'            => array('Wöchentliches Backup', 'Erstellt jede Woche automatisch ein Archiv, falls die automatische Sicherung unter Einstellungen › Archive ausgeschaltet ist.'),
            'backup_reminder'          => array('An fehlendes Backup erinnern', 'Hinweis im Admin und Mail, wenn das letzte Archiv älter als 14 Tage ist.'),
            'missing_photo'            => array('Fehlende Fotos melden', 'Teil des Wochenberichts.'),
            'anniversaries'            => array('Dienstjubiläen melden', 'Runde Dienstjahre (5, 10, 15 …) im Wochenbericht.'),
            'bulk_notifications'       => array('Archivierung/Wiederherstellung melden', 'Mail bei Statuswechseln von Profilen.'),
            'annual_review'            => array('Jährliche Prüfung erinnern', 'Erinnert an Profile, deren Prüfung über ein Jahr zurückliegt.'),
            'qualification_expiries'   => array('Ablaufende Qualifikationen melden', 'Fristen aus den internen Lehrgangsangaben.'),
            'service_end_reminders'    => array('Dienstende prüfen', 'Profile mit erreichtem Dienstende zur Archivierung vorschlagen.'),
            'onboarding_notifications' => array('Neue Entwürfe melden', 'Mail, wenn ein neues Profil zur Prüfung bereitsteht.'),
            'change_report'            => array('Wöchentliche Änderungen zusammenfassen', 'Liste der geänderten Profile der letzten Woche.'),
        );
    }

    public function render_automation_page() {
        if (! current_user_can(Feuer_Mannschaft_Plugin::CAP_MANAGE)) {
            return;
        }
        $s     = $this->automation_settings();
        $audit = get_option(self::AUDIT_OPTION, array());
        $saved = ! empty($_GET['saved']);
        $next_daily  = wp_next_scheduled('feuer_mannschaft_daily_audit');
        $next_weekly = wp_next_scheduled('feuer_mannschaft_weekly_report');
        $format      = get_option('date_format') . ', ' . get_option('time_format');
        ?>
        <div class="wrap feuer-mannschaft-dashboard feuer-complete-admin">
            <div class="fm-dash">
                <?php $this->render_tool_header('Mannschaft', 'Automatisierung', 'Regelmäßige Prüfungen, Berichte und Sicherungen. Alle Aufgaben sind freiwillig (Opt-in).'); ?>
                <?php if ($saved) : ?>
                    <div class="notice notice-success is-dismissible"><p>Einstellungen gespeichert.</p></div>
                <?php endif; ?>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="feuer_complete_save_automation">
                    <?php wp_nonce_field('feuer_complete_save_automation'); ?>
                    <div class="fm-dash-grid">
                        <section class="fm-panel" aria-labelledby="fm-automation-tasks">
                            <header class="fm-panel-head"><h2 id="fm-automation-tasks">Aufgaben</h2></header>
                            <div class="fm-toggles">
                                <?php foreach ($this->automation_task_labels() as $key => $label) : ?>
                                    <label class="fm-toggle">
                                        <input type="checkbox" name="<?php echo esc_attr($key); ?>" value="1" <?php checked(! empty($s[$key])); ?>>
                                        <span class="fm-toggle-copy"><strong><?php echo esc_html($label[0]); ?></strong><span class="fm-muted"><?php echo esc_html($label[1]); ?></span></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </section>
                        <div class="fm-dash-side">
                            <section class="fm-panel" aria-labelledby="fm-automation-settings">
                                <header class="fm-panel-head"><h2 id="fm-automation-settings">Einstellungen</h2></header>
                                <p class="fm-field"><label for="feuer-auto-email">Empfänger</label><input id="feuer-auto-email" class="regular-text" type="email" name="email" value="<?php echo esc_attr($s['email']); ?>"></p>
                                <p class="fm-field"><label for="feuer-auto-log-days">Log-Aufbewahrung (Tage)</label><input id="feuer-auto-log-days" type="number" min="7" max="3650" name="log_days" value="<?php echo esc_attr($s['log_days']); ?>"></p>
                                <p class="fm-field"><label for="feuer-auto-image-mb">Maximale Profilbildgröße (MB)</label><input id="feuer-auto-image-mb" type="number" min="1" max="32" name="image_max_mb" value="<?php echo esc_attr($s['image_max_mb']); ?>"></p>
                            </section>
                            <section class="fm-panel" aria-labelledby="fm-automation-schedule">
                                <header class="fm-panel-head"><h2 id="fm-automation-schedule">Zeitplan</h2></header>
                                <ul class="fm-status">
                                    <li><span class="fm-status-dot <?php echo ! empty($audit['time']) ? 'is-ok' : 'is-muted'; ?>" aria-hidden="true"></span><span class="fm-status-main"><strong>Letzte Integritätsprüfung</strong><span class="fm-muted"><?php echo ! empty($audit['time']) ? esc_html(wp_date($format, (int) $audit['time'])) : 'noch nicht ausgeführt'; ?></span></span></li>
                                    <li><span class="fm-status-dot is-muted" aria-hidden="true"></span><span class="fm-status-main"><strong>Nächste tägliche Prüfung</strong><span class="fm-muted"><?php echo $next_daily ? esc_html(wp_date($format, (int) $next_daily)) : 'nicht geplant'; ?></span></span></li>
                                    <li><span class="fm-status-dot is-muted" aria-hidden="true"></span><span class="fm-status-main"><strong>Nächster Wochenlauf</strong><span class="fm-muted"><?php echo $next_weekly ? esc_html(wp_date($format, (int) $next_weekly)) : 'nicht geplant'; ?></span></span></li>
                                </ul>
                            </section>
                        </div>
                    </div>
                    <p class="fm-form-actions"><?php submit_button('Einstellungen speichern', 'primary', 'submit', false); ?></p>
                </form>
            </div>
        </div>
        <?php
    }

    /** Old bookmarks and redirects used edit.php?post_type=…&page=…; forward them to the visible menu pages. */
    public function redirect_legacy_admin_page_urls() {
        global $pagenow;
        if ('edit.php' !== $pagenow || empty($_GET['page'])) {
            return;
        }
        $page = sanitize_key(wp_unslash($_GET['page']));
        if (! in_array($page, array('feuer-mannschaft-csv', 'feuer-mannschaft-quality', 'feuer-mannschaft-automation', 'feuer-mannschaft-readiness'), true)) {
            return;
        }
        $args = array_map('sanitize_text_field', array_filter(wp_unslash($_GET), 'is_scalar'));
        unset($args['post_type']);
        wp_safe_redirect(add_query_arg(array_map('rawurlencode', $args), admin_url('admin.php')));
        exit;
    }

    private function render_admin_result($result) {
        if (! is_array($result)) {
            return;
        }
        delete_transient(self::IMPORT_TRANSIENT . get_current_user_id() . '_result');
        printf('<div class="notice notice-%s is-dismissible"><p>%s</p></div>', empty($result['error']) ? 'success' : 'error', esc_html($result['message'] ?? ''));
        if (! empty($result['details'])) {
            echo '<details><summary>Details</summary><ul>';
            foreach ($result['details'] as $detail) {
                echo '<li>' . esc_html($detail) . '</li>';
            } echo '</ul></details>';
        }
    }
}
