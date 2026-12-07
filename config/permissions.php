<?php

/*
 | Permission catalog. A permission is "module.action" (e.g. tasks.create).
 | Roles hold a list of permissions; a user can additionally be granted extra permissions
 | or have some of his role's permissions revoked. Role "admin" has every permission.
 */
$crud = ['view' => 'عرض', 'create' => 'إضافة', 'edit' => 'تعديل', 'delete' => 'حذف'];
$excel = ['export' => 'تصدير Excel', 'import' => 'استيراد Excel'];

return [
    'calendar' => ['label' => 'التقويم', 'actions' => ['view' => 'عرض']],
    'appointments' => ['label' => 'المواعيد', 'actions' => $crud + $excel],
    'documents' => ['label' => 'المستندات', 'actions' => ['view' => 'عرض وتنزيل', 'create' => 'رفع ونسخ جديدة', 'edit' => 'تعديل البيانات', 'delete' => 'حذف']],
    'document_categories' => ['label' => 'تصنيفات المستندات', 'actions' => $crud + $excel],
    'tasks' => ['label' => 'المهام', 'actions' => $crud + ['comment' => 'تعليقات ومرفقات'] + $excel],
    'task_templates' => ['label' => 'قوالب المهام', 'actions' => $crud + $excel],
    'shifts' => ['label' => 'نوبات العمل', 'actions' => $crud + $excel],
    'reports' => ['label' => 'التقارير', 'actions' => ['view' => 'عرض', 'export' => 'تصدير وطباعة']],
    'chat' => ['label' => 'الشات', 'actions' => ['view' => 'عرض', 'send' => 'إرسال', 'manage' => 'حذف رسائل الآخرين']],
    'users' => ['label' => 'المستخدمون', 'actions' => $crud + ['permissions' => 'منح/سحب صلاحيات خاصة'] + $excel],
    'departments' => ['label' => 'الإدارات', 'actions' => $crud + $excel],
    'sectors' => ['label' => 'القطاعات', 'actions' => $crud + $excel],
    'visitors' => ['label' => 'الزوار', 'actions' => $crud + $excel],
    'roles' => ['label' => 'الأدوار والصلاحيات', 'actions' => $crud],
    'audit_logs' => ['label' => 'سجل التدقيق', 'actions' => ['view' => 'عرض']],
    'backups' => ['label' => 'النسخ الاحتياطي', 'actions' => ['view' => 'عرض', 'create' => 'إنشاء نسخة', 'download' => 'تنزيل', 'delete' => 'حذف']],
];
