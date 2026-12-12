<?php
/**
 * Minimal WordPress stand-ins so plugin classes can be loaded and their pure
 * helpers tested without a WordPress installation. Not shipped in the release ZIP.
 * @package Feuer_Mannschaft
 * @author  Walter Färber <https://wdmin.com>
 */
error_reporting(E_ALL);
set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

define('ABSPATH', sys_get_temp_dir() . '/fm-wp/');
define('FEUER_MANNSCHAFT_TEST_ROOT', dirname(__DIR__));
define('FEUER_MANNSCHAFT_VERSION', 'test');
define('FEUER_MANNSCHAFT_PLUGIN_DIR', FEUER_MANNSCHAFT_TEST_ROOT . '/');
define('FEUER_MANNSCHAFT_PLUGIN_URL', 'https://example.test/wp-content/plugins/feuer-mannschaft/');
define('FEUER_MANNSCHAFT_PLUGIN_FILE', FEUER_MANNSCHAFT_TEST_ROOT . '/feuer-mannschaft.php');
define('FEUER_MANNSCHAFT_UPDATE_BASE_URL', 'https://example.test/');
define('FEUER_MANNSCHAFT_UPDATE_METADATA_URL', 'https://example.test/update.json');
define('FEUER_MANNSCHAFT_UPDATE_PACKAGE_URL', 'https://example.test/latest.zip');
foreach (array('MINUTE_IN_SECONDS' => 60, 'HOUR_IN_SECONDS' => 3600, 'DAY_IN_SECONDS' => 86400, 'WEEK_IN_SECONDS' => 604800, 'MONTH_IN_SECONDS' => 2592000, 'YEAR_IN_SECONDS' => 31536000, 'KB_IN_BYTES' => 1024, 'MB_IN_BYTES' => 1048576) as $name => $value) {
    define($name, $value);
}

$GLOBALS['fm_test_options'] = array();

function add_action() {}
function add_filter() {}
function remove_action() {}
function remove_filter() {}
function add_shortcode() {}
function remove_shortcode() {}
function register_activation_hook() {}
function register_deactivation_hook() {}
function do_action() {}
function apply_filters($hook, $value) { return $value; }
function __($text) { return $text; }
function esc_html($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function esc_attr($text) { return esc_html($text); }
function esc_url($url) { return esc_html($url); }
function esc_textarea($text) { return esc_html($text); }
function esc_html__($text) { return esc_html($text); }
function wp_kses_post($html) { return $html; }
function absint($value) { return abs((int) $value); }
function sanitize_key($key) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $key)); }
function sanitize_text_field($text) { return trim(preg_replace('/[\r\n\t ]+/', ' ', strip_tags((string) $text))); }
function sanitize_html_class($class) { return preg_replace('/[^A-Za-z0-9_-]/', '', (string) $class); }
function sanitize_title($title) { return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(remove_accents((string) $title))), '-'); }
function sanitize_file_name($name) { return preg_replace('/[^A-Za-z0-9._-]/', '', (string) $name); }
function wp_strip_all_tags($text) { return trim(strip_tags((string) $text)); }
function remove_accents($text) { return strtr((string) $text, array('ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'Ä' => 'A', 'Ö' => 'O', 'Ü' => 'U', 'ß' => 'ss', 'é' => 'e')); }
function wp_date($format, $timestamp = null) { return gmdate($format, null === $timestamp ? time() : $timestamp); }
function get_option($name, $default = false) { return $GLOBALS['fm_test_options'][$name] ?? ($name === 'date_format' ? 'd.m.Y' : ($name === 'time_format' ? 'H:i' : $default)); }
function number_format_i18n($number) { return number_format((float) $number, 0, ',', '.'); }
function human_time_diff($from, $to) { $d = abs($to - $from); return $d < 3600 ? round($d / 60) . ' Min.' : ($d < 86400 ? round($d / 3600) . ' Std.' : round($d / 86400) . ' Tagen'); }
function admin_url($path = '') { return 'https://example.test/wp-admin/' . ltrim($path, '/'); }
function wp_parse_url($url, $component = -1) { return parse_url($url, $component); }
function wp_parse_args($args, $defaults = array()) { return array_merge($defaults, (array) $args); }
function plugin_dir_path($file) { return dirname($file) . '/'; }
function plugin_dir_url($file) { return FEUER_MANNSCHAFT_PLUGIN_URL; }
function wp_nonce_field() { echo '<input type="hidden" name="_wpnonce" value="test">'; }
function submit_button($text = '', $type = '', $name = 'submit') { echo '<button type="submit" name="' . esc_attr($name) . '">' . esc_html($text) . '</button>'; }
function checked($checked, $current = true) { if ((string) $checked === (string) $current) { echo ' checked="checked"'; } }
function selected($selected, $current = true) { if ((string) $selected === (string) $current) { echo ' selected="selected"'; } }
function esc_js($text) { return addslashes((string) $text); }
function wp_nonce_url($url) { return $url . '&_wpnonce=test'; }
function add_query_arg($args, $url) { return $url . '?' . http_build_query($args); }

require_once FEUER_MANNSCHAFT_TEST_ROOT . '/includes/class-feuer-mannschaft-logger.php';
require_once FEUER_MANNSCHAFT_TEST_ROOT . '/includes/class-feuer-mannschaft-mentions.php';
require_once FEUER_MANNSCHAFT_TEST_ROOT . '/includes/class-feuer-mannschaft-backup-manager.php';
require_once FEUER_MANNSCHAFT_TEST_ROOT . '/includes/class-feuer-mannschaft-updater.php';
require_once FEUER_MANNSCHAFT_TEST_ROOT . '/includes/class-feuer-mannschaft-pdf.php';
require_once FEUER_MANNSCHAFT_TEST_ROOT . '/includes/class-feuer-mannschaft-deletion-report.php';
require_once FEUER_MANNSCHAFT_TEST_ROOT . '/includes/class-feuer-mannschaft-plugin.php';
require_once FEUER_MANNSCHAFT_TEST_ROOT . '/includes/class-feuer-mannschaft-toolkit.php';
require_once FEUER_MANNSCHAFT_TEST_ROOT . '/includes/class-feuer-mannschaft-complete.php';

/** Creates an object without running its constructor (no hooks, no database). */
function fm_test_instance($class) {
    return (new ReflectionClass($class))->newInstanceWithoutConstructor();
}

/** Calls a private or protected method. */
function fm_test_call($object, $method, ...$args) {
    $reflection = new ReflectionMethod($object, $method);
    if (PHP_VERSION_ID < 80100) {
        $reflection->setAccessible(true); // Ab PHP 8.1 unnötig, ab 8.5 veraltet.
    }
    return $reflection->invoke($object, ...$args);
}
