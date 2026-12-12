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
?>
<p<?php echo ! empty($class_name) ? ' class="' . esc_attr($class_name) . '"' : ''; ?>><?php echo esc_html($message); ?></p>
