<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Minimal .xlsx reader/writer (no composer package needed). Needs the zip and simplexml PHP extensions.
 * Sheets are plain tables: first row = headers. Text is always written as text (employee numbers keep their digits).
 */
class Xlsx
{
    /**
     * @param array<string, array<int, array<int, mixed>>> $sheets  sheet name => rows (first row = header)
     * @return string path of a temporary .xlsx file (caller deletes it)
     */
    public static function write(array $sheets): string
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) throw new RuntimeException('Cannot create the Excel file');

        $names = array_keys($sheets);
        $types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';

        foreach ($names as $i => $name) {
            $n = $i + 1;
            $types .= '<Override PartName="/xl/worksheets/sheet'.$n.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $workbook .= '<sheet name="'.self::esc(self::sheetName($name, $i)).'" sheetId="'.$n.'" r:id="rId'.$n.'"/>';
            $rels .= '<Relationship Id="rId'.$n.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$n.'.xml"/>';
            $zip->addFromString('xl/worksheets/sheet'.$n.'.xml', self::sheetXml($sheets[$name]));
        }
        $rels .= '<Relationship Id="rId'.(count($names) + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';

        $zip->addFromString('[Content_Types].xml', $types.'</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', $workbook.'</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', $rels);
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFDDEBF7"/></patternFill></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>'
            .'</styleSheet>');
        $zip->close();

        return $path;
    }

    /** Rows of the first sheet (or the named one) as arrays of strings; completely empty rows are skipped. */
    public static function read(string $path, ?string $sheet = null): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) throw new RuntimeException('الملف ليس ملف Excel (.xlsx) صالحاً');

        try {
            $sheetFile = self::sheetFile($zip, $sheet);
            $shared = self::sharedStrings($zip);
            $xml = self::xml($zip, $sheetFile);
        } finally {
            $zip->close();
        }

        $rows = [];
        foreach ($xml->sheetData->row ?? [] as $row) {
            $cells = [];
            $next = 0;
            foreach ($row->c as $c) {
                $col = isset($c['r']) ? self::columnIndex((string) $c['r']) : $next;
                $next = $col + 1;
                $cells[$col] = self::cellValue($c, $shared);
            }
            if (! $cells) continue;

            $line = [];
            for ($i = 0; $i <= max(array_keys($cells)); $i++) $line[] = $cells[$i] ?? '';
            if (trim(implode('', $line)) === '') continue;

            $rows[(int) ($row['r'] ?? count($rows) + 1)] = $line;
        }
        return $rows; // keys = real Excel row numbers
    }

    // ------------------------------------------------------------------ helpers

    private static function sheetXml(array $rows): string
    {
        $widths = [];
        $data = '';
        foreach (array_values($rows) as $r => $row) {
            $data .= '<row r="'.($r + 1).'">';
            foreach (array_values($row) as $c => $value) {
                $ref = self::columnName($c).($r + 1);
                $style = $r === 0 ? ' s="1"' : '';
                $len = mb_strlen((string) $value);
                $widths[$c] = max($widths[$c] ?? 8, min(60, $len + 3));

                if ($value === null || $value === '') $data .= '<c r="'.$ref.'"'.$style.'/>';
                elseif (is_int($value) || is_float($value)) $data .= '<c r="'.$ref.'"'.$style.'><v>'.$value.'</v></c>';
                else $data .= '<c r="'.$ref.'"'.$style.' t="inlineStr"><is><t xml:space="preserve">'.self::esc((string) $value).'</t></is></c>';
            }
            $data .= '</row>';
        }

        $cols = '';
        foreach ($widths as $c => $w) $cols .= '<col min="'.($c + 1).'" max="'.($c + 1).'" width="'.$w.'" customWidth="1"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView rightToLeft="1" workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .($cols ? '<cols>'.$cols.'</cols>' : '').'<sheetData>'.$data.'</sheetData></worksheet>';
    }

    private static function esc(string $s): string
    {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function sheetName(string $name, int $i): string
    {
        $name = trim(preg_replace('/[\\\\\/\?\*\[\]:]/u', ' ', $name));
        return mb_substr($name !== '' ? $name : 'Sheet'.($i + 1), 0, 31);
    }

    public static function columnName(int $index): string
    {
        $name = '';
        for ($i = $index + 1; $i > 0; $i = intdiv($i - 1, 26)) $name = chr(65 + ($i - 1) % 26).$name;
        return $name;
    }

    private static function columnIndex(string $ref): int
    {
        preg_match('/^([A-Z]+)/i', $ref, $m);
        $n = 0;
        foreach (str_split(strtoupper($m[1] ?? 'A')) as $ch) $n = $n * 26 + (ord($ch) - 64);
        return $n - 1;
    }

    private static function xml(ZipArchive $zip, string $name): \SimpleXMLElement
    {
        $stat = $zip->statName($name);
        if (! $stat || $stat['size'] > 50 * 1048576) throw new RuntimeException('ملف Excel غير صالح أو كبير جداً');

        $xml = simplexml_load_string((string) $zip->getFromName($name), \SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
        if (! $xml) throw new RuntimeException('تعذر قراءة محتوى ملف Excel');
        return $xml;
    }

    /** Path of the worksheet xml inside the zip. */
    private static function sheetFile(ZipArchive $zip, ?string $sheet): string
    {
        $wb = self::xml($zip, 'xl/workbook.xml');
        $wb->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $target = null;
        foreach ($wb->sheets->sheet ?? [] as $s) {
            if ($sheet === null || (string) $s['name'] === $sheet) { $target = $s; break; }
        }
        if (! $target) throw new RuntimeException('لم يتم العثور على ورقة العمل');

        $rid = (string) $target->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
        $rels = self::xml($zip, 'xl/_rels/workbook.xml.rels');
        foreach ($rels->Relationship ?? [] as $rel) {
            if ((string) $rel['Id'] === $rid) {
                $t = ltrim((string) $rel['Target'], '/');
                return str_starts_with($t, 'xl/') ? $t : 'xl/'.$t;
            }
        }
        throw new RuntimeException('ملف Excel غير صالح');
    }

    private static function sharedStrings(ZipArchive $zip): array
    {
        if ($zip->locateName('xl/sharedStrings.xml') === false) return [];

        $out = [];
        foreach (self::xml($zip, 'xl/sharedStrings.xml')->si ?? [] as $si) {
            $text = '';
            if (isset($si->t)) $text = (string) $si->t;
            else foreach ($si->r ?? [] as $run) $text .= (string) $run->t; // rich text
            $out[] = $text;
        }
        return $out;
    }

    private static function cellValue(\SimpleXMLElement $c, array $shared): string
    {
        $type = (string) ($c['t'] ?? '');
        if ($type === 'inlineStr') {
            if (isset($c->is->t)) return (string) $c->is->t;
            $text = '';
            foreach ($c->is->r ?? [] as $run) $text .= (string) $run->t;
            return $text;
        }

        $v = (string) ($c->v ?? '');
        return match ($type) {
            's' => $shared[(int) $v] ?? '',
            'b' => $v === '1' ? '1' : '0',
            default => self::plainNumber($v),
        };
    }

    /** 1.1584E+4 → 11584 (Excel sometimes stores long numbers in scientific notation). */
    private static function plainNumber(string $v): string
    {
        if ($v !== '' && preg_match('/^-?\d+(\.\d+)?[eE][+-]?\d+$/', $v)) {
            $f = (float) $v;
            return floor($f) == $f ? sprintf('%.0f', $f) : rtrim(rtrim(sprintf('%.10F', $f), '0'), '.');
        }
        return $v;
    }
}
