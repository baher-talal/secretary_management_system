<?php

namespace App\Models;

use App\Services\Notifier;
use App\Traits\Auditable;
use App\Traits\BelongsToDepartment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Appointment extends Model
{
    use Auditable, BelongsToDepartment;

    protected $guarded = [];
    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'reminded_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }

    /** Employees only see their own appointments. */
    public function scopeVisibleTo(Builder $q, User $u): Builder
    {
        return $u->seesAll() ? $q : $q->where('user_id', $u->id);
    }

    /** The same person cannot have two overlapping appointments. */
    public static function extraValidate(array $d, ?int $id): ?string
    {
        if (($d['status'] ?? 'scheduled') === 'cancelled') return null;

        $start = Carbon::parse($d['starts_at']);
        $end = Carbon::parse($d['ends_at']);

        $other = static::where('user_id', $d['user_id'])->where('status', '!=', 'cancelled')
            ->where('starts_at', '<', $end)->where('ends_at', '>', $start)
            ->when($id, fn ($q) => $q->where('id', '!=', $id))->first();

        return $other
            ? 'يوجد موعد متعارض لنفس المسؤول: '.$other->title.' ('.$other->starts_at->format('H:i').' - '.$other->ends_at->format('H:i').')'
            : null;
    }

    public function afterStore(): void
    {
        if ($this->user_id !== auth()->id()) {
            Notifier::push($this->user, 'موعد جديد', $this->title.' — '.$this->starts_at->format('Y-m-d H:i'),
                route('module.edit', ['appointments', $this->id]), 'appointment');
        }
    }
}
