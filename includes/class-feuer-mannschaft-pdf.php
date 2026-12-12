<?php
/**
 * Feuer-Mannschaft · Entwickelt von Walter Färber · https://wdmin.com
 *
 * Kleiner, abhängigkeitsfreier PDF-Schreiber für einfache Textdokumente
 * (A4, Helvetica, Umlaute über WinAnsiEncoding, anklickbare Links, Seitenumbruch).
 *
 * @package Feuer_Mannschaft
 * @author  Walter Färber <https://wdmin.com>
 */

if (! defined('ABSPATH')) {
    exit;
}

final class Feuer_Mannschaft_Pdf {
    const PAGE_WIDTH  = 595.28;
    const PAGE_HEIGHT = 841.89;
    const MARGIN      = 62.0;
    const FOOTER_Y    = 36.0;

    /** Helvetica / Helvetica-Bold glyph widths (1/1000 em) for WinAnsi codes 32–255. */
    const WIDTHS_REGULAR = '278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584,761,556,0,222,556,333,1000,556,556,333,1000,667,333,1000,0,611,0,0,222,222,333,333,350,556,1000,333,1000,500,333,944,0,500,667,278,333,556,556,556,556,260,556,333,737,370,556,584,333,737,333,400,584,333,333,333,556,537,278,333,333,365,556,834,834,834,611,667,667,667,667,667,667,1000,722,667,667,667,667,278,278,278,278,722,722,778,778,778,778,778,584,778,722,722,722,722,667,667,611,556,556,556,556,556,556,889,500,556,556,556,556,278,278,278,278,556,556,556,556,556,556,556,584,611,556,556,556,556,500,556,500';
    const WIDTHS_BOLD    = '278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584,761,556,0,278,556,500,1000,556,556,333,1000,667,333,1000,0,611,0,0,278,278,500,500,350,556,1000,333,1000,556,333,944,0,500,667,278,333,556,556,556,556,280,556,333,737,370,556,584,333,737,333,400,584,333,333,333,611,556,278,333,333,365,556,834,834,834,611,722,722,722,722,722,722,1000,722,667,667,667,667,278,278,278,278,722,722,778,778,778,778,778,584,778,722,722,722,722,667,667,611,556,556,556,556,556,556,889,556,556,556,556,556,278,278,278,278,611,611,611,611,611,611,611,584,611,611,611,611,611,556,611,556';

    /** @var array<int, string> */
    private $pages = array();
    /** @var array<int, array<int, array{0: float, 1: float, 2: float, 3: float, 4: string}>> */
    private $links = array();
    /** @var float */
    private $y = 0.0;
    /** @var array<string, array<int, int>> */
    private $widths = array();
    /** @var string */
    private $title;
    /** @var string */
    private $footer = '';
    /** @var string */
    private $producer = '';

    public function __construct($title = '') {
        $this->title  = (string) $title;
        $this->widths = array(
            'F1' => array_map('intval', explode(',', self::WIDTHS_REGULAR)),
            'F2' => array_map('intval', explode(',', self::WIDTHS_BOLD)),
        );
        $this->add_page();
    }

    /** Text printed at the bottom of every page; "{page}" and "{pages}" are replaced. */
    public function set_footer($text) {
        $this->footer = (string) $text;
    }

    public function set_producer($text) {
        $this->producer = (string) $text;
    }

    public function space($points) {
        $this->y -= (float) $points;
    }

    /**
     * Writes a wrapped paragraph.
     *
     * @param array{size?: float, bold?: bool, gray?: bool, indent?: float, align?: string, url?: string, leading?: float} $options
     */
    public function text($text, $options = array()) {
        $size    = isset($options['size']) ? (float) $options['size'] : 10.5;
        $font    = ! empty($options['bold']) ? 'F2' : 'F1';
        $indent  = isset($options['indent']) ? (float) $options['indent'] : 0.0;
        $leading = isset($options['leading']) ? (float) $options['leading'] : $size * 1.42;
        $align   = isset($options['align']) ? (string) $options['align'] : 'left';
        $url     = isset($options['url']) ? (string) $options['url'] : '';
        $color   = ! empty($options['gray']) ? '0.35 0.35 0.38 rg' : ('' !== $url ? '0.62 0.07 0.07 rg' : '0.1 0.1 0.12 rg');
        $width   = self::PAGE_WIDTH - (2 * self::MARGIN) - $indent;

        foreach (preg_split('/\r\n|\r|\n/', (string) $text) as $paragraph) {
            $lines = $this->wrap($paragraph, $font, $size, $width);
            foreach ($lines as $line) {
                $this->ensure_space($leading);
                $this->y -= $leading;
                $line_width = $this->string_width($line, $font, $size);
                $x = self::MARGIN + $indent;
                if ('right' === $align) {
                    $x = self::PAGE_WIDTH - self::MARGIN - $line_width;
                }
                $this->write_line($x, $this->y + ($leading - $size) / 2, $line, $font, $size, $color);
                if ('' !== $url) {
                    $base = $this->y + ($leading - $size) / 2;
                    $this->pages[$this->page_index()] .= sprintf("0.62 0.07 0.07 RG 0.6 w %.2F %.2F m %.2F %.2F l S\n", $x, $base - 1.6, $x + $line_width, $base - 1.6);
                    $this->links[$this->page_index()][] = array($x, $base - 3, $x + $line_width, $base + $size, $url);
                }
            }
        }
    }

