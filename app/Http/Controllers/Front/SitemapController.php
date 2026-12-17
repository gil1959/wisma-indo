<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Listing;
use App\Models\Page;
use App\Models\User;

class SitemapController extends Controller
{
    public function index()
    {
        $now = now()->tz('Asia/Jakarta')->toAtomString();

        // 1. Core SEO & Static URLs with tailored priority & changefreq
        $staticUrls = [
            ['loc' => route('home'), 'lastmod' => $now, 'changefreq' => 'daily', 'priority' => '1.0'],
            ['loc' => route('dijual'), 'lastmod' => $now, 'changefreq' => 'daily', 'priority' => '0.9'],
            ['loc' => route('disewakan'), 'lastmod' => $now, 'changefreq' => 'daily', 'priority' => '0.9'],
            ['loc' => route('properti'), 'lastmod' => $now, 'changefreq' => 'daily', 'priority' => '0.9'],
            ['loc' => route('barangjasa'), 'lastmod' => $now, 'changefreq' => 'daily', 'priority' => '0.9'],
            ['loc' => route('simulasi'), 'lastmod' => $now, 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['loc' => route('simulasi.kemampuan'), 'lastmod' => $now, 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['loc' => route('articles'), 'lastmod' => $now, 'changefreq' => 'daily', 'priority' => '0.8'],
            ['loc' => route('cobroke'), 'lastmod' => $now, 'changefreq' => 'weekly', 'priority' => '0.6'],
            ['loc' => route('partner.register'), 'lastmod' => $now, 'changefreq' => 'monthly', 'priority' => '0.6'],
            ['loc' => route('quran'), 'lastmod' => $now, 'changefreq' => 'monthly', 'priority' => '0.5'],
            ['loc' => route('contact'), 'lastmod' => $now, 'changefreq' => 'monthly', 'priority' => '0.5'],
            ['loc' => route('privacy'), 'lastmod' => $now, 'changefreq' => 'monthly', 'priority' => '0.4'],
            ['loc' => route('terms'), 'lastmod' => $now, 'changefreq' => 'monthly', 'priority' => '0.4'],
        ];

        // 2. Active Listings (Properti, Barang, Jasa)
        $listings = Listing::whereIn('status', ['tersedia', 'active', 'published', 'approved'])
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->latest('updated_at')
            ->get();

        // 3. Partner Profiles
        $partners = User::role('partner')
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->latest('updated_at')
            ->get();

        // 4. Published Articles
        $articles = Article::where('is_published', true)
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->latest('updated_at')
            ->get();

        // 5. Active CMS Pages
        $pages = Page::where('is_active', true)
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->latest('updated_at')
            ->get();

        return response()
            ->view('front.sitemap', compact('staticUrls', 'listings', 'partners', 'articles', 'pages'))
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'no-cache, must-revalidate');
    }
}
