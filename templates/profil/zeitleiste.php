<?php
/**
 * Template Name: Zeitleistenprofil
 * Beschreibung: Großes Foto links, rechts Name und Werdegang als Zeitleiste (Eintritt, Ausbildung, Lehrgänge, Heute).
 * @package Feuer_Mannschaft
 * @author  Walter Färber <https://wdmin.com>
 */

if (! defined('ABSPATH')) {
    exit;
}

// Foto, Kontakt, Navigation und weitere Mitglieder kommen unverändert aus dem Standardprofil.
$profile_timeline = $this->get_single_timeline($detail_rows);

require __DIR__ . '/standard.php';
