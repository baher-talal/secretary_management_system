<?php

use App\Http\Controllers\{AuthController, BackupController, CalendarController, ChatController, DashboardController, DocumentController,
    ExcelController, ModuleController, NotificationController, ProfileController, ReportController, SectorController, TaskController};
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // notifications + personal preferences
    Route::get('/notifications/poll', [NotificationController::class, 'poll'])->name('notifications.poll');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::get('/profile/notifications', [ProfileController::class, 'notifications'])->name('profile.notifications');
    Route::put('/profile/notifications', [ProfileController::class, 'updateNotifications'])->name('profile.notifications.update');
    Route::get('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::middleware('module:chat')->prefix('chat')->group(function () {
        Route::get('/', [ChatController::class, 'index'])->name('chat');
        Route::get('/poll', [ChatController::class, 'poll'])->name('chat.poll');
        Route::post('/messages', [ChatController::class, 'send'])->name('chat.send')->middleware(['module:chat.send', 'throttle:60,1']);
        Route::delete('/messages/{id}', [ChatController::class, 'destroy'])->name('chat.destroy')->whereNumber('id');
    });

    Route::middleware('module:calendar')->group(function () {
        Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar');
        Route::get('/calendar/events', [CalendarController::class, 'events'])->name('calendar.events');
    });

    Route::middleware('module:documents')->prefix('documents')->name('documents.')->group(function () {
        Route::get('/', [DocumentController::class, 'index'])->name('index');
        Route::get('/create', [DocumentController::class, 'create'])->name('create')->middleware('module:documents.create');
        Route::post('/', [DocumentController::class, 'store'])->name('store')->middleware('module:documents.create');
        Route::get('/{document}', [DocumentController::class, 'show'])->name('show');
        Route::get('/{document}/edit', [DocumentController::class, 'edit'])->name('edit')->middleware('module:documents.edit');
        Route::put('/{document}', [DocumentController::class, 'update'])->name('update')->middleware('module:documents.edit');
        Route::post('/{document}/versions', [DocumentController::class, 'newVersion'])->name('versions.store')->middleware('module:documents.create');
        Route::get('/{document}/versions/{version}', [DocumentController::class, 'download'])->name('download');
        Route::get('/{document}/versions/{version}/preview', [DocumentController::class, 'preview'])->name('preview');
        Route::delete('/{document}', [DocumentController::class, 'destroy'])->name('destroy')->middleware('module:documents.delete');
    });

    Route::middleware('module:tasks')->prefix('tasks')->name('tasks.')->group(function () {
        Route::get('/board', [TaskController::class, 'board'])->name('board');
        Route::post('/from-template', [TaskController::class, 'fromTemplate'])->name('from-template')->middleware('module:tasks.create');
        Route::get('/attachments/{attachment}', [TaskController::class, 'attachmentDownload'])->name('attachments.download');
        Route::delete('/attachments/{attachment}', [TaskController::class, 'attachmentDestroy'])->name('attachments.destroy')->middleware('module:tasks.comment');
        Route::patch('/subtasks/{sub}/toggle', [TaskController::class, 'subtaskToggle'])->name('subtasks.toggle')->middleware('module:tasks.edit');
        Route::get('/{task}', [TaskController::class, 'show'])->name('show')->whereNumber('task');
        Route::post('/{task}/move', [TaskController::class, 'move'])->name('move')->whereNumber('task')->middleware('module:tasks.edit');
        Route::post('/{task}/subtasks', [TaskController::class, 'subtaskStore'])->name('subtasks.store')->whereNumber('task')->middleware('module:tasks.edit');
        Route::post('/{task}/comments', [TaskController::class, 'commentStore'])->name('comments.store')->whereNumber('task')->middleware('module:tasks.comment');
        Route::post('/{task}/attachments', [TaskController::class, 'attachmentStore'])->name('attachments.store')->whereNumber('task')->middleware('module:tasks.comment');
    });

    Route::middleware('module:reports')->prefix('reports')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('reports');
        Route::get('/print', [ReportController::class, 'print'])->name('reports.print')->middleware('module:reports.export');
        Route::get('/export', [ReportController::class, 'export'])->name('reports.export')->middleware('module:reports.export');
    });

    Route::middleware('module:sectors')->get('/sectors/{sector}', [SectorController::class, 'show'])->name('sectors.show');

    Route::middleware('module:backups')->prefix('backups')->name('backups.')->group(function () {
        Route::get('/', [BackupController::class, 'index'])->name('index');
        Route::post('/', [BackupController::class, 'store'])->name('store')->middleware('module:backups.create');
        Route::get('/{name}', [BackupController::class, 'download'])->name('download')->middleware('module:backups.download');
        Route::delete('/{name}', [BackupController::class, 'destroy'])->name('destroy')->middleware('module:backups.delete');
    });

    // generic CRUD for every module defined in config/modules.php
    Route::prefix('m/{module}')->middleware('module')->name('module.')->group(function () {
        Route::get('/', [ModuleController::class, 'index'])->name('index');
        Route::get('/create', [ModuleController::class, 'create'])->name('create');
        Route::post('/', [ModuleController::class, 'store'])->name('store');
        Route::get('/export', [ExcelController::class, 'export'])->name('export');
        Route::get('/template', [ExcelController::class, 'template'])->name('template');
        Route::get('/import', [ExcelController::class, 'importForm'])->name('import');
        Route::post('/import', [ExcelController::class, 'import'])->name('import.store');
        Route::get('/{id}/edit', [ModuleController::class, 'edit'])->name('edit')->whereNumber('id');
        Route::put('/{id}', [ModuleController::class, 'update'])->name('update')->whereNumber('id');
        Route::delete('/{id}', [ModuleController::class, 'destroy'])->name('destroy')->whereNumber('id');
    });
});
