<?php

namespace App\Services;

use Symfony\Component\Process\Process;

/**
 * Text extraction for the document search index.
 * txt/csv/md/json/html/docx work out of the box; pdf needs `pdftotext` (poppler), images need `tesseract` (OCR).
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

    private static function run(array $command, int $timeout): string
    {
        $p = new Process($command);
        $p->setTimeout($timeout);
        $p->run();
        return $p->isSuccessful() ? $p->getOutput() : '';
    }
}
