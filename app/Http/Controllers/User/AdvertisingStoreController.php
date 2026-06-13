<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\AdvertisingPackage;
use App\Models\Post;
use App\Models\User;
use App\Models\UserAdvertisingPackage;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdvertisingStoreController extends Controller
{
    public function index()
    {
        $packages = AdvertisingPackage::where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->groupBy('type');

        $posts = Post::where('user_id', Auth::id())
            ->where('status', 'approved')
            ->where('is_visible_owner', true)
            ->where('is_visible_admin', true)
            ->latest()
            ->get(['id', 'title', 'slug', 'hot_ad_expires_at']);

        return view('user.advertising-store.index', [
            'comboPackages' => $packages->get('combo', collect()),
            'hotPackages' => $packages->get('hot', collect()),
            'pushPackages' => $packages->get('push', collect()),
            'posts' => $posts,
            'activeTab' => request('tab', 'combo'),
        ]);
    }

    public function purchase(Request $request, AdvertisingPackage $package)
    {
        abort_unless($package->is_active, 404);

        $data = $request->validate([
            'post_id' => ['nullable', 'integer', 'exists:posts,id'],
        ]);

        if ($package->type === 'hot' && empty($data['post_id'])) {
            return back()->with('error', 'Vui lòng chọn tin đăng muốn nâng cấp quảng cáo HOT.');
        }

        try {
            DB::transaction(function () use ($package, $data) {
                $user = User::whereKey(Auth::id())->lockForUpdate()->firstOrFail();

                $wallet = Wallet::firstOrCreate(
                    ['user_id' => $user->id],
                    ['balance' => (int) $user->balance, 'total_deposit' => 0]
                );
                $wallet = Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();

                if ($wallet->balance < $package->price) {
                    throw new \RuntimeException('Số dư ví không đủ để mua gói này.');
                }

                $post = null;
                if ($package->type === 'hot') {
                    $post = Post::where('user_id', $user->id)
                        ->where('status', 'approved')
                        ->where('is_visible_owner', true)
                        ->where('is_visible_admin', true)
                        ->whereKey($data['post_id'])
                        ->lockForUpdate()
                        ->firstOrFail();
                }

                $before = (int) $wallet->balance;
                $after = $before - (int) $package->price;

                $wallet->balance = $after;
                $wallet->save();

                $user->balance = $after;
                $user->push_credits = (int) $user->push_credits + (int) $package->push_credits;
                $user->hot_ad_credits = (int) $user->hot_ad_credits + ($package->type === 'combo' ? (int) $package->hot_slots : 0);
                $user->save();

                $start = now();
                $end = $package->duration_days > 0 ? now()->addDays($package->duration_days) : null;

                if ($post) {
                    $this->applyHotToPost($post, $package->duration_days, $package->priority);
                }

                UserAdvertisingPackage::create([
                    'user_id' => $user->id,
                    'advertising_package_id' => $package->id,
                    'post_id' => $post?->id,
                    'remaining_hot_slots' => $package->type === 'combo' ? $package->hot_slots : 0,
                    'remaining_push_credits' => $package->push_credits,
                    'start_date' => $start,
                    'end_date' => $end,
                    'status' => $package->type === 'hot' ? 'used' : 'active',
                ]);

                WalletTransaction::create([
                    'user_id' => $user->id,
                    'wallet_id' => $wallet->id,
                    'transaction_code' => 'ADS' . now()->format('YmdHis') . strtoupper(Str::random(4)),
                    'type' => 'payment',
                    'amount' => $package->price,
                    'balance_before' => $before,
                    'balance_after' => $after,
                    'payment_gateway' => 'manual',
                    'status' => 'success',
                    'description' => 'Mua gói quảng cáo: ' . $package->name,
                    'transactionable_type' => AdvertisingPackage::class,
                    'transactionable_id' => $package->id,
                    'requested_at' => now(),
                    'processed_at' => now(),
                    'admin_note' => 'Người dùng mua gói quảng cáo/đẩy tin bằng số dư ví.',
                ]);
            });

            return back()->with('success', 'Mua gói thành công.');
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Không thể mua gói lúc này. Vui lòng thử lại.');
        }
    }

    public function applyHotCredit(Request $request)
    {
        $data = $request->validate([
            'post_id' => ['required', 'integer', 'exists:posts,id'],
        ]);

        try {
            DB::transaction(function () use ($data) {
                $user = User::whereKey(Auth::id())->lockForUpdate()->firstOrFail();

                if ((int) $user->hot_ad_credits < 1) {
                    throw new \RuntimeException('Bạn chưa có lượt nâng HOT. Vui lòng mua gói quảng cáo trước.');
                }

                $post = Post::where('user_id', $user->id)
                    ->where('status', 'approved')
                    ->where('is_visible_owner', true)
                    ->where('is_visible_admin', true)
                    ->whereKey($data['post_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $user->hot_ad_credits = (int) $user->hot_ad_credits - 1;
                $user->save();

                $this->applyHotToPost($post, 30, 25);
            });

            return back()->with('success', 'Đã nâng HOT cho tin đăng bằng lượt có sẵn.');
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Không thể nâng HOT lúc này. Vui lòng thử lại.');
        }
    }

    private function applyHotToPost(Post $post, int $durationDays, int $priority): void
    {
        $base = $post->hot_ad_expires_at && $post->hot_ad_expires_at->isFuture()
            ? $post->hot_ad_expires_at
            : now();

        $post->update([
            'hot_ad_expires_at' => $base->copy()->addDays(max(1, $durationDays)),
            'hot_ad_priority' => max((int) $post->hot_ad_priority, $priority),
            'pushed_at' => now(),
        ]);
    }
}
