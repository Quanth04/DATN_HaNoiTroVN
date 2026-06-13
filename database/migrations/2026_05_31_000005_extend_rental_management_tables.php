<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            if (!Schema::hasColumn('properties', 'image')) {
                $table->string('image')->nullable()->after('description');
            }
            if (!Schema::hasColumn('properties', 'room_count')) {
                $table->unsignedInteger('room_count')->nullable()->after('type');
            }
        });

        Schema::table('rental_units', function (Blueprint $table) {
            if (!Schema::hasColumn('rental_units', 'room_code')) {
                $table->string('room_code', 80)->nullable()->after('property_id');
            }
            if (!Schema::hasColumn('rental_units', 'max_occupants')) {
                $table->unsignedInteger('max_occupants')->nullable()->after('area');
            }
            if (!Schema::hasColumn('rental_units', 'current_electricity_index')) {
                $table->decimal('current_electricity_index', 10, 2)->nullable()->after('electricity_price');
            }
            if (!Schema::hasColumn('rental_units', 'current_water_index')) {
                $table->decimal('current_water_index', 10, 2)->nullable()->after('water_price');
            }
        });

        Schema::table('tenants', function (Blueprint $table) {
            if (!Schema::hasColumn('tenants', 'gender')) {
                $table->enum('gender', ['male', 'female', 'other'])->nullable()->after('date_of_birth');
            }
            if (!Schema::hasColumn('tenants', 'identity_issued_date')) {
                $table->date('identity_issued_date')->nullable()->after('identity_number');
            }
            if (!Schema::hasColumn('tenants', 'identity_issued_place')) {
                $table->string('identity_issued_place')->nullable()->after('identity_issued_date');
            }
            if (!Schema::hasColumn('tenants', 'identity_front_image')) {
                $table->string('identity_front_image')->nullable()->after('identity_issued_place');
            }
            if (!Schema::hasColumn('tenants', 'identity_back_image')) {
                $table->string('identity_back_image')->nullable()->after('identity_front_image');
            }
            if (!Schema::hasColumn('tenants', 'occupation')) {
                $table->string('occupation')->nullable()->after('email');
            }
            if (!Schema::hasColumn('tenants', 'hometown')) {
                $table->string('hometown')->nullable()->after('occupation');
            }
            if (!Schema::hasColumn('tenants', 'permanent_address')) {
                $table->string('permanent_address')->nullable()->after('address');
            }
            if (!Schema::hasColumn('tenants', 'temporary_address')) {
                $table->string('temporary_address')->nullable()->after('permanent_address');
            }
            if (!Schema::hasColumn('tenants', 'temporary_residence_registered')) {
                $table->boolean('temporary_residence_registered')->default(false)->after('temporary_address');
            }
            if (!Schema::hasColumn('tenants', 'emergency_contact_name')) {
                $table->string('emergency_contact_name')->nullable()->after('temporary_residence_registered');
            }
            if (!Schema::hasColumn('tenants', 'emergency_contact_relationship')) {
                $table->string('emergency_contact_relationship')->nullable()->after('emergency_contact_name');
            }
            if (!Schema::hasColumn('tenants', 'emergency_contact_phone')) {
                $table->string('emergency_contact_phone', 20)->nullable()->after('emergency_contact_relationship');
            }
        });

        Schema::table('contracts', function (Blueprint $table) {
            if (!Schema::hasColumn('contracts', 'liquidated_at')) {
                $table->timestamp('liquidated_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('contracts', 'liquidation_note')) {
                $table->text('liquidation_note')->nullable()->after('liquidated_at');
            }
            if (!Schema::hasColumn('contracts', 'bed_count')) {
                $table->unsignedInteger('bed_count')->nullable()->after('deposit_amount');
            }
            if (!Schema::hasColumn('contracts', 'electricity_price')) {
                $table->bigInteger('electricity_price')->nullable()->after('payment_due_day');
            }
            if (!Schema::hasColumn('contracts', 'water_price')) {
                $table->bigInteger('water_price')->nullable()->after('electricity_price');
            }
            if (!Schema::hasColumn('contracts', 'internet_amount')) {
                $table->bigInteger('internet_amount')->default(0)->after('water_price');
            }
            if (!Schema::hasColumn('contracts', 'garbage_amount')) {
                $table->bigInteger('garbage_amount')->default(0)->after('internet_amount');
            }
            if (!Schema::hasColumn('contracts', 'parking_amount')) {
                $table->bigInteger('parking_amount')->default(0)->after('garbage_amount');
            }
            if (!Schema::hasColumn('contracts', 'other_service_amount')) {
                $table->bigInteger('other_service_amount')->default(0)->after('parking_amount');
            }
        });

        Schema::table('invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('invoices', 'internet_amount')) {
                $table->bigInteger('internet_amount')->default(0)->after('service_amount');
            }
            if (!Schema::hasColumn('invoices', 'garbage_amount')) {
                $table->bigInteger('garbage_amount')->default(0)->after('internet_amount');
            }
            if (!Schema::hasColumn('invoices', 'parking_amount')) {
                $table->bigInteger('parking_amount')->default(0)->after('garbage_amount');
            }
            if (!Schema::hasColumn('invoices', 'debt_amount')) {
                $table->bigInteger('debt_amount')->default(0)->after('total_amount');
            }
            if (!Schema::hasColumn('invoices', 'paid_amount')) {
                $table->bigInteger('paid_amount')->default(0)->after('debt_amount');
            }
            if (!Schema::hasColumn('invoices', 'payment_note')) {
                $table->text('payment_note')->nullable()->after('paid_at');
            }
        });

        Schema::create('property_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('image_path');
            $table->boolean('is_cover')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['property_id', 'is_cover']);
        });

        Schema::create('contract_renewals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained('contracts')->cascadeOnDelete();
            $table->date('old_end_date')->nullable();
            $table->date('new_end_date');
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->string('name');
            $table->string('type')->nullable();
            $table->integer('quantity')->default(1);
            $table->bigInteger('unit_price')->default(0);
            $table->bigInteger('amount')->default(0);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE properties MODIFY type ENUM('motel','apartment','whole_house','dormitory','other') NOT NULL DEFAULT 'motel'");
            DB::statement("ALTER TABLE rental_units MODIFY status ENUM('vacant','occupied','reserved','maintenance','inactive','soon_expiring','debt') NOT NULL DEFAULT 'vacant'");
            DB::statement("ALTER TABLE contracts MODIFY status ENUM('active','ended','cancelled','expired','liquidated') NOT NULL DEFAULT 'active'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('contract_renewals');
        Schema::dropIfExists('property_images');

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE contracts MODIFY status ENUM('active','ended','cancelled','expired') NOT NULL DEFAULT 'active'");
            DB::statement("ALTER TABLE rental_units MODIFY status ENUM('vacant','occupied','maintenance','inactive') NOT NULL DEFAULT 'vacant'");
            DB::statement("ALTER TABLE properties MODIFY type ENUM('motel','apartment','whole_house','other') NOT NULL DEFAULT 'motel'");
        }

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn([
                'internet_amount',
                'garbage_amount',
                'parking_amount',
                'debt_amount',
                'paid_amount',
                'payment_note',
            ]);
        });

        Schema::table('contracts', function (Blueprint $table) {
            $table->dropColumn([
                'liquidated_at',
                'liquidation_note',
                'bed_count',
                'electricity_price',
                'water_price',
                'internet_amount',
                'garbage_amount',
                'parking_amount',
                'other_service_amount',
            ]);
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'gender',
                'identity_issued_date',
                'identity_issued_place',
                'identity_front_image',
                'identity_back_image',
                'occupation',
                'hometown',
                'permanent_address',
                'temporary_address',
                'temporary_residence_registered',
                'emergency_contact_name',
                'emergency_contact_relationship',
                'emergency_contact_phone',
            ]);
        });

        Schema::table('rental_units', function (Blueprint $table) {
            $table->dropColumn([
                'room_code',
                'max_occupants',
                'current_electricity_index',
                'current_water_index',
            ]);
        });

        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn(['image', 'room_count']);
        });
    }
};
