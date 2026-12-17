<?php

namespace App\Helpers;

use App\Models\Setting;

class AdSlotHelper
{
    /**
     * Per-request cache for ad slot settings to prevent repeated DB queries.
     *
     * @var array<string, string>|null
     */
    protected static $cachedAdSettings = null;

    /**
     * Reset cached settings (useful for testing or after saving settings).
     */
    public static function clearCache(): void
    {
        self::$cachedAdSettings = null;
    }

    /**
     * Fetch ad slot setting value from cache/database.
     */
    public static function getAdSetting(string $key): string
    {
        if (self::$cachedAdSettings === null) {
            try {
                self::$cachedAdSettings = Setting::whereIn('key', [
                    'ad_slot_description_middle',
                    'ad_slot_description_bottom',
                    'ad_slot_article_1',
                    'ad_slot_article_2',
                    'ad_slot_article_3',
                ])->pluck('value', 'key')->map(function ($val) {
                    return (string) ($val ?? '');
                })->toArray();
            } catch (\Throwable $e) {
                self::$cachedAdSettings = [];
            }
        }

        return (string) (self::$cachedAdSettings[$key] ?? '');
    }

    /**
     * Wrap ad script/HTML in a responsive container.
     * Returns empty string if the ad code is empty/whitespace.
     */
    public static function wrapAdSlot(
        ?string $adCode,
        string $slotName,
        string $marginClass = 'my-4',
        string $marginRem = '1rem'
    ): string {
        $trimmed = trim((string) $adCode);
        if ($trimmed === '') {
            return '';
        }

        $safeSlot = htmlspecialchars($slotName, ENT_QUOTES, 'UTF-8');

        return '<div class="ad-slot-container not-prose ' . $marginClass . ' w-full overflow-hidden flex justify-center items-center" data-ad-slot="' . $safeSlot . '" style="margin-top: ' . $marginRem . '; margin-bottom: ' . $marginRem . ';">'
            . "\n" . $trimmed . "\n"
            . '</div>';
    }

