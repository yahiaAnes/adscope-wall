<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SearchImage;
use App\Services\GuestTrialService;
use App\Services\ImageKeywordExtractor;
use App\Services\Sources\SourceException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ImageController extends Controller
{
    /** صورة المنتج -> كلمات مفتاحية ليراجعها المستخدم قبل البحث. */
    public function keywords(Request $request, ImageKeywordExtractor $extractor, GuestTrialService $trials): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:'.config('adscope.limits.image_max_kb')],
        ], [
            'image.required' => 'اختر صورة المنتج.',
            'image.mimes' => 'نوع الملف غير مدعوم. اختر صورة JPG أو PNG أو WebP.',
            'image.max' => 'حجم الصورة كبير جدًا.',
        ]);

        // الزائر الذي استهلك تجربته لا يستعمل تحليل الصور (يكلّف مفتاح OpenRouter)
        if (! $request->user() && $trials->findBlocking($request)) {
            return response()->json([
                'code' => 'TRIAL_USED',
                'message' => 'الاستعمال مجاني، لكن يجب تسجيل الدخول لمتابعة التصفح.',
            ], 403);
        }

        $file = $request->file('image');
        $path = $file->store('search-images', 'local');
        $abs = Storage::disk('local')->path($path);

        try {
            $result = $extractor->extract($abs, $file->getMimeType() ?: 'image/jpeg');
        } catch (SourceException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $image = SearchImage::create([
            'user_id' => $request->user()?->id,
            'ip_hash' => $request->user() ? null : $trials->ipHash($request),
            'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 250),
            'mime' => $file->getMimeType() ?: 'image/jpeg',
            'size' => $file->getSize(),
            'sha256' => hash_file('sha256', $abs),
            'extracted_keywords' => $result['keywords'],
            'model' => $result['model'],
        ]);

        return response()->json([
            'image_id' => $image->id,
            'keywords' => $result['keywords'],
            'model' => $result['model'],
        ]);
    }
}
