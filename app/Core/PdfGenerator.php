<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Pure-PHP PDF 1.4 generator (no external dependencies required).
 * Supports single-page academic PDFs and multi-page structured Manuals.
 */
final class PdfGenerator
{
    public static function generateAcademicPdf(
        string $title,
        string $authors,
        string $department,
        string $year,
        string $handle,
        array $paragraphs
    ): string {
        $lines = [];
        $lines[] = ['font' => 'F2', 'size' => 11, 'text' => 'UNIVERSIDAD NACIONAL GUILLERMO BROWN (UNaB)'];
        $lines[] = ['font' => 'F1', 'size' => 9,  'text' => 'Repositorio Institucional Digital UNaB — DSpace 10.x'];
        $lines[] = ['font' => 'F1', 'size' => 9,  'text' => str_repeat('-', 78)];
        $lines[] = ['font' => 'F2', 'size' => 14, 'text' => ''];

        foreach (self::wrapText($title, 62) as $tLine) {
            $lines[] = ['font' => 'F2', 'size' => 13, 'text' => $tLine];
        }
        $lines[] = ['font' => 'F1', 'size' => 10, 'text' => ''];
        foreach (self::wrapText('Autor(es): ' . $authors, 78) as $aLine) {
            $lines[] = ['font' => 'F1', 'size' => 10, 'text' => $aLine];
        }
        foreach (self::wrapText('Unidad Academica: ' . $department, 78) as $dLine) {
            $lines[] = ['font' => 'F1', 'size' => 10, 'text' => $dLine];
        }
        $lines[] = ['font' => 'F1', 'size' => 10, 'text' => 'Ano de publicacion: ' . $year . '  |  Handle: ' . $handle];
        $lines[] = ['font' => 'F1', 'size' => 9,  'text' => str_repeat('-', 78)];
        $lines[] = ['font' => 'F1', 'size' => 10, 'text' => ''];

        foreach ($paragraphs as $para) {
            foreach (self::wrapText($para, 82) as $pLine) {
                $lines[] = ['font' => 'F1', 'size' => 10, 'text' => $pLine];
            }
            $lines[] = ['font' => 'F1', 'size' => 10, 'text' => ''];
        }

        $stream = "BT\n";
        $y = 780;
        foreach ($lines as $entry) {
            if ($y < 55) {
                break;
            }
            $txt = self::pdfEscape($entry['text']);
            $stream .= sprintf("/%s %d Tf\n1 0 0 1 54 %d Tm\n(%s) Tj\n", $entry['font'], $entry['size'], $y, $txt);
            $y -= ($entry['size'] >= 13 ? 18 : 14);
        }
        $stream .= "ET\n";

        return self::assemblePdf([$stream]);
    }

