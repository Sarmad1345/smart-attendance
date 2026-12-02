<?php

use App\Models\Attendance;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            // Minutes after office start; 0 means on time. Saved at check-in so that
            // changing office hours later does not rewrite history.
            $table->unsignedSmallInteger('late_minutes')->default(0)->after('check_out_at');
        });

        // Fill in existing rows using the current office hours.
        Attendance::query()->each(function (Attendance $attendance) {
            $attendance->late_minutes = Attendance::lateMinutesFor($attendance->check_in_at);
            $attendance->saveQuietly();
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn('late_minutes');
        });
    }
};
