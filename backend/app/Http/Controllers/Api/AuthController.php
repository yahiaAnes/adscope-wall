<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Services\GuestTrialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request, GuestTrialService $trials): JsonResponse
    {
        $user = User::create($request->safe()->only(['name', 'email', 'password']));

        $trials->convert($request, $user);

        // Send email verification instead of auto-login
        $user->sendEmailVerificationNotification();

        return response()->json([
            'message' => 'تم إنشاء الحساب. يرجى التحقق من بريدك الإلكتروني لتفعيل الحساب.',
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $ok = Auth::guard('web')->attempt(
            $request->safe()->only(['email', 'password']),
            (bool) $request->boolean('remember'),
        );

        if (! $ok) {
            throw ValidationException::withMessages(['email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.']);
        }

        $request->session()->regenerate();
        $user = $request->user('web');
        $user->forceFill(['last_login_at' => now()])->save();

        return response()->json(['user' => $user->toApi()]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['ok' => true]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $request->user()->toApi()]);
    }

    // ---- Email verification -------------------------------------------------

    public function verify(Request $request)
    {
        if (! $request->hasValidSignature()) {
            return redirect(
                config('app.frontend_url') . '/email-verified?status=invalid'
            );
        }

        $user = User::findOrFail($request->route('id'));

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return redirect(
            config('app.frontend_url') . '/email-verified?status=success'
        );
    }

    public function resend(Request $request): JsonResponse
    {
        $request->validate(['email' => 'required|email:rfc']);

        $user = User::where('email', $request->email)->first();

        if (! $user) {
            // لا نكشف ما إذا كان البريد موجودًا لأسباب أمنية
            return response()->json(['message' => 'إذا كان البريد مسجلاً، ستتلقى رسالة التحقق.']);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'بريدك الإلكتروني مؤكد مسبقًا.'], 409);
        }

        $user->sendEmailVerificationNotification();

        return response()->json(['message' => 'تم إعادة إرسال رسالة التحقق إلى بريدك الإلكتروني.']);
    }

    // ---- Password forgot / reset -------------------------------------------

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => 'required|email:rfc']);

        $status = Password::broker('users')->sendResetLink(
            $request->only('email')
        );

        return $status === Password::RESET_LINK_SENT
            ? response()->json(['message' => 'إذا كان البريد مسجلاً، ستتلقى رابط إعادة تعيين كلمة المرور.'])
            : response()->json(['message' => 'تعذر إرسال رابط إعادة التعيين. حاول مرة أخرى.'], 500);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email:rfc',
            'password' => ['required', 'string', \Illuminate\Validation\Rules\Password::min(8), 'confirmed'],
        ]);

        $status = Password::broker('users')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));
                $user->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? response()->json(['message' => 'تم إعادة تعيين كلمة المرور بنجاح.'])
            : response()->json(['email' => [__($status)]], 422);
    }
}
