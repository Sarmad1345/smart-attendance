<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('works_saturday')->default(true)->after('shift_end');
        });

        Schema::table('attendances', function (Blueprint $table) {
            // Some MySQL/MariaDB setups silently reset a TIMESTAMP column when the row is
            // updated (which check-out does). DATETIME never does that.
            $table->dateTime('check_in_at')->change();
            $table->string('source', 10)->default('agent')->after('late_minutes');
            $table->string('note')->nullable()->after('source');
            $table->foreignId('edited_by')->nullable()->after('note')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('edited_by');
            $table->dropColumn(['source', 'note']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('works_saturday');
        });
    }
};
