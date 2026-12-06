<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /** Firebase is removed: no push tokens, and files always live on the server's own disk. */
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['fcm_token', 'notify_fcm']));
        Schema::table('document_versions', fn (Blueprint $t) => $t->dropColumn('disk'));
        Schema::table('task_attachments', fn (Blueprint $t) => $t->dropColumn('disk'));
    }

    public function down(): void
    {
        // intentionally irreversible
    }
};
