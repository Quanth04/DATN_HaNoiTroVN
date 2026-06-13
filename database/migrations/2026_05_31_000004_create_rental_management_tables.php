<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->enum('type', ['motel', 'apartment', 'whole_house', 'other'])->default('motel');
            $table->string('address');
            $table->string('province')->nullable();
            $table->string('district')->nullable();
            $table->string('ward')->nullable();
            $table->text('description')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'type']);
        });

        Schema::create('rental_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('name');
            $table->enum('type', ['room', 'apartment', 'whole_house'])->default('room');
            $table->string('floor')->nullable();
            $table->decimal('area', 10, 2)->nullable();
            $table->bigInteger('base_price')->default(0);
            $table->bigInteger('deposit_amount')->nullable();
            $table->bigInteger('electricity_price')->nullable();
            $table->bigInteger('water_price')->nullable();
            $table->bigInteger('service_price')->nullable();
            $table->enum('status', ['vacant', 'occupied', 'maintenance', 'inactive'])->default('vacant');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['property_id', 'status']);
            $table->index(['property_id', 'type']);
        });

        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('full_name');
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->string('identity_number')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('address')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['owner_id', 'phone']);
            $table->index(['owner_id', 'identity_number']);
        });

        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignId('rental_unit_id')->constrained('rental_units')->cascadeOnDelete();
            $table->string('contract_code', 50)->unique();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->bigInteger('rent_price')->default(0);
            $table->bigInteger('deposit_amount')->default(0);
            $table->enum('payment_cycle', ['monthly', 'quarterly', 'yearly'])->default('monthly');
            $table->unsignedTinyInteger('payment_due_day')->default(1);
            $table->enum('status', ['active', 'ended', 'cancelled', 'expired'])->default('active');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['owner_id', 'status']);
            $table->index(['rental_unit_id', 'status']);
        });

        Schema::create('contract_tenants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained('contracts')->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->enum('role', ['representative', 'member'])->default('member');
            $table->timestamps();

            $table->unique(['contract_id', 'tenant_id']);
            $table->index(['tenant_id', 'role']);
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('contract_id')->constrained('contracts')->cascadeOnDelete();
            $table->foreignId('rental_unit_id')->constrained('rental_units')->cascadeOnDelete();
            $table->string('invoice_code', 50)->unique();
            $table->unsignedTinyInteger('month');
            $table->unsignedSmallInteger('year');
            $table->bigInteger('room_amount')->default(0);
            $table->decimal('electricity_old_index', 10, 2)->nullable();
            $table->decimal('electricity_new_index', 10, 2)->nullable();
            $table->bigInteger('electricity_amount')->default(0);
            $table->decimal('water_old_index', 10, 2)->nullable();
            $table->decimal('water_new_index', 10, 2)->nullable();
            $table->bigInteger('water_amount')->default(0);
            $table->bigInteger('service_amount')->default(0);
            $table->bigInteger('other_amount')->default(0);
            $table->bigInteger('discount_amount')->default(0);
            $table->bigInteger('total_amount')->default(0);
            $table->enum('status', ['unpaid', 'paid', 'overdue', 'cancelled'])->default('unpaid');
            $table->date('due_date')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['owner_id', 'status']);
            $table->index(['contract_id', 'month', 'year']);
            $table->index(['rental_unit_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('contract_tenants');
        Schema::dropIfExists('contracts');
        Schema::dropIfExists('tenants');
        Schema::dropIfExists('rental_units');
        Schema::dropIfExists('properties');
    }
};
