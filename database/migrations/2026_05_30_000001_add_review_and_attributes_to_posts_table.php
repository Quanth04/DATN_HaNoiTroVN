<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->json('target_audience')->nullable()->after('description');
            $table->json('surroundings')->nullable()->after('target_audience');
            $table->string('tiktok_url', 500)->nullable()->after('surroundings');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn(['target_audience', 'surroundings', 'tiktok_url']);
        });
    }
};
