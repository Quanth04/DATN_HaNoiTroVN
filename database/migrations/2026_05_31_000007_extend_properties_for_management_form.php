<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            if (!Schema::hasColumn('properties', 'area')) {
                $table->decimal('area', 10, 2)->nullable()->after('room_count');
            }

            if (!Schema::hasColumn('properties', 'street_address')) {
                $table->string('street_address')->nullable()->after('ward');
            }

            if (!Schema::hasColumn('properties', 'house_rules')) {
                $table->text('house_rules')->nullable()->after('description');
            }
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn(['area', 'street_address', 'house_rules']);
        });
    }
};
