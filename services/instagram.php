<?php

class InstagramFeedService {
    private const CACHE_FILE = __DIR__ . '/../data/instagram-cache.json';
    private const INSTAGRAM_APP_ID = "936619743392459";
    private const DEFAULT_USERNAME = "regal.knot.events";
    private const CACHE_TTL_SECONDS = 3600; // 1 hour
    private const STALE_CACHE_TTL_SECONDS = 604800; // 7 days

    /** @var array|null In-request memory cache (mirrors Node process cache for a single PHP request) */
    private static ?array $memoryCache = null;

    private static function getFetchHeaders(): array {
        return [
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'X-IG-App-ID: ' . self::INSTAGRAM_APP_ID,
            'Accept: */*',
            'Referer: https://www.instagram.com/',
            'Accept-Language: en-GB,en;q=0.9',
        ];
    }

    private static function loadDiskCache(): ?array {
        if (self::$memoryCache !== null) {
            return self::$memoryCache;
        }
        if (!file_exists(self::CACHE_FILE)) {
            return null;
        }
        try {
            $content = file_get_contents(self::CACHE_FILE);
            $parsed = json_decode($content, true);
            if (is_array($parsed) && isset($parsed['posts'])) {
                self::$memoryCache = $parsed;
                return $parsed;
            }
        } catch (Exception $e) {
            // Ignore
        }
        return null;
    }

    private static function saveDiskCache(array $cache): void {
        self::$memoryCache = $cache;
        try {
            $dir = dirname(self::CACHE_FILE);
            if (!file_exists($dir)) {
                mkdir($dir, 0777, true);
            }
            file_put_contents(self::CACHE_FILE, json_encode($cache, JSON_PRETTY_PRINT));
        } catch (Exception $e) {
            error_log("[instagram] could not persist cache: " . $e->getMessage());
        }
    }

    private static function cleanCaption(string $text = ""): string {
        return trim(preg_replace('/\s+/', ' ', $text));
    }

    private static function getBestThumbnail(array $node): string {
        $resources = $node['thumbnail_resources'] ?? [];
        if (is_array($resources) && count($resources) > 0) {
            // Sort descending by config_width
            usort($resources, function($a, $b) {
                return ($b['config_width'] ?? 0) - ($a['config_width'] ?? 0);
            });
            if (!empty($resources[0]['src'])) {
                return $resources[0]['src'];
            }
        }

        if (!empty($node['is_video'])) {
            return $node['thumbnail_src'] ?? $node['display_url'] ?? "";
        }

        return $node['display_url'] ?? $node['thumbnail_src'] ?? "";
    }

    private static function isReel(array $node): bool {
        return (
            ($node['product_type'] ?? '') === 'clips' ||
            ($node['media_type'] ?? 0) === 2 ||
            (!empty($node['is_video']) && ($node['__typename'] ?? '') === 'GraphVideo')
        );
    }

    private static function mapPost(array $node): array {
        $captionEdges = $node['edge_media_to_caption']['edges'] ?? [];
        $rawCaption = $captionEdges[0]['node']['text'] ?? "";
        $caption = self::cleanCaption($rawCaption);
        $shortcode = $node['shortcode'] ?? '';
        $sourceImageUrl = self::getBestThumbnail($node);
        $sourceVideoUrl = !empty($node['is_video']) ? ($node['video_url'] ?? '') : "";
        $video = !empty($node['is_video']);
        $reel = self::isReel($node);

        return [
            'id' => $node['id'] ?? '',
            'shortcode' => $shortcode,
            'sourceImageUrl' => $sourceImageUrl,
            'sourceVideoUrl' => $sourceVideoUrl,
            'caption' => $caption ?: ($reel ? "Watch reel on Instagram" : "View on Instagram"),
            'likes' => $node['edge_liked_by']['count'] ?? $node['edge_media_preview_like']['count'] ?? 0,
            'url' => $reel
                ? "https://www.instagram.com/reel/{$shortcode}/"
                : "https://www.instagram.com/p/{$shortcode}/",
            'isVideo' => $video,
            'isReel' => $reel
        ];
    }

    private static function serializeFeed(array $feed, bool $stale = false, ?string $error = null): array {
        $posts = array_map(function($post) {
            return [
                'id' => $post['id'],
                'shortcode' => $post['shortcode'],
                'imageUrl' => "/api/instagram/media/" . $post['shortcode'],
                'videoUrl' => $post['sourceVideoUrl'] ? "/api/instagram/video/" . $post['shortcode'] : "",
                'caption' => $post['caption'],
                'likes' => $post['likes'],
                'url' => $post['url'],
                'isVideo' => $post['isVideo'],
                'isReel' => $post['isReel']
            ];
        }, $feed['posts'] ?? []);

        $res = [
            'posts' => $posts,
            'username' => $feed['username'] ?? self::DEFAULT_USERNAME,
            'followerCount' => $feed['followerCount'] ?? 0,
            'fetchedAt' => $feed['fetchedAt'] ?? 0
        ];

        if ($stale) {
            $res['stale'] = true;
        }
        if ($error !== null) {
            $res['error'] = $error;
        }

        return $res;
    }

