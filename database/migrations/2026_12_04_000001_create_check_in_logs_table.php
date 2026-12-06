<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every check-in attempt a laptop makes, success or failure, so the admin
        // can see in the panel why attendance is or is not being marked.
        Schema::create('check_in_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('device_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ssid', 64)->nullable();   // what the laptop reported
            $table->string('bssid', 64)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->unsignedSmallInteger('status');    // HTTP status returned
            $table->string('result', 40)->index();     // success | already | invalid_token | not_office_network | wrong_ip | validation_error
            $table->string('message')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('check_in_logs');
    }
};
