<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    /**
     * Redirect the user to Google's OAuth consent screen.
     */
    public function redirect(Request $request)
    {
        // Optional: remember where to send the user after login.
        if ($request->filled('redirect')) {
            $request->session()->put('oauth_redirect', $request->string('redirect')->toString());
        }

        // These routes are reachable from a plain browser click (<a href>), so a
        // failure must render a readable HTML page — never a JSON error body.
        try {
            return Socialite::driver('google')
                ->scopes(['openid', 'profile', 'email'])
                ->with(['prompt' => 'select_account'])
                ->redirect();
        } catch (\Throwable $e) {
            return $this->failure($e, 'تعذّر بدء تسجيل الدخول', 'redirect');
        }
    }

    /**
     * Handle the callback from Google, create/login the user, then send
     * the SPA back to the frontend with a session cookie.
     */
    public function callback(Request $request)
    {
        $frontend = $this->frontendUrl();

        // Most common production failure: the login was STARTED on one host but
        // Google calls this route back on another (e.g. the user opened
        // adscope.souqify.app but GOOGLE_REDIRECT_URI points at
        // adscope-panel.souqify.app). The session cookie — and with it the OAuth
        // `state` — is host-scoped, so the browser never sends it here and the
        // exchange fails with a generic "invalid state". Say so explicitly.
        if (! $request->filled('state') || ! $request->session()->has('state')) {
            return $this->failure(
                new \RuntimeException('OAuth callback arrived without a matching state in this host\'s session (started on '.$request->getHost().').'),
                'انتهت صلاحية الجلسة',
                'callback',
                'لم نتمكّن من إكمال تسجيل الدخول. غالبًا انتهت صلاحية الجلسة أو أنَّ الصفحة فُتحت من نطاق مختلف. أعد المحاولة من نفس الرابط.',
            );
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            return $this->failure($e, 'تعذّر إكمال تسجيل الدخول', 'callback');
        }

        $user = User::where('google_id', $googleUser->getId())
            ->orWhere('email', $googleUser->getEmail())
            ->first();

        if ($user) {
            // Link the Google account if it wasn't linked yet.
            if (! $user->google_id) {
                $user->forceFill(['google_id' => $googleUser->getId()])->save();
            }
        } else {
            $user = User::create([
                'name' => $googleUser->getName() ?: $googleUser->getNickname() ?: 'Google User',
                'email' => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                // No local password: random secret that can't be guessed/logged in with.
                'password' => Str::random(64),
            ]);
        }

        // Google has already verified this email address.
        if (! $user->hasVerifiedEmail()) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::guard('web')->login($user, true);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        $target = $request->session()->pull('oauth_redirect') ?: '/app';
        $separator = str_contains($target, '?') ? '&' : '?';

        return redirect($frontend.$target.$separator.'oauth=success');
    }

    /**
     * Log the real cause, then render a friendly HTML page (never JSON, never a
     * stack trace) so a broken deploy doesn't dump internals into the browser.
     */
    private function failure(\Throwable $e, string $heading, string $retryAction, ?string $message = null): Response
    {
        Log::error('Google OAuth failed ('.$retryAction.'): '.$e->getMessage(), [
            'exception' => $e,
        ]);

        $frontend = $this->frontendUrl();

        return response()->view('auth.error', [
            'heading' => $heading,
            'message' => $message ?? 'حدث خطأ غير متوقع أثناء تسجيل الدخول باستخدام Google. حاول مرة أخرى.',
            'retryUrl' => route('oauth.google.redirect'),
            'loginUrl' => $frontend.'/login',
        ], 500);
    }

    private function frontendUrl(): string
    {
        return rtrim((string) config('services.frontend_url', env('FRONTEND_URL', 'http://localhost:5173')), '/');
    }
}
