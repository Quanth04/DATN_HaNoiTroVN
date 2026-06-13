<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'push_credits')) {
                $table->unsignedInteger('push_credits')->default(0)->after('balance');
            }

            if (!Schema::hasColumn('users', 'hot_ad_credits')) {
                $table->unsignedInteger('hot_ad_credits')->default(0)->after('push_credits');
            }
        });

        Schema::table('posts', function (Blueprint $table) {
            if (!Schema::hasColumn('posts', 'hot_ad_expires_at')) {
                $table->timestamp('hot_ad_expires_at')->nullable()->after('pushed_at');
            }

            if (!Schema::hasColumn('posts', 'hot_ad_priority')) {
                $table->unsignedInteger('hot_ad_priority')->default(0)->after('hot_ad_expires_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            if (Schema::hasColumn('posts', 'hot_ad_priority')) {
                $table->dropColumn('hot_ad_priority');
            }

            if (Schema::hasColumn('posts', 'hot_ad_expires_at')) {
                $table->dropColumn('hot_ad_expires_at');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'hot_ad_credits')) {
                $table->dropColumn('hot_ad_credits');
            }

            if (Schema::hasColumn('users', 'push_credits')) {
                $table->dropColumn('push_credits');
            }
        });
    }
};
