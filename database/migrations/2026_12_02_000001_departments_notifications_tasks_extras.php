<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /** tables whose rows belong to one department */
    private array $tenantTables = ['appointments', 'tasks', 'documents', 'document_categories', 'shifts', 'attendances'];

    public function up(): void
    {
        // ---- leaves are removed permanently
        Schema::dropIfExists('leaves');

        // ---- departments (each one has its own secretary and isolated data)
        Schema::create('departments', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('allowed_ips')->nullable();          // one IP or CIDR per line
            $t->decimal('geo_lat', 10, 7)->nullable();
            $t->decimal('geo_lng', 10, 7)->nullable();
            $t->unsignedInteger('geo_radius')->nullable(); // meters
            $t->boolean('require_qr')->default(false);
            $t->timestamps();
        });
        $defaultId = DB::table('departments')->insertGetId(['name' => 'الإدارة العامة', 'created_at' => now(), 'updated_at' => now()]);

        Schema::table('users', function (Blueprint $t) {
            $t->unsignedBigInteger('department_id')->nullable()->index();
            $t->boolean('notify_sound')->default(true);
            $t->boolean('notify_visual')->default(true);
            $t->boolean('notify_fcm')->default(true);
            $t->boolean('notify_appointments')->default(true);
            $t->boolean('notify_tasks')->default(true);
        });

        foreach ($this->tenantTables as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->unsignedBigInteger('department_id')->nullable()->index());
            DB::table($table)->whereNull('department_id')->update(['department_id' => $defaultId]);
        }
        $adminId = DB::table('roles')->where('name', 'admin')->value('id');
        DB::table('users')->whereNull('department_id')
            ->when($adminId, fn ($q) => $q->where(fn ($w) => $w->whereNull('role_id')->orWhere('role_id', '!=', $adminId)))
            ->update(['department_id' => $defaultId]);

        // ---- in-app notifications
        Schema::create('app_notifications', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->string('type')->default('system');
            $t->string('title');
            $t->text('body')->nullable();
            $t->string('url')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'read_at']);
        });

        // ---- tasks: recurrence, subtasks, comments, attachments, templates
        Schema::table('tasks', function (Blueprint $t) {
            $t->unsignedBigInteger('parent_id')->nullable()->index();
            $t->string('recurrence')->default('none'); // none | daily | weekly | monthly
            $t->dateTime('recurred_at')->nullable();
        });

        Schema::create('task_comments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('task_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('body');
            $t->timestamps();
        });

        Schema::create('task_attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('task_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('disk')->default('local');
            $t->string('path');
            $t->string('original_name');
            $t->unsignedBigInteger('size')->default(0);
            $t->string('mime')->nullable();
            $t->timestamps();
        });

        Schema::create('task_templates', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('department_id')->nullable()->index();
            $t->string('title');
            $t->text('description')->nullable();
            $t->string('priority')->default('medium');
            $t->string('recurrence')->default('none');
            $t->text('subtasks')->nullable(); // one subtask per line
            $t->timestamps();
        });

        // ---- documents: extracted text for search
        Schema::table('document_versions', fn (Blueprint $t) => $t->longText('content_text')->nullable());

        // ---- performance indexes
        Schema::table('appointments', fn (Blueprint $t) => $t->index(['user_id', 'status', 'starts_at'], 'appt_user_status_start'));
        Schema::table('tasks', fn (Blueprint $t) => $t->index(['assigned_to', 'status', 'due_date'], 'tasks_assignee_status_due'));
        Schema::table('shifts', fn (Blueprint $t) => $t->index(['user_id', 'date'], 'shifts_user_date'));
        Schema::table('attendances', fn (Blueprint $t) => $t->index('date', 'attendances_date'));
        Schema::table('audit_logs', fn (Blueprint $t) => $t->index('created_at', 'audit_created'));
    }

    public function down(): void
    {
        // intentionally irreversible
    }
};
