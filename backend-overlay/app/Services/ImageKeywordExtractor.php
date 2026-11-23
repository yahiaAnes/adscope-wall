<?php

namespace App\Services;

use App\Services\Sources\SourceException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * صورة المنتج -> كلمات مفتاحية (نموذج رؤية عبر OpenRouter).
 * الصورة لا تُستعمل للبحث مباشرة: نستخرج منها كلمات ثم يراجعها المستخدم.
 */
class ImageKeywordExtractor
{
    private const URL = 'https://openrouter.ai/api/v1/chat/completions';

    /** @return array{keywords: string[], model: string} */
    public function extract(string $absolutePath, string $mime): array
    {
        $key = config('adscope.openrouter.key');
        if (! $key) {
            throw new SourceException('مفتاح OpenRouter غير مضبوط على الخادم (OPENROUTER_API_KEY).');
        }

        $dataUrl = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($absolutePath));
        $count = (int) config('adscope.openrouter.keywords_count', 8);
        $prompt = $this->prompt($count);

        $queue = [config('adscope.openrouter.model')];
        if (config('adscope.openrouter.fallback_enabled')) {
            $queue = array_merge($queue, config('adscope.openrouter.fallbacks', []));
        }

        $last = null;
        foreach (array_values(array_unique($queue)) as $model) {
            try {
                $keywords = $this->parse($this->call($model, $key, $dataUrl, $prompt), $count);
                if ($keywords) {
                    return ['keywords' => $keywords, 'model' => $model];
                }
                $last = new OpenRouterError(204);
            } catch (OpenRouterError $e) {
                $last = $e;
                if (! $this->retryable($e->status)) {
                    break;
                }
            }
        }

        throw new SourceException($this->explain($last));
    }

    private function prompt(int $n): string
    {
        $lang = [
            'ar' => 'Write every keyword in Modern Standard Arabic.',
            'darija' => 'Write mostly Modern Standard Arabic, but make about a third of the keywords the way Algerians actually write them in ads, in Algerian Darija written in Arabic script.',
            'fr' => 'Write about half of the keywords in Modern Standard Arabic and about half in French (Latin script), the way Algerian advertisers mix both languages in their ad text.',
        ][config('adscope.openrouter.language', 'fr')] ?? '';

        return implode("\n", [
            'You help an e-commerce researcher find competing Facebook/Meta ads in Algeria by searching the Meta Ad Library, which matches words inside the ad text.',
            "The attached photo shows a product. Identify it carefully, then write exactly {$n} search keywords for it.",
            '',
            'Rules:',
            '- Order them from most likely to appear in competing ads to least: the product name and its common synonyms first, then its key features, then 1 or 2 broader category terms.',
            '- Each keyword is 1 to 3 words, the kind of word an Algerian advertiser really writes in ad copy. No duplicates and no invented brand names.',
            '- '.$lang,
            '- Style example only, for a different product (a portable baby bottle warmer), do not reuse: سخان رضاعات / chauffe biberon / سخان حليب الأطفال',
            '',
            "Output format: exactly {$n} lines, one keyword per line. No numbering, no bullets, no quotation marks, no headings, no other text, no explanation.",
        ]);
    }

    private function call(string $model, string $key, string $dataUrl, string $prompt): string
    {
        try {
            $res = Http::withToken($key)
                ->withHeaders(['X-Title' => 'AdScope Wall'])
                ->acceptJson()->asJson()
                ->timeout((int) config('adscope.openrouter.timeout', 30))
                ->post(self::URL, [
                    'model' => $model,
                    'temperature' => 0.6,
                    'max_tokens' => 700,
                    'reasoning' => ['enabled' => false],
                    'messages' => [[
                        'role' => 'user',
                        'content' => [
                            ['type' => 'text', 'text' => $prompt],
                            ['type' => 'image_url', 'image_url' => ['url' => $dataUrl]],
                        ],
                    ]],
                ]);
        } catch (ConnectionException $e) {
            throw new OpenRouterError(str_contains($e->getMessage(), 'timed out') ? 408 : 0);
        }

        if (! $res->successful()) {
            throw new OpenRouterError($res->status(), (string) $res->json('error.message'));
        }
        if ($err = $res->json('error')) {
            throw new OpenRouterError((int) ($err['code'] ?? 500), (string) ($err['message'] ?? ''));
        }

        $content = $res->json('choices.0.message.content');
        $text = is_array($content) ? implode('', array_map(fn ($p) => $p['text'] ?? '', $content)) : (string) $content;
        if (trim($text) === '') {
            throw new OpenRouterError(204);
        }

        return $text;
    }

    /** @return string[] */
    private function parse(string $text, int $max): array
    {
        $out = [];
        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $k = preg_replace('/^[\s\-–•*\d٠-٩.)،]+/u', '', $line) ?? '';
            $k = trim(str_replace(['"', '“', '”'], '', $k));
            if ($k !== '' && mb_strlen($k) <= 60 && ! in_array($k, $out, true)) {
                $out[] = $k;
            }
        }

        return array_slice($out, 0, $max);
    }

    private function retryable(int $s): bool
    {
        return in_array($s, [0, 204, 400, 404, 408, 429], true) || $s >= 500;
    }

    private function explain(?OpenRouterError $e): string
    {
        $s = $e?->status ?? 0;
        $m = $e && $e->detail ? " ({$e->detail})" : '';

        return match (true) {
            $s === 401 => 'مفتاح OpenRouter غير صحيح أو منتهٍ.',
            $s === 402 => 'لا يوجد رصيد كافٍ لهذا النموذج. اختر نموذجًا ينتهي بـ :free.'.$m,
            $s === 429 => 'تم الوصول إلى حد الطلبات المجانية. انتظر قليلًا ثم أعد المحاولة.'.$m,
            $s === 404 => 'النموذج غير موجود أو لا يقبل الصور حاليًا.'.$m,
            $s === 400 => 'رفض النموذج الطلب. تأكد أنه يدعم الصور.'.$m,
            $s === 408 => 'استغرق النموذج أكثر من 30 ثانية. أعد المحاولة.',
            $s === 204 => 'لم يرجع النموذج أي كلمات. جرّب صورة أوضح.',
            $s === 0 => 'تعذّر الاتصال بخدمة تحليل الصور.',
            default => 'حدث خطأ أثناء تحليل الصورة.'.$m,
        };
    }
}

/** @internal */
class OpenRouterError extends RuntimeException
{
    public function __construct(public int $status, public string $detail = '')
    {
        parent::__construct("OpenRouter {$status}");
    }
}
