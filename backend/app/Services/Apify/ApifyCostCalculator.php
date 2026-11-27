<?php

namespace App\Services\Apify;

/**
 * يحوّل استجابة Apify لتشغيل واحد (GET /actor-runs/{id}) إلى بنود تكلفة.
 *
 * Apify ترجع التكلفة الحقيقية في حقول:
 *   usage         -> { "apify-actor-start": 1, "apify-default-dataset-item": 30 }  (عدد الأحداث)
 *   usageTotalUsd -> 0.0300                                                          (المجموع الفعلي)
 *   usageUsd      -> (في بعض الإصدارات) تفصيل التكلفة لكل حدث
 *
 * نفضّل ما أعادته Apify نفسها، ونحسب تقديرًا من الأسعار في config/adscope.php
 * عندما لا تتوفّر بيانات الاستخدام (تشغيل قديم، أو فشل قبل أول سحب).
 */
class ApifyCostCalculator
{
    /** تطبيع اسم الحدث: "apify-default-dataset-item" / "Actor Start" -> مفتاح موحّد. */
    public static function normalizeEvent(string $name): string
    {
        $s = strtolower(trim($name));
        $s = (string) preg_replace('/^apify-/', '', $s);

        return match (true) {
            str_contains($s, 'start') => 'actorstart',
            str_contains($s, 'dataset') || $s === 'result' || $s === 'default' => 'result',
            str_contains($s, 'detail') => 'fetchdetail',
            default => (string) preg_replace('/[^a-z0-9]/', '', $s),
        };
    }

    /** @return array<string, float> أسعار الـ actor من الإعدادات (مطبّعة). */
    private static function priceTable(string $actorKey): array
    {
        $out = [];
        foreach (config("adscope.pricing.actors.{$actorKey}.events", []) as $label => $price) {
            $out[self::normalizeEvent((string) $label)] = (float) $price;
        }

        return $out;
    }

    public static function label(string $actorKey): string
    {
        return (string) config("adscope.pricing.actors.{$actorKey}.label", $actorKey);
    }

    /**
     * @param  array   $run      التشغيل من Apify (حقل data من GET /actor-runs/{id})
     * @param  string  $actorKey meta | tiktok
     * @param  int     $results  عدد النتائج التي استلمناها فعلًا
     *
     * @return array{events: list<array{key:string,label:string,count:int,price:float,cost:float,source:string}>, estimated: float, actual: ?float, total: float}
     */
    public static function resolve(string $actorKey, array $run, int $results): array
    {
        $prices = self::priceTable($actorKey);
        $perEvent = self::actualUsageUsd($run);
        $counts = self::counts($run);

        // لا تفصيل استخدام: قدّر من النتائج المستلمة.
        if ($counts === [] && $perEvent === [] && self::actualTotal($run) === null) {
            $counts = self::fallbackCounts($actorKey, $results);
        }

        $events = [];
        $estimated = 0.0;

        foreach ($counts as $key => $count) {
            $price = (float) ($prices[$key] ?? 0);
            $cost = isset($perEvent[$key]) ? round($perEvent[$key], 8) : round($count * $price, 8);

            $events[] = [
                'key' => $key,
                'label' => self::eventLabel($key),
                'count' => $count,
                'price' => $price,
                'cost' => $cost,
                'source' => isset($perEvent[$key]) ? 'apify' : 'config',
            ];
            $estimated += round($count * $price, 8);
        }

        $actual = self::actualTotal($run) ?? ($perEvent ? round(array_sum($perEvent), 8) : null);

        return [
            'events' => $events,
            'estimated' => round($estimated, 8),
            'actual' => $actual,
            'total' => round($actual ?? $estimated, 8),
        ];
    }

    /** @return array<string,int> */
    private static function counts(array $run): array
    {
        $raw = $run['usage'] ?? null;
        if (! is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $k => $v) {
            if (is_numeric($v)) {
                $out[self::normalizeEvent((string) $k)] = (int) $v;
            }
        }

        return $out;
    }

    /** @return array<string,float> */
    private static function actualUsageUsd(array $run): array
    {
        $raw = $run['usageUsd'] ?? null;
        if (! is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $k => $v) {
            if (is_numeric($v)) {
                $out[self::normalizeEvent((string) $k)] = (float) $v;
            }
        }

        return $out;
    }

    private static function actualTotal(array $run): ?float
    {
        if (isset($run['usageTotalUsd']) && is_numeric($run['usageTotalUsd'])) {
            return round((float) $run['usageTotalUsd'], 8);
        }

        return null;
    }

    /** @return array<string,int> */
    private static function fallbackCounts(string $actorKey, int $results): array
    {
        $counts = ['result' => max(0, $results)];

        // Meta actor يفرض رسوم تشغيل ثابتة في البداية.
        if (isset(self::priceTable($actorKey)['actorstart'])) {
            $counts = ['actorstart' => 1] + $counts;
        }

        return $counts;
    }

    private static function eventLabel(string $key): string
    {
        return match ($key) {
            'actorstart' => 'Actor Start',
            'result' => 'Result',
            'fetchdetail' => 'Fetch Detail',
            default => $key,
        };
    }
}