    /**
     * Generates a multi-page A4 PDF manual from structured blocks:
     * [['type' => 'h1'|'h2'|'p'|'bullets'|'code', 'text' => string|string[]], ...]
     */
    public static function generateManualPdf(string $docTitle, string $docSubtitle, array $blocks): string
    {
        $pages = [];

        // Cover banner on Page 1
        $stream = "0.043 0.145 0.271 rg\n0 742 595 100 re f\n";
        $stream .= "1 1 1 rg\nBT\n";
        $stream .= "/F2 16 Tf\n1 0 0 1 48 800 Tm\n(" . self::pdfEscape($docTitle) . ") Tj\n";
        $stream .= "/F1 10 Tf\n1 0 0 1 48 780 Tm\n(" . self::pdfEscape($docSubtitle) . ") Tj\n";
        $stream .= "/F1 9 Tf\n1 0 0 1 48 762 Tm\n(" . self::pdfEscape('Universidad Nacional Guillermo Brown (UNaB) | Repositorio DSpace 10.x + CRIS | Edicion 2026') . ") Tj\n";
        $stream .= "ET\n0 0 0 rg\n";
        $y = 714;

        $startNewPage = static function () use (&$pages, &$stream, &$y): void {
            $pages[] = $stream;
            $stream = "0.043 0.145 0.271 rg\nBT\n/F2 8 Tf\n1 0 0 1 48 814 Tm\n(" . self::pdfEscape('UNaB Digital — Manual Completo de Usuario y Administracion (DSpace 10.x)') . ") Tj\nET\n";
            $stream .= "0.82 0.86 0.90 RG\n0.6 w\n48 806 m 547 806 l S\n0 0 0 rg\n";
            $y = 786;
        };

        $emitLine = static function (string $font, int $size, string $text, float $x, int $lead, array $rgb = [0.06, 0.16, 0.26]) use (&$stream, &$y, $startNewPage): void {
            if ($y < 60) {
                $startNewPage();
            }
            $stream .= sprintf("%.3f %.3f %.3f rg\nBT\n/%s %d Tf\n1 0 0 1 %.1f %d Tm\n(%s) Tj\nET\n", $rgb[0], $rgb[1], $rgb[2], $font, $size, $x, $y, self::pdfEscape($text));
            $y -= $lead;
        };

        foreach ($blocks as $block) {
            $type = $block['type'] ?? 'p';
            $content = $block['text'] ?? '';

            if ($type === 'h1') {
                if ($y < 140) {
                    $startNewPage();
                } else {
                    $y -= 8;
                }
                foreach (self::wrapText((string) $content, 60) as $hl) {
                    $emitLine('F2', 13, $hl, 48.0, 17, [0.043, 0.145, 0.271]);
                }
                $stream .= "0.114 0.388 0.722 RG\n1.0 w\n48 " . ($y + 8) . " m 547 " . ($y + 8) . " l S\n";
                $y -= 6;
            } elseif ($type === 'h2') {
                if ($y < 95) {
                    $startNewPage();
                } else {
                    $y -= 4;
                }
                foreach (self::wrapText((string) $content, 72) as $h2l) {
                    $emitLine('F2', 11, $h2l, 48.0, 14, [0.114, 0.388, 0.722]);
                }
                $y -= 2;
            } elseif ($type === 'bullets' && is_array($content)) {
                foreach ($content as $item) {
                    $wrapped = self::wrapText((string) $item, 84);
                    foreach ($wrapped as $idx => $wl) {
                        $prefix = $idx === 0 ? '- ' : '  ';
                        $emitLine('F1', 9, $prefix . $wl, 56.0, 13, [0.12, 0.18, 0.25]);
                    }
                }
                $y -= 4;
            } elseif ($type === 'code') {
                $codeLines = is_array($content) ? $content : explode("\n", (string) $content);
                foreach ($codeLines as $cl) {
                    foreach (self::wrapText($cl, 80) as $sub) {
                        $emitLine('F3', 8, $sub, 58.0, 11, [0.15, 0.22, 0.32]);
                    }
                }
                $y -= 5;
            } else {
                foreach (self::wrapText((string) $content, 88) as $pl) {
                    $emitLine('F1', 10, $pl, 48.0, 13, [0.08, 0.14, 0.20]);
                }
                $y -= 5;
            }
        }

        $pages[] = $stream;

        // Add running footer with page numbers to every page
        $totalPages = count($pages);
        foreach ($pages as $i => &$pgStream) {
            $pageNum = $i + 1;
            $pgStream .= "0.82 0.86 0.90 RG\n0.6 w\n48 42 m 547 42 l S\n";
            $pgStream .= "0.35 0.42 0.50 rg\nBT\n/F1 8 Tf\n1 0 0 1 48 28 Tm\n(" . self::pdfEscape("Universidad Nacional Guillermo Brown (UNaB) — Mitre 1399 (Adrogue) / Quinta Rocca (Burzaco)") . ") Tj\nET\n";
            $pgStream .= "0.35 0.42 0.50 rg\nBT\n/F2 8 Tf\n1 0 0 1 485 28 Tm\n(" . self::pdfEscape("Pagina {$pageNum} de {$totalPages}") . ") Tj\nET\n";
        }
        unset($pgStream);

        return self::assemblePdf($pages);
    }

    private static function assemblePdf(array $pageStreams): string
    {
        $objects = [];
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[2] = ''; // placeholder for /Pages
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";
        $objects[5] = "<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>";

        $nextObj = 6;
        $pageObjNums = [];
        foreach ($pageStreams as $stream) {
            $pageNum = $nextObj++;
            $contentNum = $nextObj++;
            $pageObjNums[] = $pageNum . ' 0 R';
            $objects[$pageNum] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R >> >> /Contents {$contentNum} 0 R >>";
            $objects[$contentNum] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream";
        }

        $objects[2] = "<< /Type /Pages /Kids [" . implode(' ', $pageObjNums) . "] /Count " . count($pageObjNums) . " >>";
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $totalObjs = count($objects) + 1;
        $pdf .= "xref\n0 {$totalObjs}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $totalObjs; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$totalObjs} /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefPos}\n%%EOF\n";

        return $pdf;
    }

    private static function wrapText(string $text, int $width): array
    {
        $normalized = preg_replace('/\s+/', ' ', trim($text)) ?? '';
        if ($normalized === '') {
            return [''];
        }
        return explode("\n", wordwrap($normalized, $width, "\n", true));
    }

    private static function pdfEscape(string $utf8): string
    {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $utf8);
        if ($converted === false) {
            $converted = preg_replace('/[^\x20-\x7E]/', '?', $utf8) ?? '';
        }
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $converted);
    }
}
