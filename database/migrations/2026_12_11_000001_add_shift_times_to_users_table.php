<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Per-employee office timing ("HH:MM"). Empty means the company's office hours. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('shift_start', 5)->nullable()->after('employee_code');
            $table->string('shift_end', 5)->nullable()->after('shift_start');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['shift_start', 'shift_end']);
        });
    }
};
