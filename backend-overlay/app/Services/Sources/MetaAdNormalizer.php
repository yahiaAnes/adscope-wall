<?php

namespace App\Services\Sources;

/**
 * يحوّل عنصر Apify الخام (igolaizola/facebook-ad-library-scraper) إلى صف جاهز لجدول ads.
 * دوال نقية بلا اعتماد على Laravel.
 */
final class MetaAdNormalizer
{
    public static function normalize(array $raw): ?array
    {
        $id = $raw['ad_archive_id'] ?? null;
        if (! $id) {
            return null;
        }

        $s = is_array($raw['snapshot'] ?? null) ? $raw['snapshot'] : [];
        $media = self::media($s);

        $hasVideo = false;
        foreach ($media as $m) {
            $hasVideo = $hasVideo || $m['type'] === 'video';
        }
        $first = $media[0] ?? null;
        $thumb = $first ? ($first['type'] === 'video' ? ($first['poster'] ?? '') : $first['src']) : '';

        $body = $s['body'] ?? null;
        $text = self::first(is_array($body) ? ($body['text'] ?? null) : $body, $s['caption'] ?? null, $s['title'] ?? null);

        $cats = is_array($s['page_categories'] ?? null) ? $s['page_categories'] : [];
        $platforms = is_array($raw['publisher_platform'] ?? null) ? array_values($raw['publisher_platform']) : [];

        return [
            'platform' => 'meta',
            'external_id' => (string) $id,
            'page_id' => isset($raw['page_id']) ? (string) $raw['page_id'] : null,
            'page_name' => self::first($raw['page_name'] ?? null, $s['page_name'] ?? null),
            'page_avatar_url' => self::safeUrl($s['page_profile_picture_url'] ?? null),
            'page_url' => self::safeUrl($s['page_profile_uri'] ?? null),
            'page_category' => isset($cats[0]) ? (string) $cats[0] : null,
            'ad_text' => $text !== null ? (string) $text : null,
            'title' => isset($s['title']) ? (string) $s['title'] : null,
            'display_format' => isset($s['display_format']) ? (string) $s['display_format'] : null,
            'media_type' => $hasVideo ? 'video' : ($media ? 'image' : 'none'),
            'media' => $media,
            'thumbnail_url' => $thumb ?: null,
            'cta_text' => isset($s['cta_text']) ? (string) $s['cta_text'] : null,
            'landing_url' => self::safeUrl($s['link_url'] ?? null),
            'ad_url' => 'https://www.facebook.com/ads/library/?id='.rawurlencode((string) $id),
            'publisher_platforms' => $platforms,
            'is_active' => ($raw['is_active'] ?? true) === true,
            'started_at' => self::ts($raw['start_date'] ?? null),
            'ended_at' => self::ts($raw['end_date'] ?? null),
            'extra' => [
                'spend' => $raw['spend'] ?? null,
                'reach' => $raw['reach_estimate'] ?? null,
                'impressions' => $raw['impressions_with_index'] ?? null,
                'categories' => $raw['categories'] ?? null,
            ],
            'fetched_at' => gmdate('Y-m-d H:i:s'),
        ];
    }

    /** @return array<int,array{type:string,src:string,poster:?string}> */
    private static function media(array $s): array
    {
        $out = [];
        $seen = [];
        $add = function (string $type, $src, $poster = null) use (&$out, &$seen) {
            $src = self::safeUrl($src);
            if (! $src || isset($seen[$src])) {
                return;
            }
            $seen[$src] = true;
            $out[] = ['type' => $type, 'src' => $src, 'poster' => self::safeUrl($poster)];
        };

        foreach ((array) ($s['videos'] ?? []) as $v) {
            $add('video', self::first($v['video_hd_url'] ?? null, $v['video_sd_url'] ?? null), $v['video_preview_image_url'] ?? null);
        }
        foreach ((array) ($s['images'] ?? []) as $i) {
            $add('image', self::first($i['original_image_url'] ?? null, $i['resized_image_url'] ?? null));
        }
        foreach ((array) ($s['cards'] ?? []) as $c) {
            $video = self::first($c['video_hd_url'] ?? null, $c['video_sd_url'] ?? null);
            $img = self::first($c['original_image_url'] ?? null, $c['resized_image_url'] ?? null);
            if ($video) {
                $add('video', $video, self::first($c['video_preview_image_url'] ?? null, $img));
            } else {
                $add('image', $img);
            }
        }

        return $out;
    }

    /** أول قيمة غير فارغة (مثل || في JavaScript). */
    private static function first(mixed ...$vals): mixed
    {
        foreach ($vals as $v) {
            if ($v !== null && $v !== '' && $v !== false) {
                return $v;
            }
        }

        return null;
    }

    private static function safeUrl(mixed $u): ?string
    {
        return is_string($u) && preg_match('#^https?://#i', $u) ? $u : null;
    }

    private static function ts(mixed $v): ?string
    {
        return is_numeric($v) && (int) $v > 0 ? gmdate('Y-m-d H:i:s', (int) $v) : null;
    }
}
