<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /** Visitor register for interviews and other visits (internal = from inside the company, external = from outside). */
    public function up(): void
    {
        Schema::create('visitors', function (Blueprint $t) {
            $t->id();
            $t->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $t->string('name');
            $t->string('phone', 20)->nullable();
            $t->string('national_id', 20)->nullable();
            $t->string('company')->nullable();
            $t->string('visitor_type', 10)->default('external');   // internal | external
            $t->foreignId('host_id')->constrained('users');
            $t->string('purpose', 20)->default('interview');      // interview | meeting | business | other
            $t->date('visit_date');
            $t->dateTime('check_in_at')->nullable();
            $t->dateTime('check_out_at')->nullable();
            $t->string('status', 20)->default('scheduled');        // scheduled | checked_in | checked_out | cancelled
            $t->text('notes')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitors');
    }
};
