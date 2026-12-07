<?php

use App\Models\{Appointment, AuditLog, Department, DocumentCategory, Role, Sector, Shift, Task, TaskTemplate, User, Visitor};

/*
 | Every entry is a sidebar item. Entries with a "model" are generic CRUD pages (/m/{key});
 | entries with "route" are custom pages. "perm" makes an item follow another module's permission.
 | "tenant"    => rows belong to a department (admin picks it, others are forced to their own)
 | "own"       => employees only see rows where one of these columns is their id
 | "force_own" => employees can only save rows for themselves in this column
 */
return [
    'calendar' => ['label' => 'التقويم', 'icon' => 'bi-calendar3', 'route' => 'calendar'],

    'appointments' => [
        'label' => 'المواعيد', 'icon' => 'bi-calendar-event', 'model' => Appointment::class,
        'excel' => true, 'tenant' => true, 'own' => 'user_id', 'force_own' => 'user_id', 'share' => true, 'order' => ['starts_at', 'desc'],
        'columns' => ['title', 'starts_at', 'ends_at', 'location', 'status', 'user_id'], 'search' => ['title', 'location'],
        'filters' => [
            'status' => ['label' => 'الحالة', 'type' => 'select', 'column' => 'status', 'options' => ['scheduled' => 'مجدول', 'done' => 'تم', 'cancelled' => 'ملغي']],
            'user_id' => ['label' => 'المسؤول', 'type' => 'select', 'column' => 'user_id', 'relation' => ['model' => User::class, 'show' => 'name']],
            'from' => ['label' => 'من تاريخ', 'type' => 'date', 'op' => '>=', 'column' => 'starts_at'],
            'to' => ['label' => 'إلى تاريخ', 'type' => 'date', 'op' => '<=', 'column' => 'starts_at'],
        ],
        'fields' => [
            'title' => ['label' => 'العنوان', 'type' => 'text', 'rules' => 'required|string|max:255'],
            'starts_at' => ['label' => 'البداية', 'type' => 'datetime', 'rules' => 'required|date'],
            'ends_at' => ['label' => 'النهاية', 'type' => 'datetime', 'rules' => 'required|date|after:starts_at'],
            'location' => ['label' => 'المكان', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
            'user_id' => ['label' => 'المسؤول', 'type' => 'select', 'rules' => 'required|exists:users,id', 'default' => '@me', 'relation' => ['model' => User::class, 'name' => 'user', 'show' => 'name']],
            'reminder_minutes' => ['label' => 'تذكير قبل (دقيقة)', 'type' => 'number', 'rules' => 'required|integer|min:0', 'default' => 30],
            'status' => ['label' => 'الحالة', 'type' => 'select', 'rules' => 'required', 'default' => 'scheduled', 'options' => ['scheduled' => 'مجدول', 'done' => 'تم', 'cancelled' => 'ملغي']],
            'notes' => ['label' => 'ملاحظات', 'type' => 'textarea', 'rules' => 'nullable|string'],
        ],
    ],

    'documents' => ['label' => 'المستندات', 'icon' => 'bi-folder2-open', 'route' => 'documents.index'],

    'chat' => ['label' => 'الشات', 'icon' => 'bi-chat-dots', 'route' => 'chat'],

    'document_categories' => [
        'label' => 'تصنيفات المستندات', 'icon' => 'bi-tags', 'model' => DocumentCategory::class, 'tenant' => true, 'excel' => true, 'import_key' => 'name',
        'columns' => ['name'], 'search' => ['name'],
        'fields' => ['name' => ['label' => 'الاسم', 'type' => 'text', 'rules' => 'required|string|max:100']],
    ],

    'tasks' => [
        'label' => 'المهام', 'icon' => 'bi-check2-square', 'model' => Task::class,
        'excel' => true, 'tenant' => true, 'own' => ['assigned_to', 'created_by'], 'force_own' => 'assigned_to',
        'whereNull' => 'parent_id', 'show_route' => 'tasks.show', 'share' => true,
        'extra_links' => [['route' => 'tasks.board', 'label' => 'لوحة Kanban', 'icon' => 'bi-kanban']],
        'columns' => ['title', 'priority', 'status', 'assigned_to', 'due_date', 'recurrence'], 'search' => ['title'],
        'fields' => [
            'title' => ['label' => 'العنوان', 'type' => 'text', 'rules' => 'required|string|max:255'],
            'description' => ['label' => 'الوصف', 'type' => 'textarea', 'rules' => 'nullable|string'],
            'priority' => ['label' => 'الأولوية', 'type' => 'select', 'rules' => 'required', 'default' => 'medium', 'options' => ['low' => 'منخفضة', 'medium' => 'متوسطة', 'high' => 'عالية', 'urgent' => 'عاجلة']],
            'status' => ['label' => 'الحالة', 'type' => 'select', 'rules' => 'required', 'default' => 'todo', 'options' => ['todo' => 'للتنفيذ', 'in_progress' => 'جارية', 'done' => 'مكتملة']],
            'assigned_to' => ['label' => 'المكلّف', 'type' => 'select', 'rules' => 'required|exists:users,id', 'default' => '@me', 'relation' => ['model' => User::class, 'name' => 'assignee', 'show' => 'name']],
            'due_date' => ['label' => 'تاريخ الاستحقاق', 'type' => 'date', 'rules' => 'nullable|date'],
            'recurrence' => ['label' => 'التكرار (عند الإكمال تُنشأ المهمة التالية)', 'type' => 'select', 'rules' => 'required|in:none,daily,weekly,monthly', 'default' => 'none', 'options' => ['none' => 'بدون تكرار', 'daily' => 'يومي', 'weekly' => 'أسبوعي', 'monthly' => 'شهري']],
        ],
    ],

    'tasks_board' => ['label' => 'لوحة المهام', 'icon' => 'bi-kanban', 'route' => 'tasks.board', 'perm' => 'tasks'],

    'task_templates' => [
        'label' => 'قوالب المهام', 'icon' => 'bi-files', 'model' => TaskTemplate::class, 'tenant' => true, 'excel' => true, 'import_key' => 'title',
        'columns' => ['title', 'priority', 'recurrence'], 'search' => ['title'],
        'fields' => [
            'title' => ['label' => 'العنوان', 'type' => 'text', 'rules' => 'required|string|max:255'],
            'description' => ['label' => 'الوصف', 'type' => 'textarea', 'rules' => 'nullable|string'],
            'priority' => ['label' => 'الأولوية', 'type' => 'select', 'rules' => 'required', 'default' => 'medium', 'options' => ['low' => 'منخفضة', 'medium' => 'متوسطة', 'high' => 'عالية', 'urgent' => 'عاجلة']],
            'recurrence' => ['label' => 'التكرار', 'type' => 'select', 'rules' => 'required|in:none,daily,weekly,monthly', 'default' => 'none', 'options' => ['none' => 'بدون تكرار', 'daily' => 'يومي', 'weekly' => 'أسبوعي', 'monthly' => 'شهري']],
            'subtasks' => ['label' => 'المهام الفرعية (سطر لكل مهمة)', 'type' => 'textarea', 'rules' => 'nullable|string'],
        ],
    ],

    'shifts' => [
        'label' => 'نوبات العمل', 'icon' => 'bi-clock-history', 'model' => Shift::class, 'tenant' => true, 'excel' => true,
        'columns' => ['user_id', 'date', 'start_time', 'end_time'], 'search' => [],
        'fields' => [
            'user_id' => ['label' => 'الموظف', 'type' => 'select', 'rules' => 'required|exists:users,id', 'relation' => ['model' => User::class, 'name' => 'user', 'show' => 'name']],
            'date' => ['label' => 'التاريخ', 'type' => 'date', 'rules' => 'required|date'],
            'start_time' => ['label' => 'من', 'type' => 'time', 'rules' => 'required', 'default' => '09:00'],
            'end_time' => ['label' => 'إلى', 'type' => 'time', 'rules' => 'required|after:start_time', 'default' => '17:00'],
        ],
    ],



    'reports' => ['label' => 'التقارير', 'icon' => 'bi-graph-up', 'route' => 'reports'],

    'users' => [
        'label' => 'المستخدمون', 'icon' => 'bi-people', 'model' => User::class, 'tenant' => 'optional', 'whatsapp' => 'phone', 'excel' => true, 'import_key' => 'employee_number',
        'columns' => ['employee_number', 'name', 'email', 'phone', 'role_id'], 'search' => [],
        'filters' => [
            'name' => ['label' => 'الاسم', 'type' => 'text', 'column' => 'name'],
            'employee_number' => ['label' => 'رقم الموظف', 'type' => 'text', 'column' => 'employee_number'],
            'department_id' => ['label' => 'الإدارة', 'type' => 'select', 'column' => 'department_id', 'admin_only' => true, 'relation' => ['model' => Department::class, 'show' => 'name']],
            'role_id' => ['label' => 'الدور', 'type' => 'select', 'column' => 'role_id', 'relation' => ['model' => Role::class, 'show' => 'label']],
            'email' => ['label' => 'البريد الإلكتروني', 'type' => 'text', 'advanced' => true, 'column' => 'email'],
            'phone' => ['label' => 'رقم الموبايل', 'type' => 'text', 'advanced' => true, 'column' => 'phone'],
            'building' => ['label' => 'المبنى', 'type' => 'select', 'advanced' => true, 'via' => ['department', 'building'], 'options' => ['A' => 'A', 'B' => 'B', 'C' => 'C']],
            'floor' => ['label' => 'الدور (الطابق)', 'type' => 'text', 'advanced' => true, 'op' => '=', 'via' => ['department', 'floor']],
            'room' => ['label' => 'الغرفة', 'type' => 'text', 'advanced' => true, 'via' => ['department', 'room']],
        ],
        'fields' => [
            'employee_number' => ['label' => 'رقم الموظف', 'type' => 'text', 'inputmode' => 'numeric', 'rules' => 'required|regex:/^[1-9][0-9]{0,19}$/|unique:users,employee_number,{id}'],
            'name' => ['label' => 'الاسم', 'type' => 'text', 'rules' => 'required|string|max:255'],
            'password' => ['label' => 'كلمة المرور', 'type' => 'password', 'rules_create' => 'required|min:8', 'rules' => 'nullable|min:8'],
            'role_id' => ['label' => 'الدور', 'type' => 'select', 'rules' => 'required|exists:roles,id', 'relation' => ['model' => Role::class, 'name' => 'role', 'show' => 'label']],
            'email' => ['label' => 'البريد الإلكتروني', 'type' => 'text', 'normalize' => 'lower', 'rules' => 'nullable|email|max:255|unique:users,email,{id}'],
            'phone' => ['label' => 'رقم الموبايل', 'type' => 'text', 'inputmode' => 'tel', 'normalize' => 'phone', 'rules' => 'nullable|regex:/^[+0][0-9]{7,18}$/|unique:users,phone,{id}'],
            'extra_permissions' => ['label' => 'صلاحيات إضافية لهذا المستخدم (فوق صلاحيات دوره)', 'type' => 'permissions', 'rules' => 'nullable|array', 'perm' => 'users.permissions', 'only_mine' => true],
            'revoked_permissions' => ['label' => 'صلاحيات ملغاة عن هذا المستخدم (رغم أن دوره يملكها)', 'type' => 'permissions', 'rules' => 'nullable|array', 'perm' => 'users.permissions'],
        ],
    ],

    'departments' => [
        'label' => 'الإدارات', 'icon' => 'bi-diagram-3', 'model' => Department::class, 'excel' => true, 'import_key' => 'name',
        'columns' => ['name', 'sector_id', 'building', 'floor', 'room'], 'search' => ['name', 'room'],
        'fields' => [
            'name' => ['label' => 'اسم الإدارة', 'type' => 'text', 'rules' => 'required|string|max:255'],
            'sector_id' => ['label' => 'القطاع', 'type' => 'select', 'rules' => 'nullable|exists:sectors,id', 'relation' => ['model' => Sector::class, 'name' => 'sector', 'show' => 'name']],
            'building' => ['label' => 'رقم المبنى', 'type' => 'select', 'rules' => 'required|in:A,B,C', 'options' => ['A' => 'A', 'B' => 'B', 'C' => 'C']],
            'floor' => ['label' => 'رقم الدور', 'type' => 'number', 'rules' => 'required|integer|min:0|max:200'],
            'room' => ['label' => 'رقم الغرفة', 'type' => 'text', 'rules' => 'required|string|max:20'],
        ],
    ],

    'sectors' => [
        'label' => 'القطاعات', 'icon' => 'bi-diagram-2', 'model' => Sector::class, 'excel' => true, 'import_key' => 'code',
        'show_route' => 'sectors.show',
        'columns' => ['code', 'name', 'description'], 'search' => ['name', 'code'],
        'fields' => [
            'code' => ['label' => 'الكود', 'type' => 'text', 'rules' => 'required|string|max:20|unique:sectors,code,{id}'],
            'name' => ['label' => 'اسم القطاع', 'type' => 'text', 'rules' => 'required|string|max:255'],
            'description' => ['label' => 'الوصف', 'type' => 'textarea', 'rules' => 'nullable|string'],
        ],
    ],

    'visitors' => [
        'label' => 'الزوار', 'icon' => 'bi-person-badge', 'model' => Visitor::class,
        'excel' => true, 'tenant' => true, 'import_key' => 'national_id', 'whatsapp' => 'phone',
        'columns' => ['name', 'visitor_type', 'company', 'host_id', 'visit_date', 'status'], 'search' => ['name', 'company', 'national_id'],
        'filters' => [
            'visitor_type' => ['label' => 'نوع الزائر', 'type' => 'select', 'column' => 'visitor_type', 'options' => ['internal' => 'داخلي', 'external' => 'خارجي']],
            'status' => ['label' => 'الحالة', 'type' => 'select', 'column' => 'status', 'options' => ['scheduled' => 'مجدول', 'checked_in' => 'تم الدخول', 'checked_out' => 'تم الخروج', 'cancelled' => 'ملغي']],
            'visit_date' => ['label' => 'تاريخ الزيارة', 'type' => 'date', 'column' => 'visit_date'],
        ],
        'fields' => [
            'name' => ['label' => 'اسم الزائر', 'type' => 'text', 'rules' => 'required|string|max:255'],
            'phone' => ['label' => 'رقم الموبايل', 'type' => 'text', 'inputmode' => 'tel', 'normalize' => 'phone', 'rules' => 'nullable|regex:/^[+0][0-9]{7,18}$/'],
            'national_id' => ['label' => 'الرقم القومي', 'type' => 'text', 'rules' => 'nullable|string|max:20'],
            'company' => ['label' => 'الجهة / الشركة', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
            'visitor_type' => ['label' => 'نوع الزائر', 'type' => 'select', 'rules' => 'required|in:internal,external', 'default' => 'external', 'options' => ['internal' => 'داخلي (من داخل الشركة)', 'external' => 'خارجي (من خارج الشركة)']],
            'host_id' => ['label' => 'المضيف (الموظف)', 'type' => 'select', 'rules' => 'required|exists:users,id', 'default' => '@me', 'relation' => ['model' => User::class, 'name' => 'host', 'show' => 'name']],
            'purpose' => ['label' => 'الغرض من الزيارة', 'type' => 'select', 'rules' => 'required', 'default' => 'interview', 'options' => ['interview' => 'مقابلة', 'meeting' => 'اجتماع', 'business' => 'زيارة عمل', 'other' => 'أخرى']],
            'visit_date' => ['label' => 'تاريخ الزيارة', 'type' => 'date', 'rules' => 'required|date'],
            'check_in_at' => ['label' => 'وقت الدخول', 'type' => 'datetime', 'rules' => 'nullable|date'],
            'check_out_at' => ['label' => 'وقت الخروج', 'type' => 'datetime', 'rules' => 'nullable|date'],
            'status' => ['label' => 'الحالة', 'type' => 'select', 'rules' => 'required', 'default' => 'scheduled', 'options' => ['scheduled' => 'مجدول', 'checked_in' => 'تم الدخول', 'checked_out' => 'تم الخروج', 'cancelled' => 'ملغي']],
            'notes' => ['label' => 'ملاحظات', 'type' => 'textarea', 'rules' => 'nullable|string'],
        ],
    ],

    'roles' => [
        'label' => 'الأدوار والصلاحيات', 'icon' => 'bi-shield-lock', 'model' => Role::class,
        'columns' => ['name', 'label', 'permissions'], 'search' => ['name', 'label'],
        'fields' => [
            'name' => ['label' => 'المعرف (إنجليزي)', 'type' => 'text', 'rules' => 'required|alpha_dash|unique:roles,name,{id}'],
            'label' => ['label' => 'الاسم', 'type' => 'text', 'rules' => 'required|string|max:100'],
            'permissions' => ['label' => 'صلاحيات الدور (مدير النظام admin يملك كل الصلاحيات)', 'type' => 'permissions', 'rules' => 'nullable|array'],
        ],
    ],

    'backups' => ['label' => 'النسخ الاحتياطي', 'icon' => 'bi-database', 'route' => 'backups.index'],

    'audit_logs' => [
        'label' => 'سجل التدقيق', 'icon' => 'bi-journal-text', 'model' => AuditLog::class, 'readonly' => true,
        'columns' => ['created_at', 'user_id', 'action', 'model_type', 'model_id', 'ip'], 'search' => ['action', 'model_type', 'ip'],
        'fields' => [
            'created_at' => ['label' => 'الوقت', 'type' => 'datetime'],
            'user_id' => ['label' => 'المستخدم', 'type' => 'select', 'relation' => ['model' => User::class, 'name' => 'user', 'show' => 'name']],
            'action' => ['label' => 'الإجراء', 'type' => 'text'],
            'model_type' => ['label' => 'العنصر', 'type' => 'text'],
            'model_id' => ['label' => 'المعرف', 'type' => 'text'],
            'ip' => ['label' => 'IP', 'type' => 'text'],
        ],
    ],
];