    private static function getResolvedUsername(?string $username = null): string {
        return $username ?: getenv('INSTAGRAM_USERNAME') ?: self::DEFAULT_USERNAME;
    }

    private static function isFresh(array $feed, string $username, int $maxAgeSeconds = self::CACHE_TTL_SECONDS): bool {
        return (
            count($feed['posts'] ?? []) > 0 &&
            ($feed['username'] ?? '') === $username &&
            (time() - (($feed['fetchedAt'] ?? 0) / 1000)) < $maxAgeSeconds
        );
    }

    public static function getCachedInstagramFeed(): array {
        $disk = self::loadDiskCache();
        if ($disk !== null && count($disk['posts'] ?? []) > 0) {
            return self::serializeFeed($disk);
        }
        return [
            'posts' => [],
            'username' => self::getResolvedUsername(),
            'followerCount' => 0,
            'fetchedAt' => 0
        ];
    }

    public static function getPostByShortcode(string $shortcode): ?array {
        $cache = self::loadDiskCache();
        if ($cache === null) {
            return null;
        }
        foreach ($cache['posts'] ?? [] as $post) {
            if ($post['shortcode'] === $shortcode) {
                return $post;
            }
        }
        return null;
    }

    private static function executeCurl(string $url): array {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, self::getFetchHeaders());
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return ['body' => $response, 'code' => $httpCode];
    }

    public static function fetchInstagramFeed(?string $username = null): array {
        $resolvedUsername = self::getResolvedUsername($username);
        $cache = self::loadDiskCache() ?: [
            'posts' => [],
            'username' => $resolvedUsername,
            'followerCount' => 0,
            'fetchedAt' => 0
        ];

        if (self::isFresh($cache, $resolvedUsername)) {
            return self::serializeFeed($cache);
        }

        try {
            $apiUrl = "https://www.instagram.com/api/v1/users/web_profile_info/?username=" . urlencode($resolvedUsername);
            $res = self::executeCurl($apiUrl);

            if ($res['code'] === 429) {
                if (count($cache['posts']) > 0) {
                    return self::serializeFeed($cache, true, "Instagram is rate-limiting requests. Showing cached posts — try again in a few minutes.");
                }
                throw new Exception("Instagram is rate-limiting requests (429) for @$resolvedUsername. Wait a few minutes and try again.");
            }

            if ($res['code'] !== 200 || !$res['body']) {
                $now = time();
                $cacheAge = $now - (($cache['fetchedAt'] ?? 0) / 1000);
                if (count($cache['posts']) > 0 && $cacheAge < self::STALE_CACHE_TTL_SECONDS) {
                    return self::serializeFeed($cache, true, "Instagram feed unavailable (" . $res['code'] . ")");
                }
                throw new Exception("Instagram feed unavailable (" . $res['code'] . ") for @$resolvedUsername. Check INSTAGRAM_USERNAME in backend/.env.");
            }

            $data = json_decode($res['body'], true);
            $user = $data['data']['user'] ?? null;

            if (!$user) {
                throw new Exception("Instagram profile @$resolvedUsername not found. Check INSTAGRAM_USERNAME in backend/.env.");
            }

            $edges = $user['edge_owner_to_timeline_media']['edges'] ?? [];
            $posts = [];
            foreach ($edges as $edge) {
                if (!empty($edge['node'])) {
                    $mapped = self::mapPost($edge['node']);
                    if (!empty($mapped['sourceImageUrl'])) {
                        $posts[] = $mapped;
                    }
                }
            }

            $posts = array_slice($posts, 0, 12);

            $newCache = [
                'posts' => $posts,
                'username' => $user['username'] ?? $resolvedUsername,
                'followerCount' => $user['edge_followed_by']['count'] ?? 0,
                'fetchedAt' => time() * 1000 // Milliseconds like JS Date.now()
            ];

            self::saveDiskCache($newCache);

            return self::serializeFeed($newCache);

        } catch (Exception $e) {
            $now = time();
            $cacheAge = $now - (($cache['fetchedAt'] ?? 0) / 1000);
            if (count($cache['posts']) > 0 && $cacheAge < self::STALE_CACHE_TTL_SECONDS) {
                return self::serializeFeed($cache, true, $e->getMessage());
            }
            throw new Exception("Instagram feed unavailable. Check network connection: " . $e->getMessage());
        }
    }

    public static function fetchInstagramMedia(string $sourceUrl): array {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $sourceUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, self::getFetchHeaders());
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        $buffer = curl_exec($ch);
        $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || !$buffer) {
            throw new Exception("Media unavailable ($httpCode)");
        }

        return [
            'buffer' => $buffer,
            'contentType' => $contentType ?: 'image/jpeg'
        ];
    }
}
