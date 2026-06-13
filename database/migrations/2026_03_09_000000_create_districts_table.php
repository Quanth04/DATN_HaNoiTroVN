<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('districts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('province_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('code', 20)->unique();
            $table->string('name', 150);
            $table->string('slug', 160)->index();

            $table->enum('type', ['district', 'town', 'city'])->default('district'); // quận/huyện/thị xã/thành phố thuộc tỉnh

            $table->timestamps();
            $table->unique(['province_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('districts');
    }
};