    public function heading($text, $size = 15.0) {
        $this->text($text, array('size' => $size, 'bold' => true, 'leading' => $size * 1.35));
    }

    /** Label on the left, value on the right of a fixed column. */
    public function row($label, $value, $url = '') {
        $label_width = 132.0;
        $size        = 10.0;
        $leading     = $size * 1.45;
        $value_width = self::PAGE_WIDTH - (2 * self::MARGIN) - $label_width;
        $lines       = $this->wrap((string) $value, 'F1', $size, $value_width);

        $this->ensure_space($leading * count($lines));
        $first = true;
        foreach ($lines as $line) {
            $this->y -= $leading;
            $base = $this->y + ($leading - $size) / 2;
            if ($first) {
                $this->write_line(self::MARGIN, $base, (string) $label, 'F2', $size, '0.1 0.1 0.12 rg');
                $first = false;
            }
            $x = self::MARGIN + $label_width;
            $this->write_line($x, $base, $line, 'F1', $size, '' !== $url ? '0.62 0.07 0.07 rg' : '0.1 0.1 0.12 rg');
            if ('' !== $url) {
                $line_width = $this->string_width($line, 'F1', $size);
                $this->pages[$this->page_index()] .= sprintf("0.62 0.07 0.07 RG 0.6 w %.2F %.2F m %.2F %.2F l S\n", $x, $base - 1.6, $x + $line_width, $base - 1.6);
                $this->links[$this->page_index()][] = array($x, $base - 3, $x + $line_width, $base + $size, $url);
            }
        }
    }

    /** Bullet item with an optional gray detail line. */
    public function bullet($text, $detail = '') {
        $size = 10.5;
        $this->ensure_space($size * 1.42 * 2);
        $marker_y = $this->y - ($size * 1.42) + (($size * 1.42) - $size) / 2 + $size * 0.32;
        $this->pages[$this->page_index()] .= sprintf("0.62 0.07 0.07 rg %.2F %.2F 3.2 3.2 re f\n", self::MARGIN + 3, $marker_y);
        $this->text($text, array('size' => $size, 'bold' => true, 'indent' => 16));
        if ('' !== trim((string) $detail)) {
            $this->text($detail, array('size' => 9.5, 'gray' => true, 'indent' => 16, 'leading' => 13.2));
        }
        $this->space(3);
    }

    /** Thin horizontal line across the text column. */
    public function rule($gap = 10.0) {
        $this->ensure_space($gap * 2);
        $this->y -= $gap;
        $this->pages[$this->page_index()] .= sprintf("0.82 0.82 0.85 RG 0.7 w %.2F %.2F m %.2F %.2F l S\n", self::MARGIN, $this->y, self::PAGE_WIDTH - self::MARGIN, $this->y);
        $this->y -= $gap;
    }

    /** Red accent bar at the top of the current page. */
    public function accent_bar() {
        $this->pages[$this->page_index()] .= sprintf("0.62 0.07 0.07 rg 0 %.2F %.2F 6 re f\n", self::PAGE_HEIGHT - 6, self::PAGE_WIDTH);
    }

    /** Returns the complete PDF file as a binary string. */
    public function output() {
        $page_count = count($this->pages);
        $objects    = array();
        // 1 catalog, 2 pages, 3 font regular, 4 font bold, 5 info, then per page: page, content, annots.
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $info = '<< /Title ' . $this->pdf_string($this->title) . ' /Producer ' . $this->pdf_string($this->producer) . ' /Creator ' . $this->pdf_string('Feuer-Mannschaft') . ' /CreationDate ' . $this->pdf_string('D:' . gmdate('YmdHis') . 'Z') . ' >>';
        $objects[5] = $info;

        $next  = 6;
        $kids  = array();
        foreach ($this->pages as $index => $content) {
            $page_id    = $next++;
            $content_id = $next++;
            $kids[]     = $page_id . ' 0 R';

            if ('' !== $this->footer) {
                $footer   = strtr($this->footer, array('{page}' => (string) ($index + 1), '{pages}' => (string) $page_count));
                $content .= sprintf("0.82 0.82 0.85 RG 0.5 w %.2F %.2F m %.2F %.2F l S\n", self::MARGIN, self::FOOTER_Y + 12, self::PAGE_WIDTH - self::MARGIN, self::FOOTER_Y + 12);
                $content .= $this->line_command(self::MARGIN, self::FOOTER_Y, $footer, 'F1', 8.0, '0.45 0.45 0.48 rg');
            }

            $annot_refs = array();
            foreach (isset($this->links[$index]) ? $this->links[$index] : array() as $link) {
                $annot_id     = $next++;
                $annot_refs[] = $annot_id . ' 0 R';
                $objects[$annot_id] = sprintf(
                    '<< /Type /Annot /Subtype /Link /Rect [%.2F %.2F %.2F %.2F] /Border [0 0 0] /A << /S /URI /URI %s >> >>',
                    $link[0],
                    $link[1],
                    $link[2],
                    $link[3],
                    $this->pdf_string($this->ascii_url($link[4]))
                );
            }

            $objects[$page_id] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . sprintf('%.2F %.2F', self::PAGE_WIDTH, self::PAGE_HEIGHT) . '] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $content_id . ' 0 R' . ($annot_refs ? ' /Annots [' . implode(' ', $annot_refs) . ']' : '') . ' >>';
            $objects[$content_id] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "endstream";
        }

        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $page_count . ' >>';
        ksort($objects);

        $pdf     = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = array();
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xref_offset = strlen($pdf);
        $size        = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 " . $size . "\n0000000000 65535 f \n";
        for ($id = 1; $id < $size; $id++) {
            $pdf .= isset($offsets[$id]) ? sprintf("%010d 00000 n \n", $offsets[$id]) : "0000000000 65535 f \n";
        }
        $pdf .= "trailer\n<< /Size " . $size . " /Root 1 0 R /Info 5 0 R >>\nstartxref\n" . $xref_offset . "\n%%EOF\n";

        return $pdf;
    }

