<?php

namespace App\Models;

use App\Services\Notifier;
use App\Traits\Auditable;
use App\Traits\BelongsToDepartment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use Auditable, BelongsToDepartment;

    protected $guarded = [];
    protected $casts = ['due_date' => 'date', 'completed_at' => 'datetime', 'overdue_notified_at' => 'datetime', 'recurred_at' => 'datetime'];

    public function assignee() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function parent() { return $this->belongsTo(self::class, 'parent_id'); }
    public function children() { return $this->hasMany(self::class, 'parent_id')->orderBy('id'); }
    public function comments() { return $this->hasMany(TaskComment::class)->latest(); }
    public function attachments() { return $this->hasMany(TaskAttachment::class)->latest(); }

    /** Employees only see tasks assigned to or created by them. */
    public function scopeVisibleTo(Builder $q, User $u): Builder
    {
        return $u->seesAll() ? $q : $q->where(fn ($w) => $w->where('assigned_to', $u->id)->orWhere('created_by', $u->id));
    }

    protected static function booted(): void
    {
        static::creating(fn (self $t) => $t->created_by ??= auth()->id());

        // workflow automation: stamp completion time
        static::saving(function (self $t) {
            if ($t->status === 'done' && ! $t->completed_at) $t->completed_at = now();
            if ($t->status !== 'done') $t->completed_at = null;
        });

        static::updated(function (self $t) {
            $url = route('tasks.show', $t->id);
            if ($t->wasChanged('assigned_to')) Notifier::push($t->assignee, 'تم تكليفك بمهمة', $t->title, $url, 'task');
            if ($t->wasChanged('status') && $t->status === 'done') {
                Notifier::push($t->creator, 'اكتملت مهمة', $t->title, $url, 'task');
                $t->spawnNextOccurrence();
            }
        });
    }

    /** Recurring tasks create their next occurrence (with fresh subtasks) when completed. */
    public function spawnNextOccurrence(): void
    {
        if ($this->recurrence === 'none' || $this->recurred_at || $this->parent_id) return;

        $base = $this->due_date ?? today();
        $next = match ($this->recurrence) {
            'daily' => $base->copy()->addDay(),
            'weekly' => $base->copy()->addWeek(),
            'monthly' => $base->copy()->addMonthNoOverflow(),
            default => null,
        };
        if (! $next) return;
        if ($next->lt(today())) $next = today();

        $copy = $this->only(['title', 'description', 'priority', 'recurrence', 'assigned_to', 'created_by', 'department_id']);
        $new = static::create($copy + ['status' => 'todo', 'due_date' => $next]);

        foreach (static::withoutGlobalScopes()->where('parent_id', $this->id)->get() as $sub) {
            static::create($sub->only(['title', 'assigned_to', 'created_by', 'department_id', 'priority'])
                + ['parent_id' => $new->id, 'status' => 'todo']);
        }

        $this->forceFill(['recurred_at' => now()])->saveQuietly();
        Notifier::push($new->assignee, 'مهمة متكررة جديدة', $new->title, route('tasks.show', $new->id), 'task');
    }

    public function afterStore(): void
    {
        Notifier::push($this->assignee, 'مهمة جديدة', $this->title, route('tasks.show', $this->id), 'task');
    }
}
