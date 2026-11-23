<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('office_networks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('ssid');
            $table->string('bssid', 17)->nullable()->index(); // router MAC, lowercase aa:bb:cc:dd:ee:ff
            $table->string('public_ip', 45)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('office_networks');
    }
};
