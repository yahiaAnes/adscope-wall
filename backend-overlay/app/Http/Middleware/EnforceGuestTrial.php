<?php

namespace App\Http\Middleware;

use App\Services\GuestTrialService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * فحص سريع ومبكر فقط. الحجز الفعلي ذرّي داخل TrialController::search
 * (قيد UNIQUE على ip_hash) وبعد التحقق من صحة الطلب حتى لا يحرق طلبٌ خاطئ التجربة.
 */
class EnforceGuestTrial
{
    public function __construct(private GuestTrialService $trials)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->trials->findBlocking($request)) {
            return response()->json([
                'code' => 'TRIAL_USED',
                'message' => 'الاستعمال مجاني، لكن يجب تسجيل الدخول لمتابعة التصفح.',
            ], 403);
        }

        return $next($request);
    }
}
