<?php

namespace App\Services;

class ArticleSeoService
{
    /**
     * Common Indonesian & English stop words to ignore when extracting keywords.
     *
     * @var array<int, string>
     */
    protected static $stopWords = [
        'dan', 'yang', 'di', 'ke', 'dari', 'untuk', 'pada', 'dengan', 'atau', 'ini', 'itu',
        'adalah', 'sebagai', 'dalam', 'akan', 'juga', 'oleh', 'agar', 'karena', 'lebih',
        'dapat', 'bisa', 'anda', 'kita', 'kami', 'mereka', 'tidak', 'belum', 'sudah', 'telah',
        'saat', 'ketika', 'secara', 'tentang', 'bagi', 'serta', 'namun', 'tetapi', 'seperti',
        'the', 'and', 'for', 'with', 'from', 'that', 'this', 'your', 'about', 'into', 'are',
        'cara', 'tips', 'panduan', 'lengkap', 'terbaru', 'tahun', 'berapa', 'mengapa', 'bagaimana',
    ];

    /**
     * Trim text cleanly on a word boundary so it never cuts a word in half.
     */
    public function truncateWords(string $text, int $maxLength): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        if (mb_strlen($text) <= $maxLength) {
            return $text;
        }

        $cut = mb_substr($text, 0, $maxLength);
        $lastSpace = mb_strrpos($cut, ' ');
        if ($lastSpace !== false && $lastSpace >= (int) floor($maxLength * 0.6)) {
            $cut = mb_substr($cut, 0, $lastSpace);
        }

