<?php

require_once __DIR__ . '/instagram.php';
require_once __DIR__ . '/../storage.php';

class PortfolioImportService {
    private static function guessCategory(string $caption = ""): string {
        $lower = strtolower($caption);
        if (strpos($lower, 'wedding') !== false || strpos($lower, 'bride') !== false || strpos($lower, 'groom') !== false) {
            return "Weddings";
        }
        if (strpos($lower, 'corporate') !== false || strpos($lower, 'brand') !== false || strpos($lower, 'awards') !== false) {
            return "Corporate";
        }
        return "Private Events";
    }

    private static function titleFromCaption(string $caption = "", int $index = 0): string {
        $lines = preg_split('/[\n#]/', $caption);
        $firstLine = isset($lines[0]) ? trim(preg_replace('/\s+/', ' ', $lines[0])) : '';
        if (mb_strlen($firstLine) >= 8 && mb_strlen($firstLine) <= 160) {
            return $firstLine;
        }
        return "Regal Knot event styling " . ($index + 1);
    }

    private static function extractShortcode(string $instagramUrl = ""): string {
        if (preg_match('/\/(p|reel)\/([^\/?#]+)/', $instagramUrl, $matches)) {
            return $matches[2];
        }
        return "";
    }

    public static function importPortfolioFromInstagram(int $limit = 6): array {
        $feed = null;
        $feedError = null;

        try {
            $feed = InstagramFeedService::fetchInstagramFeed();
            $feedError = $feed['error'] ?? null;
        } catch (Exception $e) {
            $feedError = $e->getMessage();
            $feed = InstagramFeedService::getCachedInstagramFeed();
        }

        if (empty($feed['posts'])) {
            $username = getenv('INSTAGRAM_USERNAME') ?: 'regal.knot.events';
            return [
                'ok' => false,
                'error' => $feedError ?: "Instagram feed unavailable for @$username. Instagram may be rate-limiting — wait a few minutes, confirm INSTAGRAM_USERNAME in backend-php/.env, or add images with Select image / URL."
            ];
        }

        $portfolioStorage = $GLOBALS['portfolioStorage'];
        $existing = $portfolioStorage->findAll();
        $existingUrls = [];
        $existingShortcodes = [];

        foreach ($existing as $item) {
            if (!empty($item['instagramUrl'])) {
                $existingUrls[$item['instagramUrl']] = true;
                $shortcode = self::extractShortcode($item['instagramUrl']);
                if ($shortcode) {
                    $existingShortcodes[$shortcode] = true;
                }
            }
        }

        $max = min(max($limit, 1), 12);
        $created = [];
        $postsToImport = array_slice($feed['posts'], 0, $max);

        foreach ($postsToImport as $post) {
            if (isset($existingUrls[$post['url']]) || isset($existingShortcodes[$post['shortcode']])) {
                continue;
            }

            $desc = !empty($post['caption']) ? $post['caption'] : "Styled by Regal Knot Events";
            $desc = mb_substr($desc, 0, 500);

            $newItem = $portfolioStorage->create([
                'title' => self::titleFromCaption($post['caption'], count($created)),
                'category' => self::guessCategory($post['caption']),
                'imageUrl' => "/api/instagram/media/" . $post['shortcode'],
                'gallery' => [],
                'clientName' => "",
                'description' => $desc,
                'highlights' => [],
                'instagramUrl' => $post['url'],
                'published' => true,
                'sortOrder' => count($existing) + count($created) + 1
            ]);

            $created[] = $newItem;
            $existingUrls[$post['url']] = true;
            $existingShortcodes[$post['shortcode']] = true;
        }

        if (count($created) === 0) {
            return [
                'ok' => false,
                'error' => "No new Instagram posts to import (already in portfolio)."
            ];
        }

        return [
            'ok' => true,
            'items' => $created,
            'count' => count($created)
        ];
    }
}
