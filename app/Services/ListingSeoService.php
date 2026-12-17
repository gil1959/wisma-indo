<?php

namespace App\Services;

class ListingSeoService
{
    /** @var array<int, string> */
    protected static $stopWords = [
        'dan', 'yang', 'di', 'ke', 'dari', 'untuk', 'pada', 'dengan', 'atau', 'ini', 'itu',
        'adalah', 'sebagai', 'dalam', 'akan', 'juga', 'oleh', 'agar', 'karena', 'lebih',
        'dapat', 'bisa', 'anda', 'kita', 'kami', 'mereka', 'tidak', 'belum', 'sudah', 'telah',
        'saat', 'ketika', 'secara', 'tentang', 'bagi', 'serta', 'namun', 'tetapi', 'seperti',
        'sangat', 'hanya', 'langsung', 'hubungi', 'segera', 'tersedia', 'harga', 'mulai',
        'the', 'and', 'for', 'with', 'from', 'that', 'this', 'your',
    ];

    public function truncateWords(string $text, int $maxLength): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        if (mb_strlen($text) <= $maxLength) {
            return $text;
        }

        $cut = mb_substr($text, 0, $maxLength);
        $lastSpace = mb_strrpos($cut, ' ');
        if ($lastSpace !== false && $lastSpace >= (int) floor($maxLength * 0.55)) {
            $cut = mb_substr($cut, 0, $lastSpace);
        }

