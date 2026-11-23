<?php

namespace App\Console\Commands;

use App\Services\Sources\ApifyClient;
use App\Services\Sources\TikTokNormalizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * تشخيص فيديوهات تيك توك خطوة بخطوة:
 *   php artisan adscope:test-tiktok "montre" --max=3
 * يطبع: ما رجع من Apify خامًا، كم عنصرًا نجح تطبيعه، ونتيجة oEmbed لكل فيديو.
 */
class TestTikTok extends Command
{
    protected $signature = 'adscope:test-tiktok {keyword=montre} {--max=3}';

    protected $description = 'Run the TikTok Apify actor once and show raw items, normalized items and oEmbed status';

    public function handle(ApifyClient $apify): int
    {
        $kw = (string) $this->argument('keyword');
        $max = (int) $this->option('max');
        $actor = config('adscope.apify.tiktok_actor');

        $this->line('ADSCOPE_SOURCE = '.config('adscope.source'));
        $this->line('actor          = '.$actor);
        $this->line('token set      = '.(config('adscope.apify.token') ? 'yes' : 'NO  (APIFY_TOKEN مفقود)'));

        $tpl = config('adscope.apify.tiktok_input_template');
        $decoded = $tpl ? json_decode($tpl, true) : null;
        if ($tpl && ! is_array($decoded)) {
            $this->error('APIFY_TIKTOK_INPUT_TEMPLATE ليس JSON صالحًا: ينبغي أن يكون سطرًا واحدًا بين علامتي اقتباس مفردتين في .env');

            return 1;
        }
        $input = is_array($decoded)
            ? TikTokNormalizer::fillTemplate($decoded, ['keywords' => [$kw], 'query' => $kw, 'max' => $max])
            : ['keywords' => [$kw], 'maxVideosPerKeyword' => $max, 'maxVideosTotal' => $max];

        $this->line('input          = '.json_encode($input, JSON_UNESCAPED_UNICODE));
        $this->info('تشغيل الـ Actor... (قد يستغرق دقيقة)');

        $raw = [];
        try {
            $apify->runAndStream(
                $actor,
                $input,
                function (array $items) use (&$raw) {
                    array_push($raw, ...$items);
                },
                fn (int $p, int $c) => $this->line("  progress {$p}% ({$c})"),
                fn () => false,
                $max,
            );
        } catch (Throwable $e) {
            $this->error(get_class($e).': '.$e->getMessage());

            return 1;
        }

        $this->newLine();
        $this->info('1) عناصر خام من Apify: '.count($raw));
        if (! $raw) {
            $this->warn('لا شيء رجع. جرّب كلمة أخرى شائعة (montre / watch) فبعض الكلمات العربية النادرة لا تعطي نتائج على تيك توك.');

            return 0;
        }
        $this->line('   حقول أول عنصر: '.implode(', ', array_keys($raw[0])));

        $rows = array_values(array_filter(array_map(
            fn ($r) => is_array($r) ? TikTokNormalizer::normalize($r) : null,
            $raw,
        )));
        $this->info('2) بعد التطبيع: '.count($rows).' / '.count($raw));
        if (! $rows) {
            $this->warn('التطبيع رفض كل العناصر: اسم حقل الرابط/المعرّف مختلف. هذا أول عنصر خام:');
            $this->line(json_encode($raw[0], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));

            return 0;
        }
        $this->line('   مثال: '.json_encode($rows[0], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $this->info('3) فحص oEmbed من هذا الجهاز:');
        foreach (array_slice($rows, 0, 5) as $r) {
            try {
                $res = Http::timeout(8)->get('https://www.tiktok.com/oembed', ['url' => $r['video_url']]);
                $this->line("   {$res->status()}  {$r['video_url']}");
            } catch (Throwable $e) {
                $this->line('   خطأ اتصال: '.$e->getMessage());
            }
        }
        $this->line('   200 = صالح · 400/404 = يُخفى كمحذوف · غير ذلك = يُعرض');

        return 0;
    }
}
