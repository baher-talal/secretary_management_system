<?php

namespace App\Http\Controllers;

use App\Models\{Task, TaskAttachment, TaskComment, TaskTemplate, User};
use App\Services\FileStore;
use App\Services\Notifier;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    private const STATUSES = ['todo', 'in_progress', 'done'];

    private function authorizeTask(Request $r, Task $task): void
    {
        abort_unless(Task::visibleTo($r->user())->whereKey($task->id)->exists(), 403);
    }

    /** Kanban board. */
    public function board(Request $r)
    {
        $u = $r->user();
        $tasks = Task::visibleTo($u)->whereNull('parent_id')->with('assignee')->withCount('children')
            ->where(fn ($q) => $q->where('status', '!=', 'done')->orWhere('completed_at', '>=', now()->subDays(30)))
            ->orderBy('due_date')->get()->groupBy('status');

        return view('tasks.board', [
            'columns' => ['todo' => 'للتنفيذ', 'in_progress' => 'جارية', 'done' => 'مكتملة'],
            'tasks' => $tasks,
            'templates' => TaskTemplate::orderBy('title')->get(),
            'users' => User::visibleToUser($u)->orderBy('name')->get(),
        ]);
    }

    public function move(Request $r, Task $task)
    {
        $this->authorizeTask($r, $task);
        $d = $r->validate(['status' => 'required|in:'.implode(',', self::STATUSES)]);
        $task->update($d);

        return $r->expectsJson() ? response()->json(['ok' => true]) : back()->with('ok', 'تم نقل المهمة');
    }

    public function show(Request $r, Task $task)
    {
        $this->authorizeTask($r, $task);
        abort_if($task->parent_id, 404);

        return view('tasks.show', ['task' => $task->load(['children', 'comments.user', 'attachments.user', 'assignee', 'creator'])]);
    }

    public function subtaskStore(Request $r, Task $task)
    {
        $this->authorizeTask($r, $task);
        $d = $r->validate(['title' => 'required|string|max:255']);

        Task::create(['title' => $d['title'], 'parent_id' => $task->id, 'assigned_to' => $task->assigned_to,
            'priority' => $task->priority, 'status' => 'todo', 'department_id' => $task->department_id]);

        return back()->with('ok', 'تمت إضافة المهمة الفرعية');
    }

    public function subtaskToggle(Request $r, Task $sub)
    {
        abort_unless($sub->parent_id, 404);
        $this->authorizeTask($r, $sub->parent);
        $sub->update(['status' => $sub->status === 'done' ? 'todo' : 'done']);
        return back();
    }

    public function commentStore(Request $r, Task $task)
    {
        $this->authorizeTask($r, $task);
        $d = $r->validate(['body' => 'required|string|max:2000']);

        TaskComment::create(['task_id' => $task->id, 'user_id' => $r->user()->id, 'body' => $d['body']]);

        foreach (array_unique(array_filter([$task->assigned_to, $task->created_by])) as $uid) {
            if ($uid !== $r->user()->id) Notifier::push(User::find($uid), 'تعليق جديد على مهمة', $task->title, route('tasks.show', $task->id), 'task');
        }
        return back()->with('ok', 'تمت إضافة التعليق');
    }

    public function attachmentStore(Request $r, Task $task)
    {
        $this->authorizeTask($r, $task);
        $r->validate(['file' => 'required|file|max:10240']);

        TaskAttachment::create(['task_id' => $task->id, 'user_id' => $r->user()->id] + FileStore::put($r->file('file'), 'tasks'));
        return back()->with('ok', 'تم رفع المرفق');
    }

    public function attachmentDownload(Request $r, TaskAttachment $attachment)
    {
        $this->authorizeTask($r, $attachment->task);
        return FileStore::download($attachment);
    }

    public function attachmentDestroy(Request $r, TaskAttachment $attachment)
    {
        $this->authorizeTask($r, $attachment->task);
        abort_unless($r->user()->seesAll() || $attachment->user_id === $r->user()->id, 403);
        $attachment->delete();
        return back()->with('ok', 'تم حذف المرفق');
    }

    /** Creates a task (+ its subtasks) from a template. */
    public function fromTemplate(Request $r)
    {
        $u = $r->user();
        $d = $r->validate(['template_id' => 'required|exists:task_templates,id', 'assigned_to' => 'required|exists:users,id', 'due_date' => 'nullable|date']);

        $template = TaskTemplate::findOrFail($d['template_id']);
        $assignee = $u->seesAll() ? User::visibleToUser($u)->findOrFail($d['assigned_to']) : $u;

        $task = Task::create([
            'title' => $template->title, 'description' => $template->description, 'priority' => $template->priority,
            'recurrence' => $template->recurrence, 'assigned_to' => $assignee->id, 'due_date' => $d['due_date'] ?? null,
            'status' => 'todo', 'department_id' => $template->department_id ?? $u->department_id,
        ]);

        foreach (array_filter(array_map('trim', preg_split('/\R/u', (string) $template->subtasks))) as $line) {
            Task::create(['title' => $line, 'parent_id' => $task->id, 'assigned_to' => $assignee->id, 'priority' => $task->priority,
                'status' => 'todo', 'department_id' => $task->department_id]);
        }

        $task->afterStore();
        return redirect()->route('tasks.show', $task)->with('ok', 'تم إنشاء المهمة من القالب');
    }
}
