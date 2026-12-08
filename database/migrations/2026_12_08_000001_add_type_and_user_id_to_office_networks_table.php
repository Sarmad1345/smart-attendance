<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('office_networks', function (Blueprint $table) {
            $table->string('type', 32)->default('office')->after('name')->index();
            $table->foreignId('user_id')->nullable()->after('type')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('office_networks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('type');
        });
    }
};
