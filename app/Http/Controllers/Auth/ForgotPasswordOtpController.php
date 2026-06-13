<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use App\Mail\SendOtpMail;
use Illuminate\Support\Facades\Hash;

class ForgotPasswordOtpController extends Controller
{
    // 1. Hiển thị form nhập email (đã có ở auth.passwords.email)
    public function showLinkRequestForm()
    {
        return view('auth.passwords.email');
    }

    // 2. Xử lý gửi OTP
    public function sendOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email'
        ], [
            'email.exists' => 'Email này chưa được đăng ký trong hệ thống.'
        ]);

        $otp = rand(100000, 999999);
        session(['reset_password_email' => $request->email]);
        session(['reset_password_otp' => $otp]);
        session(['reset_password_otp_expires_at' => now()->addMinutes(5)]);

        Mail::to($request->email)->send(new SendOtpMail($otp));

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Mã OTP đã được gửi đến email của bạn.']);
        }

        return redirect()->route('password.otp.show')->with('success', 'Mã OTP đã được gửi đến email của bạn.');
    }

    // 3. Hiển thị form nhập OTP
    public function showOtpForm()
    {
        if (!session('reset_password_email')) {
            return redirect()->route('password.request');
        }
        return view('auth.passwords.otp');
    }

    // 4. Xử lý xác nhận OTP
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => 'required|numeric'
        ]);

        $sessionOtp = session('reset_password_otp');
        $expiresAt = session('reset_password_otp_expires_at');

        if (!$sessionOtp || !$expiresAt || now()->greaterThan($expiresAt)) {
            return back()->withErrors(['otp' => 'Mã OTP đã hết hạn hoặc không hợp lệ.']);
        }

        if ($request->otp != $sessionOtp) {
            return back()->withErrors(['otp' => 'Mã OTP không chính xác.']);
        }

        // OTP đúng -> Xóa OTP khỏi session, nhưng giữ lại email và đánh dấu là đã xác thực
        session()->forget(['reset_password_otp', 'reset_password_otp_expires_at']);
        session(['reset_password_verified' => true]);

        return redirect()->route('password.reset.show');
    }

    // 5. Hiển thị form nhập mật khẩu mới
    public function showResetForm()
    {
        if (!session('reset_password_verified') || !session('reset_password_email')) {
            return redirect()->route('password.request');
        }
        return view('auth.passwords.reset');
    }

    // 6. Xử lý đổi mật khẩu
    public function updatePassword(Request $request)
    {
        if (!session('reset_password_verified') || !session('reset_password_email')) {
            return redirect()->route('password.request');
        }

        $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::where('email', session('reset_password_email'))->first();
        if ($user) {
            $user->password = $request->password;
            $user->save();
        }

        // Dọn dẹp session
        session()->forget(['reset_password_email', 'reset_password_verified']);

        return redirect()->route('login')->with('success', 'Đổi mật khẩu thành công. Vui lòng đăng nhập bằng mật khẩu mới.');
    }
}
