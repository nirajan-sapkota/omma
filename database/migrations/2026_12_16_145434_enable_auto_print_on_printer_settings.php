<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every newly generated bill must print automatically, so turn
     * auto-print on for printer rows saved before it became the default.
     */
    public function up(): void
    {
        if (Schema::hasTable('printer_settings') && Schema::hasColumn('printer_settings', 'auto_print')) {
            DB::table('printer_settings')->update(['auto_print' => true]);
        }
    }

    /**
     * Irreversible by design: rows may have been created with auto-print
     * either on or off, so rolling back cannot know the previous values.
     */
    public function down(): void {}
};
