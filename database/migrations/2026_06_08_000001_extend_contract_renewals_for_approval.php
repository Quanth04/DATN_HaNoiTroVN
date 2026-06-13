<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contract_renewals', function (Blueprint $table) {
            if (!Schema::hasColumn('contract_renewals', 'proposed_rent_price')) {
                $table->bigInteger('proposed_rent_price')->nullable()->after('new_end_date');
            }

            if (!Schema::hasColumn('contract_renewals', 'proposed_deposit_amount')) {
                $table->bigInteger('proposed_deposit_amount')->nullable()->after('proposed_rent_price');
            }

            if (!Schema::hasColumn('contract_renewals', 'status')) {
                $table->string('status', 30)->default('accepted')->after('note');
            }

            if (!Schema::hasColumn('contract_renewals', 'tenant_note')) {
                $table->text('tenant_note')->nullable()->after('status');
            }

            if (!Schema::hasColumn('contract_renewals', 'tenant_decided_at')) {
                $table->timestamp('tenant_decided_at')->nullable()->after('tenant_note');
            }
        });
    }

    public function down(): void
    {
        Schema::table('contract_renewals', function (Blueprint $table) {
            foreach (['proposed_rent_price', 'proposed_deposit_amount', 'status', 'tenant_note', 'tenant_decided_at'] as $column) {
                if (Schema::hasColumn('contract_renewals', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
