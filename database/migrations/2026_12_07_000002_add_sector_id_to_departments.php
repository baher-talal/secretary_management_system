<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /** A department belongs to one sector (optional); deleting a sector leaves its departments unlinked. */
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $t) {
            $t->foreignId('sector_id')->nullable()->after('name')->constrained('sectors')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $t) {
            $t->dropForeign(['sector_id']);
            $t->dropColumn('sector_id');
        });
    }
};
