<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticleCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SeoArticlesSeeder extends Seeder
{
    /**
     * Seed 20 high-scoring on-page SEO pillar articles (Published) into `articles` table.
     *
     * Run via: php artisan db:seed --class=SeoArticlesSeeder
     *
     * @return void
     */
    public function run()
    {
        $jsonPath = database_path('seeders/data/seo_articles_2026.json');
        if (!file_exists($jsonPath)) {
            $this->command?->error("Dataset tidak ditemukan di: {$jsonPath}");
            return;
        }

        $articles = json_decode(file_get_contents($jsonPath), true);
        if (!is_array($articles) || count($articles) === 0) {
            $this->command?->error('Format dataset JSON tidak valid atau kosong.');
            return;
        }

        // 1. Ensure target article categories exist
        $categoryNames = ['Properti', 'Panduan', 'Jual Beli', 'Jasa'];
        $categoryMap = [];
        foreach ($categoryNames as $catName) {
            $cat = ArticleCategory::firstOrCreate(
                ['slug' => Str::slug($catName)],
                ['name' => $catName]
            );
            $categoryMap[$catName] = $cat->id;
        }

        $baseUrl = 'https://wismaindo.com';
        $nowIso = now()->tz('Asia/Jakarta')->toAtomString();
        $seededUrls = [];

        foreach ($articles as $idx => $item) {
            $catName = $item['category'] ?? 'Properti';
            if (!isset($categoryMap[$catName])) {
                $cat = ArticleCategory::firstOrCreate(
                    ['slug' => Str::slug($catName)],
                    ['name' => $catName]
                );
                $categoryMap[$catName] = $cat->id;
            }

            $slug = $item['slug'];
            $articleUrl = $baseUrl . '/artikel/' . $slug;
            $imagePath = $item['image'];
            $imageFullUrl = $baseUrl . $imagePath;

            // Wrap bare <table> in responsive horizontal scroll container if not already wrapped
            $htmlContent = (string) $item['content'];
            $htmlContent = preg_replace_callback('/(<div[^>]*overflow-x-auto[^>]*>.*?<\/div>)|(<table\b[^>]*>.*?<\/table>)/is', function ($m) {
                if (!empty($m[1])) {
                    return $m[1];
                }
                return '<div class="overflow-x-auto my-6 rounded-xl border border-slate-200">' . $m[2] . '</div>';
            }, $htmlContent);

            // Strip any existing JSON-LD before appending fresh validated Article + FAQPage Schema
            $htmlContent = preg_replace('/<script\b[^>]*type=["\']application\/ld\+json["\'][^>]*>.*?<\/script>/is', '', $htmlContent);
            $htmlContent = trim($htmlContent);

            $faqEntities = [];
            foreach (($item['faqs'] ?? []) as $faq) {
                $q = trim((string) ($faq['question'] ?? ''));
                $a = trim((string) ($faq['answer'] ?? ''));
                if ($q !== '' && $a !== '') {
                    $faqEntities[] = [
                        '@type' => 'Question',
                        'name' => $q,
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => $a,
                        ],
                    ];
                }
            }

            $graph = [
                [
                    '@type' => 'Article',
                    '@id' => $articleUrl . '#article',
                    'headline' => $item['title'],
                    'description' => $item['meta_desc'],
                    'image' => [$imageFullUrl],
                    'inLanguage' => 'id-ID',
                    'keywords' => $item['meta_keywords'],
                    'datePublished' => $nowIso,
                    'dateModified' => $nowIso,
                    'mainEntityOfPage' => [
                        '@type' => 'WebPage',
                        '@id' => $articleUrl,
                    ],
                    'author' => [
                        '@type' => 'Organization',
                        'name' => 'Tim Editorial Wismaindo',
                        'url' => $baseUrl,
                    ],
                    'publisher' => [
                        '@type' => 'Organization',
                        'name' => 'Wismaindo',
                        'url' => $baseUrl,
                        'logo' => [
                            '@type' => 'ImageObject',
                            'url' => $baseUrl . '/images/logo.png',
                        ],
                    ],
                ],
            ];

            if (!empty($faqEntities)) {
                $graph[] = [
                    '@type' => 'FAQPage',
                    '@id' => $articleUrl . '#faq',
                    'mainEntity' => $faqEntities,
                ];
            }

            $schemaScript = '<script type="application/ld+json">'
                . json_encode([
                    '@context' => 'https://schema.org',
                    '@graph' => $graph,
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
                . '</script>';

            $finalContent = $htmlContent . "\n" . $schemaScript;

            Article::updateOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $categoryMap[$catName],
                    'title' => $item['title'],
                    'seo_title' => $item['seo_title'],
                    'meta_title' => $item['seo_title'],
                    'meta_desc' => $item['meta_desc'],
                    'meta_keywords' => $item['meta_keywords'],
                    'social_title' => $item['social_title'] ?: $item['seo_title'],
                    'social_desc' => $item['social_desc'] ?: $item['meta_desc'],
                    'image' => $imagePath,
                    'seo_image' => $imagePath,
                    'content' => $finalContent,
                    'is_published' => true,
                ]
            );

            $seededUrls[] = $articleUrl;
            $num = $idx + 1;
            $this->command?->info("[{$num}/" . count($articles) . "] Seeded: {$item['title']} ({$slug})");
        }

        // Export ready-to-import URL list for Admin General Settings -> SUBMIT Url (Google Indexing API)
        Storage::disk('public')->put('seo_20_article_urls.txt', implode("\n", $seededUrls) . "\n");
        $this->command?->info('Daftar 20 URL siap submit disimpan ke: storage/app/public/seo_20_article_urls.txt');
    }
}
