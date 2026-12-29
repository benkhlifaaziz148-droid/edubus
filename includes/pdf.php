<?php
/** Générateur PDF minimal : A4, Helvetica, WinAnsi (accents français), pages multiples, tableaux. */
class EbPdf {
    private const W = 595.28;
    private const H = 841.89;
    private const M = 50.0;
    // Largeurs Helvetica (1/1000 em) pour les codes 32 à 126.
    private const WIDTHS = [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584];

    private array $pages = [];
    private float $y = 0;

    public function __construct() {
        $this->addPage();
    }

    private function addPage(): void {
        $this->pages[] = '';
        $this->y = self::H - self::M;
    }

    public static function encode(string $s): string {
        $s = strtr($s, ["\t" => ' ', "\r" => '', '→' => '->', '≥' => '>=', '≤' => '<=']);
        $out = @mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        return $out === false ? '' : $out;
    }

    private static function width(string $s, float $size, bool $bold): float {
        // Les lettres accentuées ont la largeur de leur lettre de base.
        static $base = null;
        if ($base === null) {
            $base = array_fill(0, 256, 556);
            foreach (self::WIDTHS as $i => $w) {
                $base[$i + 32] = $w;
            }
            $map = ['A' => [192,197], 'C' => [199,199], 'E' => [200,203], 'I' => [204,207], 'N' => [209,209], 'O' => [210,214],
                    'U' => [217,220], 'a' => [224,229], 'c' => [231,231], 'e' => [232,235], 'n' => [241,241], 'o' => [242,246], 'u' => [249,252]];
            foreach ($map as $l => [$from, $to]) {
                for ($c = $from; $c <= $to; $c++) {
                    $base[$c] = $base[ord($l)];
                }
            }
            for ($c = 236; $c <= 239; $c++) {
                $base[$c] = 278;
            }
            foreach ([145 => 222, 146 => 222, 147 => 333, 148 => 333, 133 => 1000, 151 => 1000, 156 => 944, 140 => 1000, 149 => 350] as $c => $w) {
                $base[$c] = $w;
            }
        }
        $total = 0;
        for ($i = 0, $n = strlen($s); $i < $n; $i++) {
            $total += $base[ord($s[$i])];
        }
        return $total * $size / 1000 * ($bold ? 1.07 : 1);
    }

