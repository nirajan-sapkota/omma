<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('printer_settings', function (Blueprint $table) {
            $table->string('bill_target', 10)->default('thermal')->after('connection_type');
            $table->string('label_printer_name', 160)->nullable()->after('printer_name');
            $table->unsignedSmallInteger('label_width_mm')->default(100)->after('label_printer_name');
            $table->string('label_media', 20)->default('continuous')->after('label_width_mm');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('printer_settings', function (Blueprint $table) {
            $table->dropColumn([
                'bill_target',
                'label_printer_name',
                'label_width_mm',
                'label_media',
            ]);
        });
    }
};
