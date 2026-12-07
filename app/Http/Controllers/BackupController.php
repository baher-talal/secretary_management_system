<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\Backup;
use Illuminate\Http\Request;

class BackupController extends Controller
{
    public function index()
    {
        return view('backups.index', [
            'backups' => Backup::all(), 'directory' => Backup::directory(),
            'keepDays' => config('secretary.backup_keep_days'), 'times' => config('secretary.backup_times', ['08:00', '16:00']),
        ]);
    }

    public function store(Request $r)
    {
        try {
            $path = Backup::create();
        } catch (\Throwable $e) {
            report($e);
            return back()->with('err', 'تعذر إنشاء النسخة الاحتياطية: '.$e->getMessage());
        }

        AuditLog::create(['user_id' => $r->user()->id, 'action' => 'backup_created', 'model_type' => basename($path), 'ip' => $r->ip()]);
        return back()->with('ok', 'تم إنشاء النسخة الاحتياطية');
    }

    public function download(Request $r, string $name)
    {
        $path = Backup::path($name);
        AuditLog::create(['user_id' => $r->user()->id, 'action' => 'backup_downloaded', 'model_type' => $name, 'ip' => $r->ip()]);
        return response()->download($path, $name);
    }

    public function destroy(Request $r, string $name)
    {
        Backup::delete($name);
        AuditLog::create(['user_id' => $r->user()->id, 'action' => 'backup_deleted', 'model_type' => $name, 'ip' => $r->ip()]);
        return back()->with('ok', 'تم حذف النسخة');
    }
}
