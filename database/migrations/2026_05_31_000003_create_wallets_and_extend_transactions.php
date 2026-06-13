<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->bigInteger('balance')->default(0);
            $table->bigInteger('total_deposit')->default(0);
            $table->timestamps();
        });

        Schema::table('wallet_transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('wallet_transactions', 'wallet_id')) {
                $table->foreignId('wallet_id')->nullable()->after('user_id')->constrained('wallets')->nullOnDelete();
            }

            if (!Schema::hasColumn('wallet_transactions', 'bank_transaction_id')) {
                $table->string('bank_transaction_id')->nullable()->unique()->after('transaction_code');
            }

            if (!Schema::hasColumn('wallet_transactions', 'expired_at')) {
                $table->timestamp('expired_at')->nullable()->after('processed_at');
            }

            if (!Schema::hasColumn('wallet_transactions', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('expired_at');
            }
        });

        Schema::create('bank_webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->string('provider')->nullable();
            $table->string('bank_transaction_id')->nullable()->index();
            $table->string('transaction_code')->nullable()->index();
            $table->bigInteger('amount')->nullable();
            $table->string('status')->default('received');
            $table->json('payload')->nullable();
            $table->text('message')->nullable();
            $table->timestamps();
        });

        DB::table('users')
            ->select(['id', 'balance'])
            ->orderBy('id')
            ->chunkById(200, function ($users) {
                foreach ($users as $user) {
                    DB::table('wallets')->updateOrInsert(
                        ['user_id' => $user->id],
                        [
                            'balance' => (int) $user->balance,
                            'total_deposit' => (int) DB::table('wallet_transactions')
                                ->where('user_id', $user->id)
                                ->where('type', 'deposit')
                                ->where('status', 'success')
                                ->sum('amount'),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );
                }
            });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE wallet_transactions MODIFY type ENUM('deposit','payment','buy_membership','renew_membership','push_post','refund','admin_adjust','promotion') NOT NULL");
            DB::statement("ALTER TABLE wallet_transactions MODIFY status ENUM('pending','processing','success','failed','cancelled','expired') NOT NULL DEFAULT 'pending'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE wallet_transactions MODIFY status ENUM('pending','processing','success','failed','cancelled') NOT NULL DEFAULT 'pending'");
            DB::statement("ALTER TABLE wallet_transactions MODIFY type ENUM('deposit','buy_membership','renew_membership','push_post','refund','admin_adjust','promotion') NOT NULL");
        }

        Schema::dropIfExists('bank_webhook_logs');

        Schema::table('wallet_transactions', function (Blueprint $table) {
            if (Schema::hasColumn('wallet_transactions', 'paid_at')) {
                $table->dropColumn('paid_at');
            }

            if (Schema::hasColumn('wallet_transactions', 'expired_at')) {
                $table->dropColumn('expired_at');
            }

            if (Schema::hasColumn('wallet_transactions', 'bank_transaction_id')) {
                $table->dropUnique(['bank_transaction_id']);
                $table->dropColumn('bank_transaction_id');
            }

            if (Schema::hasColumn('wallet_transactions', 'wallet_id')) {
                $table->dropConstrainedForeignId('wallet_id');
            }
        });

        Schema::dropIfExists('wallets');
    }
};
