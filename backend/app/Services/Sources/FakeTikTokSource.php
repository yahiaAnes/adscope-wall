<?php

namespace App\Services\Sources;

use Closure;

/**
 * فيديوهات تجريبية. المعرّفات وهمية فلا يعمل مشغّل تيك توك الرسمي عليها؛
 * الغرض اختبار البطاقات والترتيب والتقدّم فقط.
 */
final class FakeTikTokSource implements TikTokSourceInterface
{
    private const AUTHORS = ['dz.shop', 'tijara.dz', 'alger.deals', 'gadget_dz', 'sooq.live'];

    public function fetch(string $keyword, array $filters, Closure $onItems, Closure $onProgress, Closure $shouldCancel): int
    {
        $total = max(1, (int) ($filters['max_videos'] ?? 12));
        $seed = abs(crc32('tt'.$keyword));
        $sent = 0;
        $onProgress(3, 0);

        while ($sent < $total) {
            if ($shouldCancel()) {
                throw new SearchCancelledException();
            }
            usleep(500_000);

            $batch = [];
            for ($i = 0; $i < min(4, $total - $sent); $i++) {
                $n = $sent + $i;
                $id = '7'.str_pad((string) (($seed + $n * 7919) % 1_000_000_000), 18, '0', STR_PAD_LEFT);
                $author = self::AUTHORS[($seed + $n) % count(self::AUTHORS)];
                $batch[] = [
                    'external_id' => 'fake-tt-'.$id,
                    'author_username' => $author,
                    'description' => "{$keyword} 🔥 فيديو مرجعي رقم ".($n + 1).' #'.str_replace(' ', '', $keyword),
                    'cover_url' => "https://picsum.photos/seed/tt-{$id}/360/640",
                    'video_url' => "https://www.tiktok.com/@{$author}/video/{$id}",
                    'play_count' => 5_000 + (($seed + $n * 31337) % 900_000),
                    'like_count' => 300 + (($seed + $n * 977) % 60_000),
                    'comment_count' => 10 + (($seed + $n * 13) % 900),
                    'share_count' => 5 + (($seed + $n * 7) % 700),
                    'posted_at' => gmdate('Y-m-d H:i:s', time() - ($n + 1) * 3 * 86400),
                    'fetched_at' => gmdate('Y-m-d H:i:s'),
                ];
            }
            $onItems($batch);
            $sent += count($batch);
            $onProgress((int) min(95, $sent / $total * 100), $sent);
        }
        $onProgress(100, $sent);

        return $sent;
    }
}