    private static function wrap(string $s, float $size, bool $bold, float $max): array {
        $lines = [];
        $line = '';
        foreach (explode(' ', $s) as $word) {
            while (self::width($word, $size, $bold) > $max && strlen($word) > 1) { // mot plus long que la ligne
                $cut = strlen($word);
                while ($cut > 1 && self::width(substr($word, 0, $cut), $size, $bold) > $max) {
                    $cut--;
                }
                if ($line !== '') {
                    $lines[] = $line;
                    $line = '';
                }
                $lines[] = substr($word, 0, $cut);
                $word = substr($word, $cut);
            }
            $try = $line === '' ? $word : "$line $word";
            if (self::width($try, $size, $bold) > $max) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $try;
            }
        }
        $lines[] = $line;
        return $lines;
    }

    private function put(string $txt, float $x, float $y, float $size, string $font): void {
        $txt = strtr($txt, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);
        $this->pages[count($this->pages) - 1] .= sprintf("BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n", $font, $size, $x, $y, $txt);
    }

    /** $style : '' | 'B' | 'I' ; $align : 'L' | 'C' */
    public function text(string $utf8, float $size = 11, string $style = '', string $align = 'L', float $after = 6): void {
        $bold = $style === 'B';
        $font = ['' => 'F1', 'B' => 'F2', 'I' => 'F3'][$style];
        $max = self::W - 2 * self::M;
        foreach (explode("\n", self::encode($utf8)) as $para) {
            foreach (self::wrap(trim($para), $size, $bold, $max) as $line) {
                if ($this->y - $size * 1.4 < self::M) {
                    $this->addPage();
                }
                $this->y -= $size * 1.4;
                $x = self::M + ($align === 'C' ? ($max - self::width($line, $size, $bold)) / 2 : 0);
                $this->put($line, $x, $this->y, $size, $font);
            }
        }
        $this->y -= $after;
    }

    public function table(array $head, array $rows, float $size = 8): void {
        $n = max(1, count($head));
        $cw = (self::W - 2 * self::M) / $n;
        $draw = function (array $cells, bool $bold) use ($n, $cw, $size) {
            $cells = array_pad(array_slice(array_values($cells), 0, $n), $n, '');
            $wrapped = [];
            $lines = 1;
            foreach ($cells as $c) {
                $w = self::wrap(str_replace("\n", ' ', self::encode((string)$c)), $size, $bold, $cw - 6);
                $wrapped[] = $w;
                $lines = max($lines, count($w));
            }
            $h = $lines * $size * 1.25 + 6;
            if ($this->y - $h < self::M) {
                $this->addPage();
            }
            foreach ($wrapped as $i => $w) {
                $x = self::M + $i * $cw;
                $this->pages[count($this->pages) - 1] .= sprintf("0.7 G 0.5 w %.2F %.2F %.2F %.2F re S\n", $x, $this->y - $h, $cw, $h);
                foreach ($w as $k => $line) {
                    $this->put($line, $x + 3, $this->y - ($k + 1) * $size * 1.25 - 1, $size, $bold ? 'F2' : 'F1');
                }
            }
            $this->y -= $h;
        };
        $draw($head, true);
        foreach ($rows as $r) {
            $draw($r, false);
        }
        $this->y -= 10;
    }

    public function output(): string {
        $objs = [1 => '<< /Type /Catalog /Pages 2 0 R >>'];
        foreach (['Helvetica', 'Helvetica-Bold', 'Helvetica-Oblique'] as $i => $f) {
            $objs[3 + $i] = "<< /Type /Font /Subtype /Type1 /BaseFont /$f /Encoding /WinAnsiEncoding >>";
        }
        $kids = '';
        $id = 6;
        foreach ($this->pages as $content) {
            $objs[$id] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Contents %d 0 R /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R >> >> >>', self::W, self::H, $id + 1);
            $objs[$id + 1] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "endstream";
            $kids .= "$id 0 R ";
            $id += 2;
        }
        $objs[2] = "<< /Type /Pages /Kids [ $kids] /Count " . count($this->pages) . ' >>';
        ksort($objs);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $xref = '';
        foreach ($objs as $n => $o) {
            $xref .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= "$n 0 obj\n$o\nendobj\n";
        }
        $start = strlen($pdf);
        $size = count($objs) + 1;
        return $pdf . "xref\n0 $size\n0000000000 65535 f \n$xref" . "trailer\n<< /Size $size /Root 1 0 R >>\nstartxref\n$start\n%%EOF\n";
    }
}

function eb_course_pdf(string $titre, string $description, string $contenu): string {
    $pdf = new EbPdf();
    $pdf->text($titre, 18, 'B', 'C', 10);
    if ($description !== '') {
        $pdf->text($description, 12, 'I', 'C', 14);
    }
    $contenu = preg_replace(['/^#+\s*/m', '/\*\*|__/', '/^\*\s+/m'], ['', '', '- '], $contenu);
    foreach (preg_split('/\n+/', trim($contenu)) as $p) {
        if (trim($p) !== '') {
            $pdf->text($p, 11);
        }
    }
    return $pdf->output();
}

/** $sections = [[titre, entêtes, lignes], ...] */
function eb_report_pdf(string $titre, string $periode, array $sections): string {
    $pdf = new EbPdf();
    $pdf->text($titre, 18, 'B', 'C');
    $pdf->text($periode, 11, 'I', 'C', 14);
    foreach ($sections as [$nom, $head, $rows]) {
        $pdf->text($nom, 13, 'B');
        if ($rows) {
            $pdf->table($head, $rows);
        } else {
            $pdf->text('Aucune donnée sur cette période.', 10, 'I', 'L', 12);
        }
    }
    return $pdf->output();
}
