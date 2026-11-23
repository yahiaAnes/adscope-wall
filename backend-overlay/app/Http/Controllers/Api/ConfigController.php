<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ConfigController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'limits' => [
                'user' => config('adscope.limits.user'),
                'trial' => config('adscope.limits.trial'),
            ],
            'image_max_kb' => config('adscope.limits.image_max_kb'),
        ]);
    }
}