        return rtrim($cut, " \t\n\r\0\x0B,.;:-|—–/");
    }

    /**
     * Generate optimal SEO Title (max 65 characters).
     */
    public function generateSeoTitle(string $title, string $brand = 'Wismaindo', int $maxLength = 65): string
    {
        $cleanTitle = trim(preg_replace('/\s+/u', ' ', strip_tags($title)));
        if ($cleanTitle === '') {
            return $brand;
        }

        $suffix = ' | ' . $brand;
        $hasBrand = stripos($cleanTitle, $brand) !== false;

        if (!$hasBrand && mb_strlen($cleanTitle . $suffix) <= $maxLength) {
            return $cleanTitle . $suffix;
        }

        if ($hasBrand && mb_strlen($cleanTitle) <= $maxLength) {
            return $cleanTitle;
        }

        if (!$hasBrand) {
            $budget = $maxLength - mb_strlen($suffix);
            if ($budget >= 32) {
                $short = $this->truncateWords($cleanTitle, $budget);
                if (mb_strlen($short) >= 24) {
                    return $short . $suffix;
                }
            }
        }

        return $this->truncateWords($cleanTitle, $maxLength);
    }

    /**
     * Extract clean summary Meta Description (target 145–160 characters) from article HTML.
     */
    public function generateMetaDescription(string $htmlContent, string $fallbackTitle = '', int $maxLength = 160): string
    {
        // Strip scripts, styles, tables, figures, and headings so we get true opening prose
        $cleaned = preg_replace('/<(script|style|noscript|table|svg|iframe)\b[^>]*>.*?<\/\1>/is', ' ', $htmlContent);
        $cleaned = preg_replace('/<h[1-6]\b[^>]*>.*?<\/h[1-6]>/is', ' ', $cleaned);

        // Prefer opening <p> paragraphs first
        $candidateText = '';
        if (preg_match_all('/<p\b[^>]*>(.*?)<\/p>/is', $cleaned, $matches)) {
            $parts = [];
            foreach ($matches[1] as $pInner) {
                $pText = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($pInner), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                $pText = str_replace("\xC2\xA0", ' ', $pText);
                $pText = trim($pText);
                if (mb_strlen($pText) >= 25) {
                    $parts[] = $pText;
                    if (mb_strlen(implode(' ', $parts)) >= 220) {
                        break;
                    }
                }
            }
            $candidateText = implode(' ', $parts);
        }

        if (trim($candidateText) === '') {
            $candidateText = html_entity_decode(strip_tags($cleaned), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $candidateText = str_replace("\xC2\xA0", ' ', $candidateText);
            $candidateText = trim(preg_replace('/\s+/u', ' ', $candidateText));
        }

        if ($candidateText === '') {
            $candidateText = trim($fallbackTitle);
        }

        if (mb_strlen($candidateText) <= $maxLength) {
            return $candidateText;
        }

        // Try to end naturally on sentence boundary between 120 and 160 chars
        $slice = mb_substr($candidateText, 0, $maxLength);
        if (preg_match('/^(.{120,160}?[.!?])(?:\s|$)/u', $slice, $sm)) {
            return trim($sm[1]);
        }

        return $this->truncateWords($candidateText, $maxLength);
    }

    /**
     * Extract 5–8 clean, deduplicated keyword phrases from focus keyword, category, title, H2/H3, and bold text.
     */
    public function generateMetaKeywords(
        string $title,
        string $htmlContent,
        ?string $categoryName = null,
        ?string $focusKeyword = null,
        int $minCount = 5,
        int $maxCount = 8
    ): string {
        $phrases = [];
        $seen = [];

        $addPhrase = function (?string $raw) use (&$phrases, &$seen, $maxCount) {
            if (count($phrases) >= $maxCount || $raw === null) {
                return;
            }
            $clean = html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $clean = str_replace("\xC2\xA0", ' ', $clean);
            // Strip leading numbering like "1. " or "A) "
            $clean = preg_replace('/^\s*(?:\d+[\.\)\-:]\s*|[a-zA-Z][\.\)]\s*)/u', '', $clean);
            $clean = preg_replace('/[^\p{L}\p{N}\s\-&]/u', ' ', $clean);
            $clean = trim(preg_replace('/\s+/u', ' ', $clean));
            $lower = mb_strtolower($clean);

            if ($lower === '' || mb_strlen($lower) < 3 || mb_strlen($lower) > 55) {
                return;
            }

            $words = explode(' ', $lower);
            if (count($words) > 6) {
                $clean = implode(' ', array_slice(explode(' ', $clean), 0, 5));
                $lower = mb_strtolower($clean);
            }

            if (in_array($lower, self::$stopWords, true) || isset($seen[$lower])) {
                return;
            }

            $seen[$lower] = true;
            $phrases[] = $clean;
        };

        // 1. Focus keyword(s) first
        if (!empty($focusKeyword)) {
            foreach (explode(',', $focusKeyword) as $fk) {
                $addPhrase($fk);
            }
        }

        // 2. Clean title phrase (split by : | - if compound title)
        $titleParts = preg_split('/\s*[:|\-–—]\s*/u', trim($title));
        foreach ($titleParts as $tp) {
            $addPhrase($tp);
        }

        // 3. Category name
        if (!empty($categoryName) && mb_strtolower(trim($categoryName)) !== 'pilih kategori...') {
            $addPhrase($categoryName);
        }

        // 4. Headings H2 & H3
        if (preg_match_all('/<h[23]\b[^>]*>(.*?)<\/h[23]>/is', $htmlContent, $hMatches)) {
            foreach ($hMatches[1] as $h) {
                $addPhrase($h);
                if (count($phrases) >= $maxCount) {
                    break;
                }
            }
        }

        // 5. Bold / strong phrases
        if (count($phrases) < $maxCount && preg_match_all('/<(?:strong|b)\b[^>]*>(.*?)<\/(?:strong|b)>/is', $htmlContent, $bMatches)) {
            foreach ($bMatches[1] as $b) {
                $addPhrase($b);
                if (count($phrases) >= $maxCount) {
                    break;
                }
            }
        }

        // 6. Fallback significant words / bigrams from title + body if fewer than $minCount
        if (count($phrases) < $minCount) {
            $plain = mb_strtolower(strip_tags($title . ' ' . $htmlContent));
            $plain = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $plain);
            $tokens = array_values(array_filter(explode(' ', $plain), function ($w) {
                return mb_strlen($w) >= 4 && !is_numeric($w) && !in_array($w, self::$stopWords, true);
            }));
            $freq = array_count_values($tokens);
            arsort($freq);
            foreach (array_keys($freq) as $word) {
                $addPhrase($word);
                if (count($phrases) >= $minCount) {
                    break;
                }
            }
        }

        return implode(', ', array_slice($phrases, 0, $maxCount));
    }

    /**
     * Automatically populate any missing SEO fields in article payload.
     */
    public function fillMissingSeoFields(array $data, ?string $categoryName = null, ?string $focusKeyword = null): array
    {
        $title = (string) ($data['title'] ?? '');
        $content = (string) ($data['content'] ?? '');

        $seoTitle = trim((string) ($data['seo_title'] ?? ''));
        if ($seoTitle === '') {
            $seoTitle = trim((string) ($data['meta_title'] ?? ''));
        }
        if ($seoTitle === '') {
            $seoTitle = $this->generateSeoTitle($title);
        }
        $data['seo_title'] = $seoTitle;
        $data['meta_title'] = $seoTitle;

        if (trim((string) ($data['meta_desc'] ?? '')) === '') {
            $data['meta_desc'] = $this->generateMetaDescription($content, $title);
        }

        if (trim((string) ($data['meta_keywords'] ?? '')) === '') {
            $data['meta_keywords'] = $this->generateMetaKeywords($title, $content, $categoryName, $focusKeyword);
        }

        if (trim((string) ($data['social_title'] ?? '')) === '') {
            $data['social_title'] = $data['seo_title'];
        }

        if (trim((string) ($data['social_desc'] ?? '')) === '') {
            $data['social_desc'] = $data['meta_desc'];
        }

        return $data;
    }
}
