<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('label');
            $t->json('permissions')->nullable();
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->unsignedBigInteger('role_id')->nullable()->after('id');
            $t->string('phone')->nullable();
            $t->text('fcm_token')->nullable();
        });

        Schema::create('appointments', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->string('location')->nullable();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('reminder_minutes')->default(30);
            $t->string('status')->default('scheduled');
            $t->text('notes')->nullable();
            $t->dateTime('reminded_at')->nullable();
            $t->timestamps();
        });

        Schema::create('document_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->timestamps();
        });

        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->text('description')->nullable();
            $t->foreignId('category_id')->nullable()->constrained('document_categories')->nullOnDelete();
            $t->string('access')->default('public'); // public | restricted | private
            $t->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $t->timestamps();
        });

        Schema::create('document_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('document_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('version');
            $t->string('disk')->default('local');
            $t->string('path');
            $t->string('original_name');
            $t->unsignedBigInteger('size')->default(0);
            $t->string('mime')->nullable();
            $t->string('note')->nullable();
            $t->foreignId('uploaded_by')->constrained('users');
            $t->timestamps();
        });

        Schema::create('tasks', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->text('description')->nullable();
            $t->string('priority')->default('medium');
            $t->string('status')->default('todo');
            $t->foreignId('assigned_to')->constrained('users')->cascadeOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->date('due_date')->nullable();
            $t->dateTime('completed_at')->nullable();
            $t->dateTime('overdue_notified_at')->nullable();
            $t->timestamps();
        });

        Schema::create('shifts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->time('start_time');
            $t->time('end_time');
            $t->timestamps();
        });

        Schema::create('attendances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->dateTime('check_in')->nullable();
            $t->dateTime('check_out')->nullable();
            $t->string('status')->default('present');
            $t->timestamps();
            $t->unique(['user_id', 'date']);
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('action');
            $t->string('model_type')->nullable();
            $t->unsignedBigInteger('model_id')->nullable();
            $t->json('changes')->nullable();
            $t->string('ip')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'attendances', 'shifts', 'tasks', 'document_versions', 'documents', 'document_categories', 'appointments', 'roles'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role_id', 'phone', 'fcm_token']));
    }
};
