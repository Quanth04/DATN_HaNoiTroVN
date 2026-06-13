<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE contracts MODIFY status ENUM('draft','pending_confirmation','active','ended','cancelled','expired','liquidated','rejected') NOT NULL DEFAULT 'draft'");
            try {
                Schema::table('contracts', function (Blueprint $table) {
                    $table->dropForeign(['property_id']);
                });
            } catch (\Throwable $exception) {
                //
            }
        }

        Schema::table('contracts', function (Blueprint $table) {
            if (Schema::hasColumn('contracts', 'property_id')) {
                $table->foreignId('property_id')->nullable()->change();
                $table->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
            }
            if (!Schema::hasColumn('contracts', 'terms')) {
                $table->longText('terms')->nullable()->after('note');
            }
            if (!Schema::hasColumn('contracts', 'signed_at')) {
                $table->timestamp('signed_at')->nullable()->after('end_date');
            }
            if (!Schema::hasColumn('contracts', 'confirmed_at')) {
                $table->timestamp('confirmed_at')->nullable()->after('signed_at');
            }
            if (!Schema::hasColumn('contracts', 'confirmed_by')) {
                $table->foreignId('confirmed_by')->nullable()->after('confirmed_at')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('contracts', 'locked_at')) {
                $table->timestamp('locked_at')->nullable()->after('confirmed_by');
            }
            if (!Schema::hasColumn('contracts', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable()->after('locked_at');
            }
            if (!Schema::hasColumn('contracts', 'cancel_reason')) {
                $table->text('cancel_reason')->nullable()->after('cancelled_at');
            }
            if (!Schema::hasColumn('contracts', 'reject_reason')) {
                $table->text('reject_reason')->nullable()->after('cancel_reason');
            }
            if (!Schema::hasColumn('contracts', 'official_pdf_path')) {
                $table->string('official_pdf_path')->nullable()->after('reject_reason');
            }
        });

        Schema::table('contract_tenants', function (Blueprint $table) {
            if (!Schema::hasColumn('contract_tenants', 'confirmation_status')) {
                $table->enum('confirmation_status', ['pending', 'accepted', 'rejected'])->default('pending')->after('role');
            }
            if (!Schema::hasColumn('contract_tenants', 'confirmed_at')) {
                $table->timestamp('confirmed_at')->nullable()->after('confirmation_status');
            }
            if (!Schema::hasColumn('contract_tenants', 'rejected_at')) {
                $table->timestamp('rejected_at')->nullable()->after('confirmed_at');
            }
        });

        if (!Schema::hasTable('contract_files')) {
            Schema::create('contract_files', function (Blueprint $table) {
                $table->id();
                $table->foreignId('contract_id')->constrained('contracts')->cascadeOnDelete();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->enum('type', ['pdf', 'paper_image', 'handover', 'other'])->default('other');
                $table->string('path');
                $table->string('original_name')->nullable();
                $table->timestamps();

                $table->index(['contract_id', 'type']);
            });
        }

        if (!Schema::hasTable('contract_status_logs')) {
            Schema::create('contract_status_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('contract_id')->constrained('contracts')->cascadeOnDelete();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('from_status')->nullable();
                $table->string('to_status');
                $table->text('note')->nullable();
                $table->timestamps();

                $table->index(['contract_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_status_logs');
        Schema::dropIfExists('contract_files');

        Schema::table('contract_tenants', function (Blueprint $table) {
            foreach (['rejected_at', 'confirmed_at', 'confirmation_status'] as $column) {
                if (Schema::hasColumn('contract_tenants', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('contracts', function (Blueprint $table) {
            foreach ([
                'official_pdf_path',
                'reject_reason',
                'cancel_reason',
                'cancelled_at',
                'locked_at',
                'confirmed_by',
                'confirmed_at',
                'signed_at',
                'terms',
            ] as $column) {
                if (Schema::hasColumn('contracts', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE contracts MODIFY status ENUM('active','ended','cancelled','expired','liquidated') NOT NULL DEFAULT 'active'");
        }
    }
};
