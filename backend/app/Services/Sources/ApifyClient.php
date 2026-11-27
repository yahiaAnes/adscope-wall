<?php

namespace App\Services\Sources;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * عميل Apify: يشغّل Actor ثم يستعلم عن الـ dataset أثناء التشغيل
 * فتصل النتائج تدريجيًا (نفس سلوك الصفحة الأصلية).
 * المفتاح يبقى على الخادم ولا يصل المتصفح أبدًا.
 */
final class ApifyClient
{
    private const FINAL = ['SUCCEEDED', 'FAILED', 'ABORTED', 'TIMED-OUT'];

    private function http(): PendingRequest
    {
        $token = config('adscope.apify.token');
        if (! $token) {
            throw new SourceException('مفتاح Apify غير مضبوط على الخادم (APIFY_TOKEN).');
        }

        return Http::baseUrl(config('adscope.apify.base_url'))
            ->withToken($token)->acceptJson()->asJson()->timeout(30);
    }

    private function check(Response $res): array
    {
        if ($res->successful()) {
            return $res->json() ?? [];
        }

        $hints = [
            401 => 'مفتاح Apify غير صالح.',
            402 => 'الرصيد غير كافٍ أو الـ Actor يحتاج اشتراكًا/استئجارًا في Apify.',
            403 => 'لا تملك صلاحية تشغيل هذا الـ Actor.',
            404 => 'لم يُعثر على الـ Actor. تحقق من المعرّف.',
            408 => 'انتهت مهلة التشغيل. قلّل عدد النتائج أو الكلمات.',
        ];
        $detail = $res->json('error.message') ?? $res->json('message') ?? '';

        throw new SourceException(($hints[$res->status()] ?? 'خطأ من Apify ('.$res->status().').').($detail ? ' '.$detail : ''));
    }

    private static function slug(string $actor): string
    {
        return rawurlencode(str_replace('/', '~', trim($actor)));
    }

    public function startRun(string $actor, array $input): array
    {
        $res = $this->http()->post('/acts/'.self::slug($actor).'/runs', $input);

        return $this->check($res)['data'] ?? [];
    }

    public function runStatus(string $runId): array
    {
        return $this->check($this->http()->get('/actor-runs/'.rawurlencode($runId)))['data'] ?? [];
    }

    public function abort(string $runId): void
    {
        try {
            $this->http()->post('/actor-runs/'.rawurlencode($runId).'/abort');
        } catch (\Throwable) {
            // best effort
        }
    }

    /** يسحب كل ما استجدّ في الـ dataset منذ $offset ويمرّره دفعة دفعة. */
    private function drain(string $datasetId, int $offset, Closure $onItems): int
    {
        $total = 0;
        do {
            $res = $this->http()->get('/datasets/'.rawurlencode($datasetId).'/items', [
                'format' => 'json', 'offset' => $offset + $total, 'limit' => 500,
            ]);
            $part = $this->check($res);
            if (! is_array($part)) {
                throw new SourceException('استجابة Dataset غير صالحة.');
            }
            if ($part) {
                $onItems($part);
            }
            $total += count($part);
        } while (count($part) === 500);

        return $total;
    }

    public function runAndStream(
        string $actor,
        array $input,
        Closure $onItems,
        Closure $onProgress,
        Closure $shouldCancel,
        int $expected = 0,
    ): ApifyRunResult {
        $onProgress(3, 0);
        $run = $this->startRun($actor, $input);
        $runId = $run['id'] ?? null;
        $datasetId = $run['defaultDatasetId'] ?? null;
        if (! $runId || ! $datasetId) {
            throw new SourceException('لم يُرجع Apify معرّف التشغيل.');
        }

        $poll = (int) config('adscope.apify.poll_seconds', 2);
        $max = (int) config('adscope.apify.max_polls', 600);
        $fetched = 0;
        $fake = 3.0;
        $status = null;
        $netErrors = 0;

        for ($i = 0; $i < $max; $i++) {
            if ($shouldCancel()) {
                $this->abort($runId);
                throw $this->cancelException($actor, $run, $this->finalRun($run, $runId, $fetched));
            }
            sleep($poll);

            try {
                $status = $this->runStatus($runId)['status'] ?? null;
                $fetched += $this->drain($datasetId, $fetched, $onItems);
                $netErrors = 0;
            } catch (ConnectionException) {
                if (++$netErrors > 5) {
                    throw new SourceException('تعذّر الاتصال بـ Apify.');
                }
                continue;
            }

            if ($expected > 0 && $fetched > 0) {
                $p = min(95, $fetched / $expected * 100);
            } else {
                $fake = min(90, $fake + (90 - $fake) * 0.08);
                $p = $fake;
            }
            $onProgress((int) $p, $fetched);

            if (in_array($status, self::FINAL, true)) {
                break;
            }
        }

        if (! in_array($status, self::FINAL, true)) {
            $this->abort($runId);
            throw new SourceException('استغرق الجلب وقتًا أطول من المسموح فتم إيقافه.');
        }

        // مسح أخير حتى لا يضيع شيء حتى لو فشل التشغيل في منتصفه
        $fetched += $this->drain($datasetId, $fetched, $onItems);
        $onProgress(100, $fetched);

        $final = $this->finalRun($run, $runId, $fetched);

        if ($status !== 'SUCCEEDED') {
            throw $this->failedException("انتهى التشغيل بحالة {$status} (استُلم {$fetched} عنصر).", $final);
        }

        return new ApifyRunResult($fetched, $final);
    }

    /**
     * بعد انتهاء التشغيل نعيد جلب بياناته لقراءة usage و usageTotalUsd (التكلفة الحقيقية).
     * أفضل جهد: أي فشل هنا يعني رجوعنا لبيانات البدء بلا تكلفة.
     */
    private function finalRun(array $startRun, string $runId, int $fetched): array
    {
        try {
            $run = $this->runStatus($runId);
            if ($run) {
                return $run;
            }
        } catch (\Throwable) {
            // best effort
        }

        return $startRun;
    }

    private function cancelException(string $actor, array $startRun, array $run): SearchCancelledException
    {
        $e = new SearchCancelledException();
        $e->apifyRun = $run + ['id' => $startRun['id'] ?? null, 'defaultDatasetId' => $startRun['defaultDatasetId'] ?? null];

        return $e;
    }

    private function failedException(string $message, array $run): SourceException
    {
        $e = new SourceException($message);
        $e->apifyRun = $run;

        return $e;
    }
}
