<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /** Permanently removes the room-booking and communication modules from existing databases. */
    public function up(): void
    {
        foreach (['bookings', 'rooms', 'messages', 'contacts'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    public function down(): void
    {
        // intentionally irreversible
    }
};
