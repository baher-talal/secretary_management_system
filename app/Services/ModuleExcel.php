<?php

namespace App\Services;

use App\Models\User;
use App\Support\{Cell, ModuleConfig, ModuleSchema, Xlsx};
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;

/** Excel export / import / template of a generic module (config/modules.php). */
class ModuleExcel
{
    public function __construct(private array $c, private User $actor)
    {
    }

    // ------------------------------------------------------------------ export + template

    /** @return string path of the .xlsx file */
    public function export($rows): string
    {
        $fields = ModuleSchema::excelFields($this->c, false);
        $sheet = [array_map([ModuleSchema::class, 'header'], $fields)];

        foreach ($rows as $row) {
            $line = [];
            foreach ($fields as $name => $f) {
                $v = Cell::show($row, $name, $f);
                $line[] = $v === '—' ? '' : $v;
            }
            $sheet[] = $line;
        }
        return Xlsx::write([$this->c['label'] => $sheet]);
    }

    /** Empty workbook with the column titles + an instructions sheet. */
    public function template(): string
    {
        $fields = ModuleSchema::excelFields($this->c, true);

        $help = [['العمود', 'مطلوب؟', 'الصيغة / القيم المسموحة']];
        foreach ($fields as $name => $f) {
            $required = str_contains($f['rules_create'] ?? $f['rules'] ?? '', 'required') ? 'نعم' : 'لا';
            $help[] = [ModuleSchema::header($f), $required, $this->hint($f)];
        }
        if (! empty($this->c['import_key'])) {
            $help[] = ['', '', 'إن وُجد صف بنفس «'.ModuleSchema::header($this->c['fields'][$this->c['import_key']]).'» يتم تحديثه بدلاً من إنشاء صف جديد.'];
        }

        return Xlsx::write([
            $this->c['label'] => [array_map([ModuleSchema::class, 'header'], $fields)],
            'تعليمات' => $help,
        ]);
    }

    private function hint(array $f): string
    {
        $type = $f['type'] ?? 'text';
        return match (true) {
            isset($f['relation']) => 'اكتب الاسم كما هو في النظام: '.implode(' | ', array_slice(array_values(Cell::options($f)), 0, 12)).(count(Cell::options($f)) > 12 ? ' ...' : ''),
            $type === 'select' => 'إحدى القيم: '.implode(' | ', array_values(Cell::options($f))),
            $type === 'date' => 'التاريخ بصيغة 2026-12-31',
            $type === 'datetime' => 'التاريخ والوقت بصيغة 2026-12-31 14:30',
            $type === 'time' => 'الوقت بصيغة 09:00',
            $type === 'checkbox' => 'نعم / لا',
            $type === 'number' => 'رقم',
            $type === 'password' => 'كلمة المرور (8 أحرف على الأقل) — مطلوبة للمستخدم الجديد فقط',
            default => ($f['normalize'] ?? '') === 'phone' ? 'يبدأ بـ 0 أو + (اجعل العمود نصاً في Excel)' : 'نص',
        };
    }

    // ------------------------------------------------------------------ import

    /**
     * @param array<int, array<int, string>> $rows rows from Xlsx::read (keys = Excel row numbers, first = headers)
     * @return array{total:int, created:int, updated:int, errors:array<int, array{row:int, messages:array}>, unknown:array}
     */
    public function import(array $rows, bool $dryRun): array
    {
        if (! $rows) return ['total' => 0, 'created' => 0, 'updated' => 0, 'errors' => [], 'unknown' => []];

        $rowNumbers = array_keys($rows);
        $headers = array_shift($rows);
        $headerRow = array_shift($rowNumbers);

        if (count($rows) > (int) config('secretary.import_max_rows')) {
            throw new \RuntimeException('عدد الصفوف أكبر من الحد المسموح ('.config('secretary.import_max_rows').')');
        }

        $fields = ModuleSchema::excelFields($this->c, true);
        [$columns, $unknown] = $this->mapHeaders($headers, $fields);

        $result = ['total' => count($rows), 'created' => 0, 'updated' => 0, 'errors' => [], 'unknown' => $unknown];
        $labels = array_map(fn ($f) => ModuleSchema::header($f), $this->c['fields']);

        foreach (array_values($rows) as $i => $line) {
            $excelRow = $rowNumbers[$i];
            $errors = [];
            $input = [];

            foreach ($columns as $index => $name) {
                $value = trim((string) ($line[$index] ?? ''));
                $input[$name] = $this->convert($value, $fields[$name], $errors);
            }
            $input = ModuleSchema::normalize($input, $this->c);

            $existing = null;
            $key = $this->c['import_key'] ?? null;
            if ($key && ! empty($input[$key])) {
                $existing = ModuleConfig::query($this->c)->where($key, $input[$key])->first();
            }

            // an empty cell on an existing row keeps the stored value
            if ($existing) $input = array_filter($input, fn ($v) => $v !== null);

            if (! $errors) {
                $validator = Validator::make($input, $this->rules($existing?->id, array_keys($input)))->setAttributeNames($labels);
                if ($validator->fails()) $errors = $validator->errors()->all();
            }

            $data = ModuleSchema::data($input, $this->c, $this->actor, true);
            if (! $errors && method_exists($this->c['model'], 'extraValidate') && ($err = $this->c['model']::extraValidate($data + $this->existingForCheck($existing), $existing?->id))) {
                $errors[] = $err;
            }

            if ($errors) {
                $result['errors'][] = ['row' => $excelRow, 'messages' => $errors];
                continue;
            }

            if (! $dryRun) {
                try {
                    $existing ? $existing->update($data) : $this->c['model']::create($data);
                } catch (\Throwable $e) {
                    report($e);
                    $result['errors'][] = ['row' => $excelRow, 'messages' => ['تعذر الحفظ: '.$e->getMessage()]];
                    continue;
                }
            }
            $existing ? $result['updated']++ : $result['created']++;
        }

        return $result;
    }

