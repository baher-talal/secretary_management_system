<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /** The "has a department manager" flag on departments is removed permanently (any department may have one manager). */
    public function up(): void
    {
        if (Schema::hasColumn('departments', 'has_manager')) {
            Schema::table('departments', fn (Blueprint $t) => $t->dropColumn('has_manager'));
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('departments', 'has_manager')) {
            Schema::table('departments', fn (Blueprint $t) => $t->boolean('has_manager')->default(false));
        }
    }
};
