<?php

namespace App\Services\Sources;

use Closure;

/**
 * بيانات تجريبية تحاكي مخرجات المصدر الحقيقي (ADSCOPE_SOURCE=fake).
 * تسمح ببناء الواجهة واختبارها كاملة بدون مفتاح Apify ولا رصيد.
 */
final class FakeAdSource implements AdSourceInterface
{
    private const PAGES = ['متجر الأناقة DZ', 'Boutique Chic', 'سوق الجزائر', 'Dz Gadgets', 'عالم المنتجات', 'Promo Alger'];

    private const TEXTS = [
        "🔥 عرض خاص! {k} بجودة عالية والتوصيل لـ 58 ولاية 🚚\nالدفع عند الاستلام ✅\nاطلب الآن قبل نفاد الكمية",
        "Découvrez {k} — livraison rapide partout en Algérie. Paiement à la livraison. Commandez maintenant !",
        "واش راك تستنى؟ {k} وصل! سلعة مضمونة وسعر مناسب 💯 كلمنا في الخاص",
        "{k} الأكثر طلبًا هذا الموسم. اضغط على «اطلب الآن» واملأ الاستمارة وسنتصل بك.",
    ];

    public function fetch(string $keyword, array $filters, Closure $onItems, Closure $onProgress, Closure $shouldCancel): int
    {
        $total = max(1, (int) ($filters['max_items'] ?? 30));
        $seed = abs(crc32($keyword));
        $sent = 0;
        $onProgress(3, 0);

        while ($sent < $total) {
            if ($shouldCancel()) {
                throw new SearchCancelledException();
            }
            usleep(500_000);

            $batch = [];
            for ($i = 0; $i < min(5, $total - $sent); $i++) {
                $n = $sent + $i;
                $batch[] = $this->ad($keyword, $seed, $n);
            }
            $onItems($batch);
            $sent += count($batch);
            $onProgress((int) min(95, $sent / $total * 100), $sent);
        }
        $onProgress(100, $sent);

        return $sent;
    }

    private function ad(string $keyword, int $seed, int $n): array
    {
        $id = "fake-{$seed}-{$n}";
        $page = self::PAGES[($seed + $n) % count(self::PAGES)];
        $h = [420, 520, 600, 480, 560][($seed + $n) % 5];
        $isVideo = $n % 4 === 1;
        $img = "https://picsum.photos/seed/{$id}/480/{$h}";
        $start = time() - (($n * 5 + ($seed % 20)) * 86400);

        $media = $isVideo
            ? [['type' => 'video', 'src' => 'https://www.w3schools.com/html/mov_bbb.mp4', 'poster' => $img]]
            : [['type' => 'image', 'src' => $img, 'poster' => null]];

        return [
            'platform' => 'meta',
            'external_id' => $id,
            'page_id' => 'page-'.(($seed + $n) % count(self::PAGES)),
            'page_name' => $page,
            'page_avatar_url' => "https://picsum.photos/seed/avatar-{$page}/80/80",
            'page_url' => null,
            'page_category' => 'متجر إلكتروني',
            'ad_text' => str_replace('{k}', $keyword, self::TEXTS[($seed + $n) % count(self::TEXTS)]),
            'title' => null,
            'display_format' => $isVideo ? 'VIDEO' : 'IMAGE',
            'media_type' => $isVideo ? 'video' : 'image',
            'media' => $media,
            'thumbnail_url' => $img,
            'cta_text' => 'اطلب الآن',
            'landing_url' => null,
            'ad_url' => 'https://www.facebook.com/ads/library/?id='.$id,
            'publisher_platforms' => ['FACEBOOK', 'INSTAGRAM'],
            'is_active' => $n % 5 !== 4,
            'started_at' => gmdate('Y-m-d H:i:s', $start),
            'ended_at' => $n % 5 === 4 ? gmdate('Y-m-d H:i:s', $start + 12 * 86400) : null,
            'extra' => ['spend' => null, 'reach' => null, 'impressions' => null, 'categories' => null],
            'fetched_at' => gmdate('Y-m-d H:i:s'),
        ];
    }
}