    /** UTF-8 to Windows-1252 (the encoding of the built-in PDF fonts). */
    public static function to_win1252($text) {
        $text = str_replace(array("\xE2\x80\x8B", "\xC2\xA0"), array('', ' '), (string) $text);
        if (function_exists('mb_convert_encoding')) {
            $converted = @mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
            if (is_string($converted)) {
                return $converted;
            }
        }
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
            if (is_string($converted)) {
                return $converted;
            }
        }

        return (string) preg_replace('/[^\x20-\x7E]/', '?', strtr($text, array('ä' => "\xE4", 'ö' => "\xF6", 'ü' => "\xFC", 'Ä' => "\xC4", 'Ö' => "\xD6", 'Ü' => "\xDC", 'ß' => "\xDF", '–' => '-', '„' => '"', '“' => '"')));
    }

    /** Width of a UTF-8 string in points. */
    public function string_width($text, $font = 'F1', $size = 10.5) {
        $encoded = self::to_win1252($text);
        $width   = 0;
        $table   = $this->widths[$font];
        $length  = strlen($encoded);
        for ($i = 0; $i < $length; $i++) {
            $code   = ord($encoded[$i]);
            $width += $code >= 32 ? (int) $table[$code - 32] : 0;
        }

        return $width * $size / 1000;
    }

    /**
     * Breaks one paragraph into lines that fit the width (long words are split).
     *
     * @return array<int, string>
     */
    public function wrap($text, $font, $size, $width) {
        $words = preg_split('/\s+/u', trim((string) $text));
        $lines = array();
        $line  = '';
        foreach ($words ?: array() as $word) {
            if ('' === $word) {
                continue;
            }
            while ($this->string_width($word, $font, $size) > $width && function_exists('mb_substr')) {
                $cut = mb_strlen($word);
                while ($cut > 1 && $this->string_width(mb_substr($word, 0, $cut), $font, $size) > $width) {
                    $cut--;
                }
                if ('' !== $line) {
                    $lines[] = $line;
                    $line    = '';
                }
                $lines[] = mb_substr($word, 0, $cut);
                $word    = mb_substr($word, $cut);
            }
            $candidate = '' === $line ? $word : $line . ' ' . $word;
            if ('' !== $line && $this->string_width($candidate, $font, $size) > $width) {
                $lines[] = $line;
                $line    = $word;
            } else {
                $line = $candidate;
            }
        }
        $lines[] = $line;

        return $lines;
    }

    private function add_page() {
        $this->pages[] = '';
        $this->links[] = array();
        $this->y       = self::PAGE_HEIGHT - self::MARGIN;
    }

    private function page_index() {
        return count($this->pages) - 1;
    }

    private function ensure_space($height) {
        if ($this->y - $height < self::FOOTER_Y + 28) {
            $this->add_page();
        }
    }

    private function write_line($x, $y, $text, $font, $size, $color) {
        $this->pages[$this->page_index()] .= $this->line_command($x, $y, $text, $font, $size, $color);
    }

    private function line_command($x, $y, $text, $font, $size, $color) {
        return sprintf("BT %s /%s %.2F Tf %.2F %.2F Td %s Tj ET\n", $color, $font, $size, $x, $y, $this->pdf_string($text));
    }

    private function pdf_string($text) {
        $encoded = self::to_win1252($text);

        return '(' . strtr($encoded, array('\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ')) . ')';
    }

    /** Link targets must be 7-bit: percent-encode everything else (e.g. umlauts in paths). */
    private function ascii_url($url) {
        return (string) preg_replace_callback(
            '/[^\x21-\x7E]/',
            static function ($match) {
                return rawurlencode($match[0]);
            },
            (string) $url
        );
    }
}
