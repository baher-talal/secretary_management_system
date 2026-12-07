<?php

use App\Support\Phone;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // ---- login by employee number, e-mail or mobile number
        Schema::table('users', function (Blueprint $t) {
            $t->string('email')->nullable()->unique();
            $t->boolean('notify_chat')->default(true);
        });

        // mobile numbers are stored in one normalised form (invalid ones are kept untouched)
        foreach (DB::table('users')->whereNotNull('phone')->get(['id', 'phone']) as $u) {
            $normalized = Phone::normalize($u->phone);
            if ($normalized !== $u->phone) DB::table('users')->where('id', $u->id)->update(['phone' => $normalized]);
        }

        // ---- department chat
        Schema::create('chat_messages', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('department_id');
            $t->unsignedBigInteger('sender_id');
            $t->unsignedBigInteger('recipient_id')->nullable(); // null = the department group chat
            $t->text('body');
            $t->timestamps();
            $t->index(['department_id', 'recipient_id', 'id'], 'chat_dept_recipient');
            $t->index(['sender_id', 'recipient_id'], 'chat_pair');
        });

        Schema::create('chat_reads', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('peer_id')->default(0); // 0 = group chat, otherwise the other user's id
            $t->unsignedBigInteger('last_read_id')->default(0);
            $t->unique(['user_id', 'peer_id']);
        });

        // ---- existing roles may use the chat
        foreach (DB::table('roles')->where('name', '!=', 'admin')->get() as $role) {
            $perms = json_decode($role->permissions ?? '[]', true) ?: [];
            DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode(array_values(array_unique(array_merge($perms, ['chat.view', 'chat.send']))))]);
        }
    }

    public function down(): void
    {
        // intentionally irreversible
    }
};
