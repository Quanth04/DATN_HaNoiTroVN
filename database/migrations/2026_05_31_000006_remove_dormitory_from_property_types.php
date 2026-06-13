<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('properties')->where('type', 'dormitory')->update(['type' => 'other']);
        DB::statement("ALTER TABLE properties MODIFY type ENUM('motel','apartment','whole_house','other') NOT NULL DEFAULT 'motel'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE properties MODIFY type ENUM('motel','apartment','whole_house','dormitory','other') NOT NULL DEFAULT 'motel'");
    }
};