    /** Required fields missing from the file only fail when creating (an update keeps the stored value). */
    private function rules(?int $id, array $present): array
    {
        $rules = ModuleSchema::rules($this->c, $id);
        foreach ($rules as $name => $rule) {
            if (! in_array($name, $present, true) && ! str_contains($name, '.')) {
                if ($id !== null) unset($rules[$name]);
            }
        }
        return $rules;
    }

    /** extraValidate() needs role/department even when the update does not change them. */
    private function existingForCheck($existing): array
    {
        return $existing ? $existing->only(['role_id', 'department_id', 'user_id', 'starts_at', 'ends_at', 'status']) : [];
    }

    /** @return array{0: array<int,string>, 1: array<int,string>} column index => field name, unknown headers */
    private function mapHeaders(array $headers, array $fields): array
    {
        $norm = fn ($s) => mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $s)));
        $lookup = [];
        foreach ($fields as $name => $f) {
            foreach ([$name, ModuleSchema::header($f), $f['label']] as $alias) $lookup[$norm($alias)] = $name;
        }

        $columns = []; $unknown = [];
        foreach ($headers as $i => $h) {
            if (trim((string) $h) === '') continue;
            $name = $lookup[$norm($h)] ?? null;
            if ($name && ! in_array($name, $columns, true)) $columns[$i] = $name;
            else $unknown[] = (string) $h;
        }
        return [$columns, $unknown];
    }

    /** Excel text → value stored in the field. Problems are added to $errors. */
    private function convert(string $value, array $f, array &$errors)
    {
        if ($value === '') return null;
        $type = $f['type'] ?? 'text';
        $label = ModuleSchema::header($f);

        if (isset($f['relation']) || $type === 'select') {
            $options = Cell::options($f); // id/key => label
            foreach ($options as $key => $text) {
                if (mb_strtolower(trim((string) $text)) === mb_strtolower($value) || (string) $key === $value) return (string) $key;
            }
            // users can also be found by employee number
            if (($f['relation']['model'] ?? null) === User::class) {
                $u = User::visibleToUser($this->actor)->where('employee_number', $value)->first();
                if ($u) return (string) $u->id;
            }
            $errors[] = "القيمة «{$value}» غير معروفة في عمود {$label}";
            return null;
        }

        return match ($type) {
            'checkbox' => in_array(mb_strtolower($value), ['1', 'نعم', 'yes', 'y', 'true', 'صح'], true) ? '1' : '0',
            'date' => $this->date($value, 'Y-m-d'),
            'datetime' => $this->date($value, 'Y-m-d H:i:s'),
            'time' => $this->time($value),
            'number' => preg_match('/^-?\d+\.0+$/', $value) ? (string) (int) $value : $value,
            default => ($f['normalize'] ?? '') === 'phone' && preg_match('/^1\d{9}$/', $value) ? '0'.$value : $value, // Excel dropped the leading zero
        };
    }

    private function date(string $value, string $format): string
    {
        if (is_numeric($value) && $value > 20000 && $value < 80000) { // Excel serial date
            return Carbon::create(1899, 12, 30)->addSeconds((int) round(((float) $value) * 86400))->format($format);
        }
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d', 'd/m/Y H:i', 'd/m/Y', 'Y/m/d H:i', 'Y/m/d', 'd-m-Y'] as $f) {
            try {
                $d = Carbon::createFromFormat('!'.$f, $value);
            } catch (\Throwable $e) {
                continue;
            }
            if ($d && $d->format($f) === $value) return $d->format($format);
        }
        return $value; // validation reports it
    }

    private function time(string $value): string
    {
        if (is_numeric($value) && $value >= 0 && $value < 1) {
            return Carbon::create(2000, 1, 1)->addSeconds((int) round(((float) $value) * 86400))->format('H:i');
        }
        return preg_match('/^(\d{1,2}):(\d{2})(:\d{2})?$/', $value, $m) ? sprintf('%02d:%s', $m[1], $m[2]) : $value;
    }
}
