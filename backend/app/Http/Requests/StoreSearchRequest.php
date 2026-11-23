<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function limits(): array
    {
        return config($this->routeIs('trial.search') ? 'adscope.limits.trial' : 'adscope.limits.user');
    }

    public function rules(): array
    {
        return [
            'keywords' => ['required', 'array', 'min:1', 'max:'.$this->limits()['max_keywords']],
            'keywords.*' => ['required', 'string', 'min:1', 'max:60'],
            'sources' => ['sometimes', 'array', 'min:1'],
            'sources.*' => [Rule::in(['ads', 'tiktok'])],
            'image_id' => ['nullable', 'integer', 'exists:search_images,id'],
            'filters' => ['sometimes', 'array'],
            'filters.status' => ['sometimes', Rule::in(['all', 'active', 'inactive'])],
            'filters.media_type' => ['sometimes', Rule::in(['all', 'image', 'video', 'image_and_meme', 'meme', 'none'])],
            'filters.sort_by' => ['sometimes', Rule::in(['mostRecent', 'impressions'])],
            'filters.max_items' => ['sometimes', Rule::in([10, 30, 50, 100])],
            'filters.max_videos' => ['sometimes', Rule::in([6, 12, 24, 48])],
            'filters.min_date' => ['nullable', 'date'],
            'filters.max_date' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'keywords.required' => 'أضف كلمة مفتاحية واحدة على الأقل.',
            'keywords.max' => 'تجاوزت الحد الأقصى المسموح من الكلمات ('.$this->limits()['max_keywords'].').',
            'keywords.*.max' => 'الكلمة المفتاحية طويلة جدًا (60 حرفًا كحد أقصى).',
        ];
    }
}
