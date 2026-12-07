<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\ModuleExcel;
use App\Support\{ModuleConfig, Xlsx};
use Illuminate\Http\Request;

/** Excel export / import for the modules marked with 'excel' => true in config/modules.php */
class ExcelController extends Controller
{
    private function module(Request $r, string $module, string $action): array
    {
        $c = ModuleConfig::get($module);
        abort_unless(! empty($c['excel']) && $r->user()->canDo($module, $action), 403, 'ليس لديك صلاحية لهذا الإجراء');
        return $c;
    }

    private function download(string $path, string $name)
    {
        return response()->download($path, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend(true);
    }

    public function export(Request $r, string $module)
    {
        $c = $this->module($r, $module, 'export');
        $q = ModuleConfig::filtered($c, $r);
        if ($with = ModuleConfig::with($c)) $q->with($with);

        $path = (new ModuleExcel($c, $r->user()))->export($q->limit(20000)->get());
        AuditLog::create(['user_id' => $r->user()->id, 'action' => 'exported', 'model_type' => $module, 'ip' => $r->ip()]);

        return $this->download($path, $module.'-'.now()->format('Y-m-d').'.xlsx');
    }

    public function template(Request $r, string $module)
    {
        $c = $this->module($r, $module, 'import');
        return $this->download((new ModuleExcel($c, $r->user()))->template(), $module.'-template.xlsx');
    }

    public function importForm(Request $r, string $module)
    {
        $c = $this->module($r, $module, 'import');
        return view('crud.import', ['key' => $module, 'c' => $c, 'result' => session('import_result')]);
    }

    public function import(Request $r, string $module)
    {
        $c = $this->module($r, $module, 'import');
        $r->validate([
            'file' => 'required|file|mimes:xlsx|max:'.config('secretary.import_max_kb'),
        ], ['file.mimes' => 'الملف يجب أن يكون Excel بصيغة .xlsx']);

        try {
            $rows = Xlsx::read($r->file('file')->getRealPath());
            $result = (new ModuleExcel($c, $r->user()))->import($rows, $r->boolean('dry_run'));
        } catch (\RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        $result['dry_run'] = $r->boolean('dry_run');
        if (! $result['dry_run']) {
            AuditLog::create(['user_id' => $r->user()->id, 'action' => 'imported', 'model_type' => $module,
                'changes' => ['created' => $result['created'], 'updated' => $result['updated'], 'errors' => count($result['errors'])], 'ip' => $r->ip()]);
        }

        return redirect()->route('module.import', $module)->with('import_result', $result);
    }
}
