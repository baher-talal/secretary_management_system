<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\BelongsToDepartment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use Auditable, BelongsToDepartment;

    protected $guarded = [];

    public function category() { return $this->belongsTo(DocumentCategory::class, 'category_id'); }
    public function owner() { return $this->belongsTo(User::class, 'owner_id'); }
    public function versions() { return $this->hasMany(DocumentVersion::class)->orderByDesc('version'); }

    public function canView(User $u): bool
    {
        if ($u->isAdmin() || $this->owner_id === $u->id || $this->access === 'public') return true;
        return $this->access === 'restricted' && in_array($u->role?->name, ['secretary', 'manager'], true);
    }

    public function scopeVisibleTo(Builder $q, User $u): Builder
    {
        if ($u->isAdmin()) return $q;
        return $q->where(function ($w) use ($u) {
            $w->where('access', 'public')->orWhere('owner_id', $u->id);
            if (in_array($u->role?->name, ['secretary', 'manager'], true)) $w->orWhere('access', 'restricted');
        });
    }
}
