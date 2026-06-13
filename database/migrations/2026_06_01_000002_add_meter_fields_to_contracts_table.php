<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            if (!Schema::hasColumn('contracts', 'utilities_included')) {
                $table->boolean('utilities_included')->default(true)->after('payment_due_day');
            }

            if (!Schema::hasColumn('contracts', 'electricity_start_index')) {
                $table->decimal('electricity_start_index', 10, 2)->default(0)->after('electricity_price');
            }

            if (!Schema::hasColumn('contracts', 'electricity_billing_type')) {
                $table->string('electricity_billing_type', 30)->default('by_index')->after('electricity_start_index');
            }

            if (!Schema::hasColumn('contracts', 'electricity_meter_image')) {
                $table->string('electricity_meter_image')->nullable()->after('electricity_billing_type');
            }

            if (!Schema::hasColumn('contracts', 'water_start_index')) {
                $table->decimal('water_start_index', 10, 2)->default(0)->after('water_price');
            }

            if (!Schema::hasColumn('contracts', 'water_billing_type')) {
                $table->string('water_billing_type', 30)->default('by_index')->after('water_start_index');
            }

            if (!Schema::hasColumn('contracts', 'water_meter_image')) {
                $table->string('water_meter_image')->nullable()->after('water_billing_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            foreach ([
                'water_meter_image',
                'water_billing_type',
                'water_start_index',
                'electricity_meter_image',
                'electricity_billing_type',
                'electricity_start_index',
                'utilities_included',
            ] as $column) {
                if (Schema::hasColumn('contracts', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
