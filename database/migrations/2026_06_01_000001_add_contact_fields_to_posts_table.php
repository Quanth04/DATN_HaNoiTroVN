<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            if (!Schema::hasColumn('posts', 'contact_name')) {
                $table->string('contact_name', 100)->nullable()->after('tiktok_url');
            }

            if (!Schema::hasColumn('posts', 'contact_phone')) {
                $table->string('contact_phone', 20)->nullable()->after('contact_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            if (Schema::hasColumn('posts', 'contact_phone')) {
                $table->dropColumn('contact_phone');
            }

            if (Schema::hasColumn('posts', 'contact_name')) {
                $table->dropColumn('contact_name');
            }
        });
    }
};
