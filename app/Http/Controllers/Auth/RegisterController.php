<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Mail\SendOtpMail;

class RegisterController extends Controller
{

    use RegistersUsers;

    protected $redirectTo = '/';

    public function __construct()
    {
        $this->middleware('guest');
    }

    protected function validator(array $data)
    {
        return Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:15', 'unique:users'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'referred_by' => ['nullable', 'string', 'max:10', 'exists:users,phone'],
        ], [
            'referred_by.exists' => 'SĐT giới thiệu không tồn tại'
        ]);
    }

    protected function create(array $data)
    {
        $referrer = null;

        if (!empty($data['referred_by'])) {
            $referrer = User::where('phone', $data['referred_by'])->first();
        }

        $user = User::create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'],
            'password' => $data['password'],
            'referred_by' => $referrer?->id // chuẩn
        ]);

        $roleName = 'user';
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => $roleName]);
        $user->assignRole($roleName);

        return $user;
    }

    protected function registered(\Illuminate\Http\Request $request, $user)
    {
        if ($user->email) {
            $otp = rand(100000, 999999);

            session([
                'otp' => $otp,
                'otp_expired_at' => now()->addMinutes(5),
                'otp_email' => strtolower(trim($user->email)),
            ]);

            try {
                Mail::to($user->email)->send(new SendOtpMail($otp));

                return redirect()->route('verify.auth_landlord')
                    ->with('success', 'Vui lòng nhập mã OTP đã được gửi đến email của bạn.');
            } catch (\Throwable $e) {
                Log::error('Register OTP mail error: ' . $e->getMessage());

                return redirect()->route('verify.auth_landlord')
                    ->with('error', 'Tài khoản đã được tạo nhưng chưa gửi được mã OTP do cấu hình email. Vui lòng bấm "Gửi mã" để thử lại hoặc kiểm tra cấu hình SMTP.');
            }
        }

        return redirect($this->redirectTo);
    }
}
