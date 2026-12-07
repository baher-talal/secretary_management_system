<?php

namespace App\Services;

use Symfony\Component\Process\Process;

/**
 * Text extraction for the document search index and the in-browser content view.
 * txt/csv/md/json/html/docx/xlsx work out of the box; pdf needs `pdftotext` (poppler), images need `tesseract` (OCR).
 */
class TextExtractor
{
    private const LIMIT = 500000;

    public static function extract(string $binary, string $name): string
    {
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $tmp = tempnam(sys_get_temp_dir(), 'sec');
        file_put_contents($tmp, $binary);

        try {
            $text = match (true) {
                in_array($ext, ['txt', 'csv', 'md', 'json', 'log', 'xml']) => $binary,
                in_array($ext, ['html', 'htm']) => strip_tags($binary),
                $ext === 'docx' => self::docx($tmp),
                $ext === 'xlsx' => self::xlsx($tmp),
                $ext === 'pdf' => self::run([config('secretary.pdftotext', 'pdftotext'), '-enc', 'UTF-8', '-layout', $tmp, '-'], 60),
                in_array($ext, ['png', 'jpg', 'jpeg', 'tif', 'tiff', 'bmp', 'webp']) && config('secretary.ocr')
                    => self::run([config('secretary.tesseract', 'tesseract'), $tmp, 'stdout', '-l', config('secretary.ocr_lang', 'ara+eng')], 180),
                default => '',
            };
        } catch (\Throwable $e) {
            report($e);
            $text = '';
        } finally {
            @unlink($tmp);
        }

        $text = mb_convert_encoding((string) $text, 'UTF-8', 'UTF-8');
        return mb_substr(trim(preg_replace('/\s+/u', ' ', $text)), 0, self::LIMIT);
    }

    private static function docx(string $path): string
    {
        $zip = new \ZipArchive;
        if ($zip->open($path) !== true) return '';
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        return html_entity_decode(strip_tags(str_replace('</w:p>', "\n", $xml)), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /** Cell values from every worksheet (shared strings + inline strings + plain values). */
    private static function xlsx(string $path): string
    {
        $zip = new \ZipArchive;
        if ($zip->open($path) !== true) return '';
        $shared = [];
        $ss = (string) $zip->getFromName('xl/sharedStrings.xml');
        if ($ss !== '') {
            $xml = simplexml_load_string($ss);
            if ($xml) foreach ($xml->xpath('//*[local-name()="si"]') as $si) {
                $parts = [];
                foreach ($si->xpath('.//*[local-name()="t"]') as $t) $parts[] = (string) $t;
                $shared[] = implode('', $parts);
            }
        }
        $lines = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if (! str_starts_with($name, 'xl/worksheets/') || ! str_ends_with($name, '.xml')) continue;
            $sheet = simplexml_load_string((string) $zip->getFromName($name));
            if (! $sheet) continue;
            foreach ($sheet->xpath('//*[local-name()="row"]') as $row) {
                $cells = [];
                foreach ($row->xpath('./*[local-name()="c"]') as $c) {
                    $type = (string) ($c['t'] ?? '');
                    $v = $c->xpath('./*[local-name()="v"]');
                    if ($type === 's') $cells[] = $shared[(int) ($v ? (string) $v[0] : 0)] ?? '';
                    elseif ($type === 'inlineStr') {
                        $t = $c->xpath('.//*[local-name()="t"]');
                        $cells[] = $t ? (string) $t[0] : '';
                    } else $cells[] = $v ? (string) $v[0] : '';
                }
                $cells = array_filter($cells, fn ($v) => $v !== '');
                if ($cells) $lines[] = implode(' ', $cells);
            }
        }
        $zip->close();
        return html_entity_decode(implode("\n", $lines), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private static function run(array $command, int $timeout): string
    {
        $p = new Process($command);
        $p->setTimeout($timeout);
        $p->run();
        return $p->isSuccessful() ? $p->getOutput() : '';
    }
}
