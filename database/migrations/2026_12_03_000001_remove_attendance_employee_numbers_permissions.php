<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /** Legacy role permissions were module keys; they are expanded to "module.action" permissions. */
    private array $legacy = [
        'calendar' => ['view'],
        'appointments' => ['view', 'create', 'edit', 'delete'],
        'documents' => ['view', 'create', 'delete'],
        'document_categories' => ['view', 'create', 'edit', 'delete'],
        'tasks' => ['view', 'create', 'edit', 'delete', 'comment'],
        'task_templates' => ['view', 'create', 'edit', 'delete'],
        'shifts' => ['view', 'create', 'edit', 'delete'],
        'reports' => ['view', 'export'],
        'users' => ['view', 'create', 'edit', 'delete'],
        'departments' => ['view', 'create', 'edit', 'delete'],
        'roles' => ['view', 'create', 'edit', 'delete'],
        'audit_logs' => ['view'],
    ];

    public function up(): void
    {
        // ---- attendance (and the QR / location / network rules of departments) are removed permanently
        Schema::dropIfExists('attendances');

        Schema::table('departments', fn (Blueprint $t) => $t->dropColumn(['allowed_ips', 'geo_lat', 'geo_lng', 'geo_radius', 'require_qr']));
        Schema::table('departments', function (Blueprint $t) {
            $t->string('building', 1)->nullable();        // A | B | C
            $t->unsignedSmallInteger('floor')->nullable(); // floor number
            $t->string('room', 20)->nullable();            // room number
            $t->boolean('has_manager')->default(false);    // does the department have a department manager?
        });

        // ---- employees log in with an employee number instead of an email
        Schema::table('users', function (Blueprint $t) {
            $t->string('employee_number', 20)->nullable()->unique();
            $t->json('extra_permissions')->nullable();   // granted to this user on top of the role
            $t->json('revoked_permissions')->nullable(); // taken away from this user although the role has them
        });
        foreach (DB::table('users')->whereNull('employee_number')->orderBy('id')->get(['id']) as $u) {
            DB::table('users')->where('id', $u->id)->update(['employee_number' => (string) (1 + $u->id)]);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropUnique(['email']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('email'));

        // ---- convert legacy role permissions
        foreach (DB::table('roles')->get() as $role) {
            $old = json_decode($role->permissions ?? '[]', true) ?: [];
            $new = [];
            foreach ($old as $p) {
                if (str_contains($p, '.')) { $new[] = $p; continue; }
                foreach ($this->legacy[$p] ?? [] as $action) $new[] = "$p.$action"; // unknown keys (attendance...) are dropped
            }
            DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode(array_values(array_unique($new)))]);
        }
    }

    public function down(): void
    {
        // intentionally irreversible
    }
};
