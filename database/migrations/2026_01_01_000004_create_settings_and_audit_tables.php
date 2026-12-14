<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_details', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160)->default('Laboratory POS');
            $table->string('logo_path')->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 60)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('pan_vat', 60)->nullable();
            $table->string('website', 120)->nullable();
            $table->text('receipt_header')->nullable();
            $table->text('receipt_footer')->nullable();
            $table->string('currency', 10)->default('NPR');
            $table->string('currency_symbol', 10)->default('Rs.');
            $table->string('date_format', 30)->default('Y-m-d');
            $table->string('timezone', 60)->default('Asia/Kathmandu');
            $table->string('billing_rule', 20)->default('performed');
            $table->timestamps();
        });

        Schema::create('printer_settings', function (Blueprint $table) {
            $table->id();
            $table->string('brand', 40)->default('Generic');
            $table->string('model', 80)->default('Generic ESC/POS');
            $table->string('connection_type', 20)->default('windows');
            $table->string('printer_name', 160)->nullable();
            $table->string('ip_address', 60)->nullable();
            $table->unsignedInteger('port')->default(9100);
            $table->string('serial_port', 20)->nullable();
            $table->unsignedInteger('baud_rate')->default(9600);
            $table->unsignedSmallInteger('paper_width')->default(80);
            $table->string('encoding', 20)->default('CP437');
            $table->unsignedTinyInteger('density')->default(8);
            $table->boolean('auto_print')->default(false);
            $table->boolean('open_drawer')->default(false);
            $table->boolean('print_logo')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('email_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(false);
            $table->boolean('send_on_logout')->default(true);
            $table->json('recipients')->nullable();
            $table->string('from_address', 160)->nullable();
            $table->string('from_name', 160)->nullable();
            $table->string('smtp_host', 160)->nullable();
            $table->unsignedInteger('smtp_port')->default(587);
            $table->string('smtp_username', 160)->nullable();
            $table->text('smtp_password')->nullable();
            $table->string('smtp_encryption', 20)->default('tls');
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name', 160)->nullable();
            $table->string('action', 60)->index();
            $table->string('module', 40)->index();
            $table->text('description')->nullable();
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('meta')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['created_at', 'action']);
        });

        Schema::create('user_sessions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('login_at');
            $table->dateTime('logout_at')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('status', 20)->default('open')->index();
            $table->timestamps();

            $table->index(['user_id', 'login_at']);
        });

        Schema::create('logout_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_session_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('file_path');
            $table->json('summary')->nullable();
            $table->string('email_status', 20)->default('pending')->index();
            $table->text('email_error')->nullable();
            $table->text('recipients')->nullable();
            $table->dateTime('generated_at');
            $table->dateTime('emailed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logout_reports');
        Schema::dropIfExists('user_sessions');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('email_settings');
        Schema::dropIfExists('printer_settings');
        Schema::dropIfExists('company_details');
    }
};