        return rtrim($cut, " \t\n\r\0\x0B,.;:-|—–/");
    }

    /**
     * Extract short readable city/district name from location string.
     */
    protected function extractShortLocation(?string $location, ?string $serviceArea = null, ?string $address = null): string
    {
        $raw = trim((string) ($location ?: ($serviceArea ?: ($address ?: ''))));
        if ($raw === '') {
            return '';
        }

        $parts = array_values(array_filter(array_map('trim', explode(',', $raw))));
        if (empty($parts)) {
            return '';
        }

        // Take first segment (usually Kota / Kecamatan) cleanly capped at 24 chars
        $candidate = $parts[0];
        if (mb_strlen($candidate) > 24 && isset($parts[1]) && mb_strlen($parts[1]) <= 24) {
            $candidate = $parts[1];
        }

        return $this->truncateWords($candidate, 24);
    }

    /**
     * Normalize category type to 'property', 'goods', or 'services'.
     */
    protected function normalizeType(?string $type): string
    {
        $t = strtolower(trim((string) $type));
        if (in_array($t, ['barang', 'goods'], true)) {
            return 'goods';
        }
        if (in_array($t, ['jasa', 'service', 'services'], true)) {
            return 'services';
        }
        return 'property';
    }

    /**
     * Generate category-aware SEO Title (max 65 characters).
     */
    public function generateSeoTitle(array $data, string $brand = 'Wismaindo', int $maxLength = 65): string
    {
        $title = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($data['title'] ?? ''))));
        if ($title === '') {
            return $brand;
        }

        $type = $this->normalizeType($data['type'] ?? $data['category'] ?? 'property');
        $shortLoc = $this->extractShortLocation(
            $data['location'] ?? null,
            $data['service_area'] ?? null,
            $data['address'] ?? null
        );
        $hasLocInTitle = $shortLoc !== '' && stripos($title, $shortLoc) !== false;
        $hasBrand = stripos($title, $brand) !== false;
        $suffix = $hasBrand ? '' : ' | ' . $brand;

        // Build full preferred candidate per category
        if ($type === 'goods') {
            $base = preg_match('/^(?:jual|dijual)\b/i', $title) ? $title : 'Jual ' . $title;
            $withLoc = (!$hasLocInTitle && $shortLoc !== '') ? ($base . ' ' . $shortLoc) : $base;
        } elseif ($type === 'services') {
            $base = preg_match('/\bprofesional\b/i', $title) ? $title : ($title . ' Profesional');
            $withLoc = (!$hasLocInTitle && $shortLoc !== '') ? ($base . ' ' . $shortLoc) : $base;
        } else {
            $base = $title;
            $withLoc = (!$hasLocInTitle && $shortLoc !== '') ? ($base . ' di ' . $shortLoc) : $base;
        }

        if (mb_strlen($withLoc . $suffix) <= $maxLength) {
            return $withLoc . $suffix;
        }

        // Try base + suffix (without adding location if too long)
        if (mb_strlen($base . $suffix) <= $maxLength) {
            return $base . $suffix;
        }

        // Try raw title + suffix
        if (mb_strlen($title . $suffix) <= $maxLength) {
            return $title . $suffix;
        }

        // Fit truncated base + suffix cleanly within 65 chars
        $budget = $maxLength - mb_strlen($suffix);
        if ($suffix !== '' && $budget >= 30) {
            $short = $this->truncateWords($withLoc, $budget);
            if (mb_strlen($short) >= 24) {
                return $short . $suffix;
            }
        }

        return $this->truncateWords($withLoc, $maxLength);
    }

    /**
     * Generate natural Meta Description (140–160 chars) combining opening prose, price/location, and CTA.
     */
    public function generateMetaDescription(array $data, int $maxLength = 160): string
    {
        $title = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($data['title'] ?? ''))));
        $rawHtml = (string) ($data['description'] ?? '');
        $cleaned = preg_replace('/<(script|style|noscript|table|svg|iframe)\b[^>]*>.*?<\/\1>/is', ' ', $rawHtml);
        $plainDesc = html_entity_decode(strip_tags($cleaned), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plainDesc = str_replace("\xC2\xA0", ' ', $plainDesc);
        $plainDesc = trim(preg_replace('/\s+/u', ' ', $plainDesc));

        $shortLoc = $this->extractShortLocation(
            $data['location'] ?? null,
            $data['service_area'] ?? null,
            $data['address'] ?? null
        );
        $price = isset($data['price']) && is_numeric($data['price']) && (float) $data['price'] > 0
            ? 'Rp ' . number_format((float) $data['price'], 0, ',', '.')
            : '';

        $metaBits = [];
        if ($shortLoc !== '' && stripos($plainDesc, $shortLoc) === false) {
            $metaBits[] = 'Lokasi ' . $shortLoc;
        }
        if ($price !== '' && stripos($plainDesc, $price) === false) {
            $metaBits[] = 'Harga ' . $price;
        }

        $cta = 'Cek detail & hubungi penjual di Wismaindo.';
        $prefix = !empty($metaBits) ? implode(', ', $metaBits) . '. ' : '';

        $body = $plainDesc !== '' ? $plainDesc : $title;
        if ($body === '') {
            return $this->truncateWords($prefix . $cta, $maxLength);
        }

        // Compose smoothly: opening description + price/location info + CTA when room permits
        $ctaTail = ' ' . $cta;
        if ($prefix !== '' && mb_strlen($prefix . $body) <= ($maxLength - mb_strlen($ctaTail))) {
            return trim($prefix . rtrim($body, '. ') . '.' . $ctaTail);
        }

        $targetBodyLen = $maxLength - mb_strlen($prefix) - mb_strlen($ctaTail);
        if ($targetBodyLen >= 55) {
            $trimmedBody = $this->truncateWords($body, $targetBodyLen);
            $combined = trim($prefix . rtrim($trimmedBody, '. ') . '.' . $ctaTail);
            if (mb_strlen($combined) <= $maxLength) {
                return $combined;
            }
        }

        // Fallback: prefix + truncated body cleanly up to 160 chars
        $full = trim($prefix . $body);
        if (mb_strlen($full) <= $maxLength) {
            return $full;
        }

        $slice = mb_substr($full, 0, $maxLength);
        if (preg_match('/^(.{125,160}?[.!?])(?:\s|$)/u', $slice, $m)) {
            return trim($m[1]);
        }

        return $this->truncateWords($full, $maxLength);
    }

    /**
     * Extract 6–10 relevant comma-separated keyword phrases for Properti, Barang, or Jasa.
     */
    public function generateMetaKeywords(array $data, ?string $categoryName = null, int $maxCount = 10): string
    {
        $title = trim((string) ($data['title'] ?? ''));
        $description = (string) ($data['description'] ?? '');
        $type = $this->normalizeType($data['type'] ?? $data['category'] ?? 'property');
        $transaction = strtolower(trim((string) ($data['transaction_type'] ?? '')));
        $shortLoc = $this->extractShortLocation(
            $data['location'] ?? null,
            $data['service_area'] ?? null,
            $data['address'] ?? null
        );

        $phrases = [];
        $seen = [];

        $add = function (?string $raw) use (&$phrases, &$seen, $maxCount) {
            if (count($phrases) >= $maxCount || $raw === null) {
                return;
            }
            $clean = html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $clean = str_replace("\xC2\xA0", ' ', $clean);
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
            $phrases[] = $lower;
        };

        // 1. Category + transaction + location combos
        $catClean = trim((string) ($categoryName ?? ''));
        if ($type === 'property') {
            $txWord = ($transaction === 'disewa') ? 'sewa' : 'jual';
            if ($catClean !== '' && $shortLoc !== '') {
                $add("{$txWord} {$catClean} {$shortLoc}");
            }
            if ($catClean !== '') {
                $add("{$txWord} {$catClean}");
            }
            if ($shortLoc !== '') {
                $add("properti {$shortLoc}");
            }
        } elseif ($type === 'goods') {
            if ($catClean !== '' && $shortLoc !== '') {
                $add("jual {$catClean} {$shortLoc}");
            }
            if ($catClean !== '') {
                $add("jual {$catClean}");
            }
            if (!empty($data['brand'])) {
                $add('jual ' . $data['brand']);
            }
        } else {
            if ($catClean !== '' && $shortLoc !== '') {
                $add("{$catClean} {$shortLoc}");
            }
            if ($catClean !== '') {
                $add($catClean);
            }
            if ($shortLoc !== '') {
                $add("jasa {$shortLoc}");
            }
        }

        // 2. Clean title segment(s)
        foreach (preg_split('/\s*[:|\-–—,]\s*/u', $title) as $tp) {
            $add($tp);
        }

        // 3. Bold/heading highlights from description
        if (preg_match_all('/<(?:h[23]|strong|b)\b[^>]*>(.*?)<\/(?:h[23]|strong|b)>/is', $description, $matches)) {
            foreach ($matches[1] as $m) {
                $add($m);
                if (count($phrases) >= $maxCount - 2) {
                    break;
                }
            }
        }

        // 4. Category anchor SEO keywords for Wismaindo
        if ($type === 'property') {
            $add('iklan properti gratis');
            $add('pasang iklan properti gratis');
            $add('iklan properti indonesia');
        } elseif ($type === 'goods') {
            $add('pasang iklan jual barang');
            $add('pasang iklan jual beli');
            $add('situs pasang iklan gratis');
        } else {
            $add('pasang iklan jasa');
            $add('pasang iklan layanan');
            $add('situs pasang iklan gratis');
        }

        // 5. Frequent meaningful words from description if fewer than 6 phrases
        if (count($phrases) < 6) {
            $plain = mb_strtolower(strip_tags($title . ' ' . $description));
            $plain = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $plain);
            $tokens = array_values(array_filter(explode(' ', $plain), function ($w) {
                return mb_strlen($w) >= 4 && !is_numeric($w) && !in_array($w, self::$stopWords, true);
            }));
            $freq = array_count_values($tokens);
            arsort($freq);
            foreach (array_keys($freq) as $word) {
                $add($word);
                if (count($phrases) >= 8) {
                    break;
                }
            }
        }

        return implode(', ', array_slice($phrases, 0, $maxCount));
    }

    /**
     * Automatically fill missing seo_title, meta_description, or meta_keywords before saving a listing.
     */
    public function fillMissingSeoFields(array $data, ?string $categoryName = null): array
    {
        if (trim((string) ($data['seo_title'] ?? '')) === '') {
            $data['seo_title'] = $this->generateSeoTitle($data);
        }

        if (trim((string) ($data['meta_description'] ?? '')) === '') {
            $data['meta_description'] = $this->generateMetaDescription($data);
        }

        if (trim((string) ($data['meta_keywords'] ?? '')) === '') {
            $data['meta_keywords'] = $this->generateMetaKeywords($data, $categoryName);
        }

        return $data;
    }
}
