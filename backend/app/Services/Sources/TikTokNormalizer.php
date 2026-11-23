<?php

namespace App\Services\Sources;

/**
 * يطبّع مخرجات Actors تيك توك المختلفة (تختلف أسماء الحقول من Actor لآخر).
 * دوال نقية بلا اعتماد على Laravel.
 */
final class TikTokNormalizer
{
    /** يجرّب مسارات منقّطة ("a.b.0") ويرجع أول قيمة غير فارغة. */
    public static function pick(array $obj, array $paths): mixed
    {
        foreach ($paths as $path) {
            $v = $obj;
            foreach (explode('.', $path) as $key) {
                if (is_array($v) && array_key_exists($key, $v)) {
                    $v = $v[$key];
                } else {
                    $v = null;
                    break;
                }
            }
            if ($v !== null && $v !== '') {
                return $v;
            }
        }

        return null;
    }

    public static function normalize(array $item): ?array
    {
        $url = self::pick($item, ['url', 'webVideoUrl', 'videoUrl', 'postPage', 'link']);
        $id = self::pick($item, ['id', 'videoId', 'aweme_id']);
        $author = self::pick($item, [
            'authorMeta.name', 'author.uniqueId', 'author.unique_id', 'authorUniqueId', 'authorName', 'username', 'author',
        ]);
        if (is_array($author)) {
            $author = $author['uniqueId'] ?? $author['name'] ?? '';
        }
        $author = $author ? ltrim((string) $author, '@') : '';

        if (is_string($url)) {
            $url = explode('?', $url)[0];
        }
        if (! $id && is_string($url) && preg_match('#/video/(\d+)#', $url, $m)) {
            $id = $m[1];
        }
        if (! $url && $id && $author) {
            $url = "https://www.tiktok.com/@{$author}/video/{$id}";
        }
        if (! $id || ! is_string($url) || ! preg_match('#^https?://([\w-]+\.)*tiktok\.com/#i', $url)) {
            return null;
        }

        $cover = self::pick($item, ['cover', 'videoMeta.coverUrl', 'covers.0', 'thumbnail', 'thumbnailUrl']);
        $posted = self::pick($item, ['createTimeISO', 'createTime', 'created_at']);
        if (is_numeric($posted)) {
            $posted = gmdate('Y-m-d H:i:s', (int) $posted);
        } elseif (is_string($posted) && ($t = strtotime($posted)) !== false) {
            $posted = gmdate('Y-m-d H:i:s', $t);
        } else {
            $posted = null;
        }

        return [
            'external_id' => (string) $id,
            'author_username' => $author ?: null,
            'description' => (string) (self::pick($item, ['desc', 'text', 'videoDescription', 'description', 'title']) ?? ''),
            'cover_url' => is_string($cover) && preg_match('#^https?://#i', $cover) ? $cover : null,
            'video_url' => $url,
            'play_count' => (int) self::pick($item, ['playCount', 'views', 'plays', 'stats.playCount', 'statistics.play_count']),
            'like_count' => (int) self::pick($item, ['diggCount', 'likesCount', 'likes', 'stats.diggCount', 'statistics.digg_count']),
            'comment_count' => (int) self::pick($item, ['commentCount', 'commentsCount', 'comments', 'stats.commentCount']),
            'share_count' => (int) self::pick($item, ['shareCount', 'sharesCount', 'shares', 'stats.shareCount']),
            'posted_at' => $posted,
            'fetched_at' => gmdate('Y-m-d H:i:s'),
        ];
    }

    /** يملأ قالب JSON اختياري يحتوي "$QUERY" و"$MAX" و"$KEYWORDS". */
    public static function fillTemplate(mixed $node, array $ctx): mixed
    {
        if (is_string($node)) {
            return match ($node) {
                '$KEYWORDS' => $ctx['keywords'],
                '$QUERY' => $ctx['query'],
                '$MAX' => $ctx['max'],
                default => $node,
            };
        }
        if (is_array($node)) {
            return array_map(fn ($n) => self::fillTemplate($n, $ctx), $node);
        }

        return $node;
    }
}
