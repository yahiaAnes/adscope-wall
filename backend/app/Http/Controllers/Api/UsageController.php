<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApifyUsageEvent;
use App\Services\Apify\ApifyCostCalculator;
use App\Services\Apify\ApifyUsageRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** تكلفة Apify للمستخدم الحالي: الإجمالي، التوزيع على الـ Actors، وآخر عمليات التشغيل. */
class UsageController extends Controller
{
    public function __invoke(Request $request, ApifyUsageRecorder $usage): JsonResponse
    {
        $user = $request->user();

        $recent = ApifyUsageEvent::where('user_id', $user->id)
            ->latest('id')->limit(50)->get()
            ->map(fn (ApifyUsageEvent $e) => [
                'id' => $e->id,
                'actor' => $e->actor,
                'actor_label' => ApifyCostCalculator::label($e->actor),
                'keyword' => $e->keyword,
                'status' => $e->status,
                'results' => $e->results,
                'cost_usd' => round($e->cost(), 6),
                'priced_by' => $e->actual_cost_usd !== null ? 'apify' : 'estimated',
                'search_id' => $e->search_id,
                'at' => $e->recorded_at?->toIso8601String(),
            ]);

        return response()->json([
            'summary' => $usage->userSummary($user->id),
            'recent' => $recent,
        ]);
    }
}
