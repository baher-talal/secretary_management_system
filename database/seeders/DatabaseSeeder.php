<?php

namespace Database\Seeders;

use App\Models\{Department, DocumentCategory, Role, Sector, User};
use App\Support\Permissions as P;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $dept = Department::firstOrCreate(['name' => 'الإدارة العامة']);

        // demo sector: the default department belongs to it; link more departments from the departments page
        $sector = Sector::firstOrCreate(['code' => 'SEC-OPS'], ['name' => 'قطاع العمليات', 'description' => 'قطاع العمليات والشؤون الإدارية']);
        $dept->update(['sector_id' => $sector->id]);

        // roles (admin has every permission implicitly). A secretary can hand out every role except admin.
        $roles = [
            'admin' => ['مدير النظام', []],
            'secretary' => ['سكرتير الإدارة', array_merge(
                P::module('calendar'), P::module('appointments'), P::module('documents'), P::module('document_categories'),
                P::module('tasks'), P::module('task_templates'), P::module('shifts'), P::module('reports'), P::module('users'), P::module('chat'),
                P::module('sectors'), P::module('visitors'))],
            'manager' => ['مدير الإدارة', array_merge(
                P::module('calendar'), P::module('appointments'), P::module('documents'), P::module('tasks'),
                P::module('shifts', ['view']), P::module('reports'), P::module('users', ['view']), P::module('chat'),
                P::module('sectors', ['view']), P::module('visitors'))],
            'supervisor' => ['مشرف', array_merge(
                P::module('calendar'), P::module('appointments', ['view', 'create', 'edit']), P::module('documents', ['view', 'create']),
                P::module('tasks'), P::module('task_templates', ['view']), P::module('reports', ['view']), P::module('chat', ['view', 'send']),
                P::module('visitors', ['view']))],
            'hr' => ['شؤون الموظفين', array_merge(
                P::module('calendar'), P::module('shifts'), P::module('users', ['view', 'create', 'edit']),
                P::module('reports'), P::module('documents', ['view']), P::module('chat', ['view', 'send']),
                P::module('visitors'))],
            'archivist' => ['أمين الأرشيف', array_merge(P::module('calendar'), P::module('documents'), P::module('document_categories'), P::module('chat', ['view', 'send']))],
            'viewer' => ['مطّلع (عرض فقط)', array_merge(
                P::module('calendar'), P::module('appointments', ['view']), P::module('documents', ['view']),
                P::module('tasks', ['view']), P::module('reports', ['view']), P::module('chat', ['view']),
                P::module('sectors', ['view']), P::module('visitors', ['view']))],
            'employee' => ['موظف', array_merge(
                P::module('calendar'), P::module('appointments', ['view', 'create', 'edit']), P::module('documents', ['view', 'create', 'delete']),
                P::module('tasks', ['view', 'create', 'edit', 'comment']), P::module('chat', ['view', 'send']),
                P::module('visitors', ['view', 'create', 'edit']))],
        ];
        foreach ($roles as $name => [$label, $perms]) {
            Role::updateOrCreate(['name' => $name], ['label' => $label, 'permissions' => array_values(array_unique($perms))]);
        }

        // system administrator (no department). Created once; an existing admin account is left untouched.
        $adminRoleId = Role::where('name', 'admin')->value('id');
        if (! User::where('role_id', $adminRoleId)->exists()) {
            User::create(['name' => 'مدير النظام', 'employee_number' => '1', 'password' => 'admin', 'role_id' => $adminRoleId, 'department_id' => null]);
        }

        foreach (['عقود', 'مراسلات', 'تقارير', 'موارد بشرية'] as $n) {
            DocumentCategory::firstOrCreate(['name' => $n, 'department_id' => $dept->id]);
        }
    }
}
