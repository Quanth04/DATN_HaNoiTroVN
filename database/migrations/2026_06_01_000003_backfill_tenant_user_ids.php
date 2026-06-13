<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $users = DB::table('users')
            ->select('id', 'email', 'phone')
            ->get();

        $usersByEmail = [];
        $usersByPhone = [];

        foreach ($users as $user) {
            $email = $user->email ? mb_strtolower(trim($user->email)) : null;
            $phone = $this->digits($user->phone);

            if ($email) {
                $usersByEmail[$email] = $user->id;
            }

            if ($phone) {
                $usersByPhone[$phone] = $user->id;
            }
        }

        DB::table('tenants')
            ->whereNull('user_id')
            ->orderBy('id')
            ->chunkById(100, function ($tenants) use ($usersByEmail, $usersByPhone) {
                foreach ($tenants as $tenant) {
                    $email = $tenant->email ? mb_strtolower(trim($tenant->email)) : null;
                    $phone = $this->digits($tenant->phone);
                    $userId = ($email && isset($usersByEmail[$email]))
                        ? $usersByEmail[$email]
                        : ($usersByPhone[$phone] ?? null);

                    if ($userId) {
                        DB::table('tenants')
                            ->where('id', $tenant->id)
                            ->update(['user_id' => $userId]);
                    }
                }
            });
    }

    public function down(): void
    {
        //
    }

    private function digits(?string $value): ?string
    {
        $digits = $value ? preg_replace('/\D+/', '', $value) : null;

        return $digits ?: null;
    }
};
