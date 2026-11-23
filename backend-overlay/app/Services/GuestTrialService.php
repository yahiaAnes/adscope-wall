<?php

namespace App\Services;

use App\Models\GuestTrial;
use App\Models\Search;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * تجربة مجانية واحدة لكل زائر.
 *
 * - المنع: نفس الـ IP أو نفس الكوكي  (الكوكي يخفّف الحجب الخاطئ في شبكات الجوال CGNAT).
 * - الحجز ذرّي: قيد UNIQUE على ip_hash هو الحماية الحقيقية من الطلبات المتزامنة.
 * - الملكية (قراءة النتائج) بالكوكي فقط: الـ IP قد يشاركه آلاف المستخدمين.
 */
class GuestTrialService
{
    public function ipHash(Request $r): string
    {
        return hash('sha256', $r->ip().config('app.key'));
    }

    private function cookieName(): string
    {
        return config('adscope.trial.cookie', 'adscope_trial');
    }

    private function tokenHash(mixed $token): ?string
    {
        return is_string($token) && $token !== '' ? hash('sha256', $token.config('app.key')) : null;
    }

    /** التجربة التي تمنع هذا الزائر من بدء تجربة أخرى (نفس الـ IP أو نفس الكوكي). */
    public function findBlocking(Request $r): ?GuestTrial
    {
        $hash = $this->tokenHash($r->cookie($this->cookieName()));

        return GuestTrial::query()
            ->whereNull('released_at')
            ->where(function ($q) use ($r, $hash) {
                $q->where('ip_hash', $this->ipHash($r));
                if ($hash) {
                    $q->orWhere('cookie_token_hash', $hash);
                }
            })
            ->first();
    }

    /** التجربة الخاصة بهذا المتصفح (بالكوكي فقط). */
    public function findOwn(Request $r): ?GuestTrial
    {
        $hash = $this->tokenHash($r->cookie($this->cookieName()));

        return $hash ? GuestTrial::where('cookie_token_hash', $hash)->first() : null;
    }

    public function owns(Request $r, Search $search): bool
    {
        $trial = $this->findOwn($r);

        return $trial !== null && (int) $search->guest_trial_id === (int) $trial->id;
    }

    /**
     * يحجز التجربة. يرجع null إن كانت مستهلكة. يجب استدعاؤه داخل transaction
     * مع إنشاء البحث حتى لا تُحرق التجربة لو فشل الإنشاء.
     */
    public function reserve(Request $r): ?GuestTrial
    {
        $token = Str::random(40);
        $attrs = [
            'ip_hash' => $this->ipHash($r),
            'cookie_token_hash' => $this->tokenHash($token),
            'user_agent' => Str::limit((string) $r->userAgent(), 250, ''),
            'search_id' => null,
            'used_at' => now(),
            'released_at' => null,
        ];

        try {
            $trial = GuestTrial::create($attrs);
        } catch (UniqueConstraintViolationException) {
            // الـ IP له صف سابق: نعيد استعماله فقط إن كانت تجربته محرَّرة (فشل بحثه بسبب المزوّد)
            $reused = GuestTrial::where('ip_hash', $attrs['ip_hash'])->whereNotNull('released_at')->update($attrs);
            if (! $reused) {
                return null;
            }
            $trial = GuestTrial::where('ip_hash', $attrs['ip_hash'])->firstOrFail();
        }

        $trial->plainToken = $token;

        return $trial;
    }

    public function cookie(GuestTrial $trial): Cookie
    {
        return cookie($this->cookieName(), $trial->plainToken, 60 * 24 * 365 * 3);
    }

    /** عند التسجيل: اربط التجربة بالحساب الجديد لقياس التحويل. */
    public function convert(Request $r, User $user): void
    {
        $trial = $this->findOwn($r);
        if ($trial && ! $trial->converted_user_id) {
            $trial->update(['converted_user_id' => $user->id]);
        }
    }
}
