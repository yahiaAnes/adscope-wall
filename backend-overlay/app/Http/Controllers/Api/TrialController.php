<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSearchRequest;
use App\Models\Search;
use App\Models\SearchImage;
use App\Services\GuestTrialService;
use App\Services\SearchResults;
use App\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TrialController extends Controller
{
    public function __construct(private GuestTrialService $trials)
    {
    }

    /** هل استُهلكت التجربة؟ ومعها آخر بحث لهذا المتصفح ليُعاد عرضه عند تحديث الصفحة. */
    public function status(Request $request): JsonResponse
    {
        $own = $this->trials->findOwn($request);

        return response()->json([
            'used' => (bool) $this->trials->findBlocking($request),
            'search_id' => $own && ! $own->released_at ? $own->search_id : null,
        ]);
    }

    public function search(StoreSearchRequest $request, SearchService $service, SearchResults $results): JsonResponse
    {
        $image = null;
        if ($id = $request->integer('image_id')) {
            $image = SearchImage::where('id', $id)
                ->whereNull('user_id')
                ->where('ip_hash', $this->trials->ipHash($request))
                ->first();
        }

        // الحجز وإنشاء البحث في transaction واحد: لو فشل الإنشاء تُلغى التجربة المحجوزة.
        $created = DB::transaction(function () use ($request, $service, $image) {
            $trial = $this->trials->reserve($request);
            if (! $trial) {
                return null;
            }
            $search = $service->create(null, $trial, $request->validated(), $image);
            $trial->update(['search_id' => $search->id]);

            return [$trial, $search];
        });

        if (! $created) {
            return response()->json([
                'code' => 'TRIAL_USED',
                'message' => 'الاستعمال مجاني، لكن يجب تسجيل الدخول لمتابعة التصفح.',
            ], 403);
        }

        [$trial, $search] = $created;

        return response()->json(['search' => $results->meta($search)], 201)
            ->withCookie($this->trials->cookie($trial));
    }

    public function show(Request $request, Search $search, SearchResults $results): JsonResponse
    {
        abort_unless($this->trials->owns($request, $search), 404);

        return response()->json($results->payload(
            $search,
            $request->integer('ads_after'),
            $request->integer('videos_after'),
        ));
    }

    public function cancel(Request $request, Search $search, SearchResults $results): JsonResponse
    {
        abort_unless($this->trials->owns($request, $search), 404);

        if (in_array($search->status, ['pending', 'running'], true)) {
            $search->update(['status' => 'cancelled', 'completed_at' => now()]);
            $search->steps()->where('status', 'pending')->update(['status' => 'skipped']);
        }

        return response()->json(['search' => $results->meta($search->refresh())]);
    }
}
