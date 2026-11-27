<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSearchRequest;
use App\Models\Search;
use App\Models\SearchImage;
use App\Services\Apify\ApifyUsageRecorder;
use App\Services\SearchResults;
use App\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request, ApifyUsageRecorder $usage): JsonResponse
    {
        $rows = Search::where('user_id', $request->user()->id)
            ->latest('id')->limit(20)
            ->get(['id', 'keywords', 'sources', 'status', 'ads_count', 'videos_count', 'created_at']);

        // تكلفة Apify لكل بحث في السجل
        $costs = $usage->costsForSearches($rows->pluck('id')->all());
        $data = $rows->map(fn ($s) => $s->toArray() + ['cost_usd' => $costs[$s->id] ?? 0.0]);

        return response()->json(['data' => $data, 'usage' => $usage->userSummary($request->user()->id)]);
    }

    public function store(StoreSearchRequest $request, SearchService $service, SearchResults $results): JsonResponse
    {
        $image = null;
        if ($id = $request->integer('image_id')) {
            $image = SearchImage::where('id', $id)->where('user_id', $request->user()->id)->first();
        }

        $search = $service->create($request->user(), null, $request->validated(), $image);

        return response()->json(['search' => $results->meta($search)], 201);
    }

    public function show(Request $request, Search $search, SearchResults $results): JsonResponse
    {
        abort_unless($search->user_id === $request->user()->id, 404);

        return response()->json($results->payload(
            $search,
            $request->integer('ads_after'),
            $request->integer('videos_after'),
        ));
    }

    public function cancel(Request $request, Search $search, SearchResults $results): JsonResponse
    {
        abort_unless($search->user_id === $request->user()->id, 404);
        $this->cancelSearch($search);

        return response()->json(['search' => $results->meta($search->refresh())]);
    }

    private function cancelSearch(Search $search): void
    {
        if (in_array($search->status, ['pending', 'running'], true)) {
            $search->update(['status' => 'cancelled', 'completed_at' => now()]);
            $search->steps()->where('status', 'pending')->update(['status' => 'skipped']);
        }
    }
}
