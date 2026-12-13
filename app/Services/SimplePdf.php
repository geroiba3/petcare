<?php

namespace App\Services;

/**
 * Generador de PDF mínimo (texto y rectángulos, A4, fuente Helvetica).
 * No necesita librerías externas ni extensiones de PHP.
 */
class SimplePdf
{
    public const W = 595.0;
    public const H = 842.0;

    // Anchos de Helvetica para los caracteres 32 a 126 (unidades de 1/1000 de em).
    private const WIDTHS = [
        278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,
        556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,
        1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,
        667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,
        333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,
        556,556,333,500,278,556,500,722,500,500,500,334,260,334,584,
    ];

    private array $pages = [];
    private string $cur = '';

    public function addPage(): void
    {
        if ($this->cur !== '' || $this->pages) {
            $this->pages[] = $this->cur;
        }
        $this->cur = '';
    }

    public function pageCount(): int
    {
        return count($this->pages) + 1;
    }

    /** y se mide desde arriba de la hoja. */
    public function text(float $x, float $y, string $s, float $size = 11, bool $bold = false, array $rgb = [0, 0, 0]): void
    {
        $this->cur .= sprintf(
            "BT /%s %.2F Tf %.3F %.3F %.3F rg %.2F %.2F Td (%s) Tj ET\n",
            $bold ? 'F2' : 'F1', $size, $rgb[0], $rgb[1], $rgb[2], $x, self::H - $y, $this->enc($s)
        );
    }

    public function rect(float $x, float $y, float $w, float $h, array $rgb): void
    {
        $this->cur .= sprintf("%.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f\n", $rgb[0], $rgb[1], $rgb[2], $x, self::H - $y - $h, $w, $h);
    }

    public function line(float $x1, float $y1, float $x2, float $y2, array $rgb = [0.85, 0.85, 0.85]): void
    {
        $this->cur .= sprintf("%.3F %.3F %.3F RG 0.6 w %.2F %.2F m %.2F %.2F l S\n", $rgb[0], $rgb[1], $rgb[2], $x1, self::H - $y1, $x2, self::H - $y2);
    }

    public function width(string $s, float $size, bool $bold = false): float
    {
        $w = 0;
        $s = $this->latin1($s);
        for ($i = 0, $n = strlen($s); $i < $n; $i++) {
            $c = ord($s[$i]);
            $w += ($c >= 32 && $c <= 126) ? self::WIDTHS[$c - 32] : 556;
        }
        return $w * $size / 1000 * ($bold ? 1.07 : 1.0);
    }

    /** Parte un texto en líneas que entren en $maxW. */
    public function wrap(string $s, float $size, float $maxW, bool $bold = false): array
    {
        $lines = [];
        foreach (preg_split('/\R/u', $s) as $para) {
            $cur = '';
            foreach (preg_split('/\s+/u', trim($para)) as $word) {
                if ($word === '') {
                    continue;
                }
                $try = $cur === '' ? $word : $cur . ' ' . $word;
                if ($this->width($try, $size, $bold) <= $maxW) {
                    $cur = $try;
                    continue;
                }
                if ($cur !== '') {
                    $lines[] = $cur;
                }
                // palabra más larga que la línea: se corta
                while ($this->width($word, $size, $bold) > $maxW && mb_strlen($word) > 1) {
                    $k = mb_strlen($word);
                    while ($k > 1 && $this->width(mb_substr($word, 0, $k), $size, $bold) > $maxW) {
                        $k--;
                    }
                    $lines[] = mb_substr($word, 0, $k);
                    $word = mb_substr($word, $k);
                }
                $cur = $word;
            }
            $lines[] = $cur;
        }
        return $lines;
    }

    private function latin1(string $s): string
    {
        $s = str_replace(['–', '—', '“', '”', '‘', '’', '…', '•'], ['-', '-', '"', '"', "'", "'", '...', '-'], $s);
        $r = @iconv('UTF-8', 'CP1252//TRANSLIT//IGNORE', $s);
        return $r === false ? preg_replace('/[^\x20-\x7E]/', '?', $s) : $r;
    }

    private function enc(string $s): string
    {
        return str_replace(['\\', '(', ')', "\r"], ['\\\\', '\\(', '\\)', ''], $this->latin1($s));
    }

    public function output(?string $pie = null): string
    {
        $pages = $this->pages;
        $pages[] = $this->cur;

        if ($pie !== null) {
            $total = count($pages);
            foreach ($pages as $i => $content) {
                $this->cur = '';
                $this->line(50, self::H - 44, self::W - 50, self::H - 44);
                $this->text(50, self::H - 30, $pie, 8, false, [0.45, 0.47, 0.5]);
                $etiqueta = 'Página ' . ($i + 1) . ' de ' . $total;
                $this->text(self::W - 50 - $this->width($etiqueta, 8), self::H - 30, $etiqueta, 8, false, [0.45, 0.47, 0.5]);
                $pages[$i] = $content . $this->cur;
            }
            $this->cur = '';
        }

        $objs = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        $n = 5;
        foreach ($pages as $content) {
            $kids[] = $n . ' 0 R';
            $objs[$n] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . ($n + 1) . ' 0 R >>';
            $objs[$n + 1] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream";
            $n += 2;
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        ksort($objs);

        $out = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objs as $i => $body) {
            $offsets[$i] = strlen($out);
            $out .= $i . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($out);
        $max = max(array_keys($objs));
        $out .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $out .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $out .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
        return $out;
    }
}
