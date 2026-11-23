<?php

namespace App\Services;

use App\Models\TikTokVideo;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * يتحقق من كل فيديو عبر oEmbed الرسمي من الخادم (لا قيود CORS هنا):
 *  - gone    : الفيديو محذوف/خاص فلا نعرضه
 *  - ok      : نأخذ الصورة المصغّرة والعنوان واسم الحساب
 *  - unknown : تعذّر التحقق (نعرضه ويعمل التضمين المباشر)
 */
class TikTokOEmbed
{
    /** @param int[] $ids */
    public function enrich(array $ids): void
    {
        $videos = TikTokVideo::whereIn('id', $ids)->whereNull('oembed_status')->get();

        foreach ($videos->chunk(4) as $chunk) {
            $chunk = $chunk->values();
            $responses = Http::pool(fn (Pool $pool) => $chunk->map(
                fn (TikTokVideo $v) => $pool->as((string) $v->id)->timeout(8)
                    ->get('https://www.tiktok.com/oembed', ['url' => $v->video_url])
            )->all());

            foreach ($chunk as $v) {
                $r = $responses[(string) $v->id] ?? null;
                $update = ['oembed_status' => 'unknown', 'oembed_checked_at' => now()];

                if ($r instanceof Response) {
                    if (in_array($r->status(), [400, 404], true)) {
                        $update['oembed_status'] = 'gone';
                    } elseif ($r->successful()) {
                        $update = [
                            'oembed_status' => 'ok',
                            'oembed_title' => $r->json('title') ?: null,
                            'oembed_author' => $r->json('author_name') ?: null,
                            'oembed_thumb' => $r->json('thumbnail_url') ?: null,
                            'oembed_checked_at' => now(),
                        ];
                    }
                }

                TikTokVideo::whereKey($v->id)->update($update);
            }
        }
    }
}