    /**
     * Check whether an HTML or text snippet has meaningful content (non-empty text or media).
     */
    protected static function hasMeaningfulContent(string $fragment): bool
    {
        $plain = html_entity_decode(strip_tags($fragment), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = str_replace("\xC2\xA0", ' ', $plain);

        if (trim($plain) !== '') {
            return true;
        }

        return (bool) preg_match('/<(?:img|iframe|video|svg)\b/i', $fragment);
    }

    /**
     * Collect ending byte offsets of meaningful HTML <p> paragraphs (with malformed </p> fallback).
     *
     * @return array<int, int>
     */
    protected static function extractParagraphEndOffsets(string $html): array
    {
        $meaningfulOffsets = [];

        if (preg_match_all('/<p\b[^>]*>.*?<\/p>/is', $html, $matches, PREG_OFFSET_CAPTURE)) {
            foreach ($matches[0] as $match) {
                if (self::hasMeaningfulContent($match[0])) {
                    $meaningfulOffsets[] = $match[1] + strlen($match[0]);
                }
            }
            return $meaningfulOffsets;
        }

        if (preg_match_all('/<\/p>/i', $html, $closingMatches, PREG_OFFSET_CAPTURE)) {
            $prevEnd = 0;
            foreach ($closingMatches[0] as $match) {
                $endPos = $match[1] + strlen($match[0]);
                $segment = substr($html, $prevEnd, $endPos - $prevEnd);
                if (self::hasMeaningfulContent($segment)) {
                    $meaningfulOffsets[] = $endPos;
                }
                $prevEnd = $endPos;
            }
        }

        return $meaningfulOffsets;
    }

    /**
     * Render listing description with optional middle (after 2nd paragraph)
     * and bottom (after last paragraph) ad slots injected.
     */
    public static function renderDescriptionWithAds(
        ?string $description,
        ?string $middleAd = null,
        ?string $bottomAd = null
    ): string {
        // Defense-in-depth XSS sanitization on user listing description ONLY (admin ad slots stay raw)
        $description = \App\Services\HtmlSanitizer::sanitizeUserHtml((string) ($description ?? ''));
        $middleCode = $middleAd !== null ? $middleAd : self::getAdSetting('ad_slot_description_middle');
        $bottomCode = $bottomAd !== null ? $bottomAd : self::getAdSetting('ad_slot_description_bottom');

        $middleHtml = self::wrapAdSlot($middleCode, 'description_middle', 'my-4', '1rem');
        $bottomHtml = self::wrapAdSlot($bottomCode, 'description_bottom', 'my-4', '1rem');

        if (trim($description) === '') {
            return $bottomHtml;
        }

        $output = $description;

        if ($middleHtml !== '') {
            $output = self::injectAfterSecondParagraph($output, $middleHtml);
        }

        if ($bottomHtml !== '') {
            $output .= "\n" . $bottomHtml;
        }

        return $output;
    }

    /**
     * Extract 11-character YouTube video ID from standard watch, youtu.be, shorts, live, or embed URLs.
     */
    public static function extractYoutubeVideoId(string $url): ?string
    {
        $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($url === '' || !preg_match('/^https?:\/\/(?:www\.|m\.)?(?:youtube\.com|youtu\.be|youtube-nocookie\.com)\//i', $url)) {
            return null;
        }

        // Handle watch?v=ID (even when v= is not the first query parameter)
        if (preg_match('/(?:youtube\.com|youtube-nocookie\.com)\/watch\b[^\s"\'<>]*[?&]v=([A-Za-z0-9_-]{11})(?:[&#\s]|$)/i', $url, $m)) {
            return $m[1];
        }

        // Handle youtu.be/ID, /shorts/ID, /embed/ID, /live/ID, /v/ID
        if (preg_match('/(?:youtu\.be\/|(?:youtube\.com|youtube-nocookie\.com)\/(?:shorts|embed|live|v)\/)([A-Za-z0-9_-]{11})(?:[?&#\/\s]|$)/i', $url, $m)) {
            return $m[1];
        }

        return null;
    }

    /**
     * Build responsive 16:9 YouTube iframe embed HTML block.
     */
    public static function buildYoutubeEmbedHtml(string $videoId): string
    {
        $safeId = htmlspecialchars($videoId, ENT_QUOTES, 'UTF-8');

        return '<div class="my-6 w-full overflow-hidden rounded-xl shadow-sm aspect-video youtube-embed-wrapper not-prose" style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; margin-top: 1.5rem; margin-bottom: 1.5rem;">' . "\n"
            . '  <iframe class="w-full h-full" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0;" src="https://www.youtube.com/embed/' . $safeId . '" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen loading="lazy"></iframe>' . "\n"
            . '</div>';
    }

    /**
     * Convert standalone YouTube URLs (in their own paragraph or line) into responsive 16:9 YouTube embeds.
     * Inline YouTube links surrounded by other text inside a paragraph remain untouched as regular links.
     */
    public static function convertYoutubeLinksToEmbed(?string $html): string
    {
        $html = (string) ($html ?? '');
        if ($html === '' || !preg_match('/(?:youtube\.com|youtu\.be|youtube-nocookie\.com)/i', $html)) {
            return $html;
        }

        // 1. Standalone <p>...</p> containing ONLY a YouTube URL (bare text, single <a> tag with URL text, or <img> embed syntax)
        $html = preg_replace_callback('/<p\b[^>]*>(.*?)<\/p>/is', function ($matches) {
            $fullParagraph = $matches[0];
            $inner = trim(str_replace(["\xC2\xA0", '&nbsp;'], ' ', $matches[1]));
            // Trim optional surrounding <br> or simple inline emphasis wrappers when nothing else exists
            $trimmed = trim(preg_replace('/^(?:<br\s*\/?>\s*)+|(?:<br\s*\/?>\s*)+$/i', '', $inner));

            if ($trimmed === '') {
                return $fullParagraph;
            }

            // Case A: Bare URL text inside <p> (no other text or HTML tags)
            if (strip_tags($trimmed) === $trimmed) {
                $videoId = self::extractYoutubeVideoId($trimmed);
                if ($videoId !== null && preg_match('/^https?:\/\/\S+$/i', $trimmed)) {
                    return self::buildYoutubeEmbedHtml($videoId);
                }
                return $fullParagraph;
            }

            // Case B: Single <a> tag occupying the entire <p>, where visible anchor text is empty or is itself a YouTube URL
            if (preg_match('/^<a\b([^>]*)>(.*?)<\/a>$/is', $trimmed, $am)) {
                $attrs = $am[1];
                $anchorText = trim(html_entity_decode(strip_tags($am[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if (preg_match('/\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/is', $attrs, $hm)) {
                    $href = $hm[1] !== '' ? $hm[1] : ($hm[2] ?? '');
                    $videoId = self::extractYoutubeVideoId($href);
                    if ($videoId !== null) {
                        $textIsUrl = ($anchorText === '' || preg_match('/^https?:\/\/\S+$/i', $anchorText) || self::extractYoutubeVideoId($anchorText) !== null);
                        if ($textIsUrl) {
                            return self::buildYoutubeEmbedHtml($videoId);
                        }
                    }
                }
                return $fullParagraph;
            }

            // Case C: Markdown image-video syntax ![](https://youtube.com/...) rendered as <p><img src="..."></p>
            if (preg_match('/^<img\b([^>]*)>$/is', $trimmed, $im)) {
                if (preg_match('/\bsrc\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/is', $im[1], $sm)) {
                    $src = $sm[1] !== '' ? $sm[1] : ($sm[2] ?? '');
                    $videoId = self::extractYoutubeVideoId($src);
                    if ($videoId !== null) {
                        return self::buildYoutubeEmbedHtml($videoId);
                    }
                }
            }

            // Inline text + YouTube link inside the same paragraph -> keep intact
            return $fullParagraph;
        }, $html);

        // 2. Plain-text standalone YouTube URL on its own line (outside HTML tags)
        $html = preg_replace_callback('/(^|\r?\n)[ \t]*(https?:\/\/(?:www\.|m\.)?(?:youtube\.com|youtu\.be|youtube-nocookie\.com)\/[^\s<>"\']+)[ \t]*(?=\r?\n|$)/i', function ($m) {
            $videoId = self::extractYoutubeVideoId($m[2]);
            if ($videoId !== null) {
                return $m[1] . self::buildYoutubeEmbedHtml($videoId);
            }
            return $m[0];
        }, $html);

        return $html;
    }

    /**
     * Render article content with automatic YouTube embed fallback and up to 3 proportionally distributed in-article ad slots:
     * - Slot 1 (top): after 2nd paragraph (if total paragraphs >= 3)
     * - Slot 2 (middle): around midpoint floor($total / 2), minimum after 4th paragraph (and before last paragraph)
     * - Slot 3 (bottom): right after the last paragraph of article content
     */
    public static function renderArticleWithAds(
        ?string $content,
        ?string $slot1 = null,
        ?string $slot2 = null,
        ?string $slot3 = null
    ): string {
        $content = self::convertYoutubeLinksToEmbed((string) ($content ?? ''));

        $code1 = $slot1 !== null ? $slot1 : self::getAdSetting('ad_slot_article_1');
        $code2 = $slot2 !== null ? $slot2 : self::getAdSetting('ad_slot_article_2');
        $code3 = $slot3 !== null ? $slot3 : self::getAdSetting('ad_slot_article_3');

        $slot1Html = self::wrapAdSlot($code1, 'article_1', 'my-6', '1.5rem');
        $slot2Html = self::wrapAdSlot($code2, 'article_2', 'my-6', '1.5rem');
        $slot3Html = self::wrapAdSlot($code3, 'article_3', 'my-6', '1.5rem');

        if (trim($content) === '') {
            return $slot3Html;
        }

        $output = $content;

        if ($slot1Html !== '' || $slot2Html !== '') {
            $output = self::injectArticleSlots($output, $slot1Html, $slot2Html);
        }

        if ($slot3Html !== '') {
            $output .= "\n" . $slot3Html;
        }

        return $output;
    }

    /**
     * Compute 0-based paragraph indices where Slot 1 and Slot 2 should be inserted.
     *
     * @return array<int, string> Map of 0-based paragraph index => wrapped ad HTML
     */
    protected static function buildArticleInsertionMap(int $totalParagraphs, string $slot1Html, string $slot2Html): array
    {
        $map = [];

        // Slot 1: after 2nd paragraph (index 1) if total paragraphs >= 3
        if ($slot1Html !== '' && $totalParagraphs >= 3) {
            $map[1] = $slot1Html;
        }

        // Slot 2: around midpoint floor(total / 2), at least after 4th paragraph (1-based >= 4, 0-based >= 3)
        // and strictly before the last paragraph so it stays inside the article body and never stacks on Slot 3
        if ($slot2Html !== '') {
            $targetParagraph = max(4, (int) floor($totalParagraphs / 2));
            if ($targetParagraph < $totalParagraphs) {
                $targetIdx = $targetParagraph - 1;
                if (!isset($map[$targetIdx])) {
                    $map[$targetIdx] = $slot2Html;
                }
            }
        }

        return $map;
    }

    /**
     * Inject Slot 1 and Slot 2 into article content across HTML and plain-text formats.
     */
    protected static function injectArticleSlots(string $content, string $slot1Html, string $slot2Html): string
    {
        // 1. HTML <p>...</p> paragraphs
        if (stripos($content, '</p>') !== false) {
            $offsets = self::extractParagraphEndOffsets($content);
            $insertionMap = self::buildArticleInsertionMap(count($offsets), $slot1Html, $slot2Html);

            if (!empty($insertionMap)) {
                $offsetInsertions = [];
                foreach ($insertionMap as $paraIdx => $adHtml) {
                    $offsetInsertions[$offsets[$paraIdx]] = $adHtml;
                }

                // Splice from highest offset to lowest so earlier offsets remain valid
                krsort($offsetInsertions);
                foreach ($offsetInsertions as $offset => $adHtml) {
                    $content = substr($content, 0, $offset)
                        . "\n" . $adHtml . "\n"
                        . substr($content, $offset);
                }
            }

            return $content;
        }

        // 2. <br><br> separated paragraphs
        if (preg_match('/(?:<br\s*\/?>\s*){2,}/i', $content)) {
            $parts = preg_split('/((?:<br\s*\/?>\s*){2,})/i', $content, -1, PREG_SPLIT_DELIM_CAPTURE);
            $meaningfulPartIndices = [];

            for ($i = 0; $i < count($parts); $i += 2) {
                if (self::hasMeaningfulContent($parts[$i])) {
                    $meaningfulPartIndices[] = $i;
                }
            }

            $insertionMap = self::buildArticleInsertionMap(count($meaningfulPartIndices), $slot1Html, $slot2Html);
            if (!empty($insertionMap)) {
                $partAdMap = [];
                foreach ($insertionMap as $paraIdx => $adHtml) {
                    $partAdMap[$meaningfulPartIndices[$paraIdx]] = $adHtml;
                }

                $rebuilt = '';
                $totalParts = count($parts);
                for ($i = 0; $i < $totalParts; $i++) {
                    $rebuilt .= $parts[$i];
                    if (isset($partAdMap[$i])) {
                        $rebuilt .= "\n" . $partAdMap[$i] . "\n";
                        if (($i + 1) < $totalParts && preg_match('/^(?:<br\s*\/?>\s*){2,}$/i', $parts[$i + 1])) {
                            $i++;
                        }
                    }
                }

                return $rebuilt;
            }

            return $content;
        }

        // 3. Plain text / newline-separated paragraphs (\n\n or \r\n\r\n)
        if (preg_match('/\r?\n\s*\r?\n/', $content)) {
            $rawParagraphs = preg_split('/\r?\n\s*\r?\n/', trim($content));
            $paragraphs = array_values(array_filter($rawParagraphs, function ($p) {
                return self::hasMeaningfulContent($p);
            }));

            $insertionMap = self::buildArticleInsertionMap(count($paragraphs), $slot1Html, $slot2Html);
            if (!empty($insertionMap)) {
                $isPlainText = (strip_tags($content) === $content);
                $result = [];

                foreach ($paragraphs as $index => $paragraph) {
                    $result[] = $isPlainText
                        ? '<p>' . nl2br(e(trim($paragraph)), false) . '</p>'
                        : $paragraph;

                    if (isset($insertionMap[$index])) {
                        $result[] = $insertionMap[$index];
                    }
                }

                return implode("\n", $result);
            }

            return $content;
        }

        // 4. Fallback: HTML block elements (leaf <div>, <h2>, <h3>)
        if (preg_match_all('/<div\b[^>]*>(?:(?!<div\b).)*?<\/div>|<h[23]\b[^>]*>.*?<\/h[23]>/is', $content, $blockMatches, PREG_OFFSET_CAPTURE)) {
            $offsets = [];
            foreach ($blockMatches[0] as $match) {
                if (self::hasMeaningfulContent($match[0])) {
                    $offsets[] = $match[1] + strlen($match[0]);
                }
            }

            $insertionMap = self::buildArticleInsertionMap(count($offsets), $slot1Html, $slot2Html);
            if (!empty($insertionMap)) {
                $offsetInsertions = [];
                foreach ($insertionMap as $idx => $adHtml) {
                    $offsetInsertions[$offsets[$idx]] = $adHtml;
                }

                krsort($offsetInsertions);
                foreach ($offsetInsertions as $offset => $adHtml) {
                    $content = substr($content, 0, $offset)
                        . "\n" . $adHtml . "\n"
                        . substr($content, $offset);
                }
            }
        }

        return $content;
    }

    /**
     * Inject HTML block right after the 2nd paragraph of a listing description.
     * Supports HTML <p>...</p>, <br><br>, plain text \n\n, and leaf <div>...</div> blocks.
     */
    protected static function injectAfterSecondParagraph(string $description, string $adHtml): string
    {
        // 1. HTML <p>...</p> paragraphs
        if (stripos($description, '</p>') !== false) {
            $meaningfulOffsets = self::extractParagraphEndOffsets($description);
            if (count($meaningfulOffsets) >= 2) {
                $insertPos = $meaningfulOffsets[1];
                return substr($description, 0, $insertPos)
                    . "\n" . $adHtml . "\n"
                    . substr($description, $insertPos);
            }

            return $description;
        }

        // 2. <br><br> separated paragraphs
        if (preg_match('/(?:<br\s*\/?>\s*){2,}/i', $description)) {
            $parts = preg_split('/((?:<br\s*\/?>\s*){2,})/i', $description, -1, PREG_SPLIT_DELIM_CAPTURE);
            $meaningfulIndices = [];

            for ($i = 0; $i < count($parts); $i += 2) {
                if (self::hasMeaningfulContent($parts[$i])) {
                    $meaningfulIndices[] = $i;
                }
            }

            if (count($meaningfulIndices) >= 2) {
                $secondIdx = $meaningfulIndices[1];
                $rebuilt = '';
                $totalParts = count($parts);

                for ($i = 0; $i < $totalParts; $i++) {
                    $rebuilt .= $parts[$i];
                    if ($i === $secondIdx) {
                        $rebuilt .= "\n" . $adHtml . "\n";
                        if (($i + 1) < $totalParts && preg_match('/^(?:<br\s*\/?>\s*){2,}$/i', $parts[$i + 1])) {
                            $i++;
                        }
                    }
                }

                return $rebuilt;
            }

            return $description;
        }

        // 3. Plain text / newline-separated paragraphs (\n\n or \r\n\r\n)
        if (preg_match('/\r?\n\s*\r?\n/', $description)) {
            $rawParagraphs = preg_split('/\r?\n\s*\r?\n/', trim($description));
            $paragraphs = array_values(array_filter($rawParagraphs, function ($p) {
                return self::hasMeaningfulContent($p);
            }));

            if (count($paragraphs) >= 2) {
                $isPlainText = (strip_tags($description) === $description);
                $result = [];

                foreach ($paragraphs as $index => $paragraph) {
                    $formatted = $isPlainText
                        ? '<p>' . nl2br(e(trim($paragraph)), false) . '</p>'
                        : $paragraph;
                    $result[] = $formatted;

                    if ($index === 1) {
                        $result[] = $adHtml;
                    }
                }

                return implode("\n", $result);
            }

            return $description;
        }

        // 4. Leaf <div>...</div> block paragraphs (e.g. pasted from Facebook/WhatsApp)
        if (stripos($description, '</div>') !== false) {
            if (preg_match_all('/<div\b[^>]*>(?:(?!<div\b).)*?<\/div>/is', $description, $divMatches, PREG_OFFSET_CAPTURE)) {
                $meaningfulOffsets = [];
                foreach ($divMatches[0] as $match) {
                    $chunk = $match[0];
                    $offset = $match[1];
                    if (self::hasMeaningfulContent($chunk)) {
                        $meaningfulOffsets[] = $offset + strlen($chunk);
                    }
                }

                if (count($meaningfulOffsets) >= 2) {
                    $insertPos = $meaningfulOffsets[1];
                    return substr($description, 0, $insertPos)
                        . "\n" . $adHtml . "\n"
                        . substr($description, $insertPos);
                }
            }
        }

        return $description;
    }
}
