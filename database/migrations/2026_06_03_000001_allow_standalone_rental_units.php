<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_units', function (Blueprint $table) {
            if (!Schema::hasColumn('rental_units', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            }
        });

        DB::statement('UPDATE rental_units ru INNER JOIN properties p ON p.id = ru.property_id SET ru.user_id = p.user_id WHERE ru.user_id IS NULL');

        Schema::table('rental_units', function (Blueprint $table) {
            try {
                $table->dropForeign(['property_id']);
            } catch (\Throwable $e) {
                //
            }
        });

        Schema::table('rental_units', function (Blueprint $table) {
            $table->foreignId('property_id')->nullable()->change();
            $table->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('rental_units', function (Blueprint $table) {
            try {
                $table->dropForeign(['property_id']);
            } catch (\Throwable $e) {
                //
            }
        });

        Schema::table('rental_units', function (Blueprint $table) {
            $table->foreignId('property_id')->nullable(false)->change();
            $table->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
        });

        Schema::table('rental_units', function (Blueprint $table) {
            if (Schema::hasColumn('rental_units', 'user_id')) {
                $table->dropConstrainedForeignId('user_id');
            }
        });
    }
};
