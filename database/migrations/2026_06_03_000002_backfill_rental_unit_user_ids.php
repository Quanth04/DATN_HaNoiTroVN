<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('rental_units', 'user_id')) {
            return;
        }

        DB::statement('UPDATE rental_units ru INNER JOIN properties p ON p.id = ru.property_id SET ru.user_id = p.user_id WHERE ru.user_id IS NULL');
    }

    public function down(): void
    {
        //
    }
};
