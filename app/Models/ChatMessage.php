<?php

namespace App\Models;

use App\Traits\BelongsToDepartment;
use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    use BelongsToDepartment;

    protected $guarded = [];

    public function sender() { return $this->belongsTo(User::class, 'sender_id'); }
}
