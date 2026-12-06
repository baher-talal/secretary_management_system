<?php

namespace App\Http\Controllers;

use App\Models\{Appointment, Department, Task, User};
use App\Support\Xlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ReportController extends Controller
{
    private function deptId(Request $r): ?int
    {
        $u = $r->user();
        return $u->isAdmin() ? ($r->integer('department') ?: null) : $u->department_id;
    }

    /** Report numbers (cached for a few minutes per department + month). */
    private function data(Request $r): array
    {
        $month = $r->query('month', now()->format('Y-m'));
        $deptId = $this->deptId($r);
        $viewer = $r->user();

        return Cache::remember("report:".($deptId ?? 'all').":$month", config('secretary.report_cache'), function () use ($month, $deptId, $viewer) {
            [$y, $m] = array_map('intval', explode('-', $month));
            $scope = fn ($q) => $deptId ? $q->where('department_id', $deptId) : $q;

            $perUser = $scope(User::visibleToUser($viewer))->orderBy('name')->get()->map(function ($u) use ($y, $m, $scope) {
                $tasks = Task::whereNull('parent_id')->where('assigned_to', $u->id);
                return [
                    'name' => $u->name,
                    'employee_number' => $u->employee_number,
                    'tasks_total' => (clone $tasks)->count(),
                    'tasks_done' => (clone $tasks)->where('status', 'done')->count(),
                    'tasks_overdue' => (clone $tasks)->where('status', '!=', 'done')->whereDate('due_date', '<', today())->count(),
                    'appointments' => Appointment::where('user_id', $u->id)->where('status', '!=', 'cancelled')
                        ->whereYear('starts_at', $y)->whereMonth('starts_at', $m)->count(),
                ];
            })->all();

            return [
                'perUser' => $perUser,
                'taskStatus' => $scope(Task::whereNull('parent_id'))->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status')->all(),
                'apptStatus' => $scope(Appointment::query())->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status')->all(),
            ];
        }) + ['month' => $month, 'deptId' => $deptId];
    }

    private function view(Request $r, string $view)
    {
        return view($view, $this->data($r) + [
            'departments' => $r->user()->isAdmin() ? Department::orderBy('name')->get() : collect(),
        ]);
    }

    public function index(Request $r) { return $this->view($r, 'reports.index'); }

    /** Print-friendly page: "Save as PDF" from the browser print dialog (Arabic text renders correctly). */
    public function print(Request $r) { return $this->view($r, 'reports.print'); }

    /** Real .xlsx file (two sheets: employee performance + totals). */
    public function export(Request $r)
    {
        $d = $this->data($r);
        $taskLabels = ['todo' => 'للتنفيذ', 'in_progress' => 'جارية', 'done' => 'مكتملة'];
        $apptLabels = ['scheduled' => 'مجدولة', 'done' => 'تمت', 'cancelled' => 'ملغاة'];

        $perUser = [['رقم الموظف', 'الموظف', 'المهام', 'المكتملة', 'المتأخرة', 'مواعيد الشهر']];
        foreach ($d['perUser'] as $u) {
            $perUser[] = [$u['employee_number'], $u['name'], $u['tasks_total'], $u['tasks_done'], $u['tasks_overdue'], $u['appointments']];
        }

        $totals = [['البند', 'الحالة', 'العدد']];
        foreach ($taskLabels as $k => $l) $totals[] = ['المهام', $l, (int) ($d['taskStatus'][$k] ?? 0)];
        foreach ($apptLabels as $k => $l) $totals[] = ['المواعيد', $l, (int) ($d['apptStatus'][$k] ?? 0)];

        $path = Xlsx::write(['أداء الموظفين' => $perUser, 'الإجماليات' => $totals]);

        return response()->download($path, 'report-'.$d['month'].'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
            ->deleteFileAfterSend(true);
    }
}
