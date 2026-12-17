<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Services\ArticleImportService;
use App\Services\ArticleSeoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ArticleController extends Controller
{
    /** @var ArticleSeoService */
    protected $seoService;

    /** @var ArticleImportService */
    protected $importService;

    public function __construct(ArticleSeoService $seoService, ArticleImportService $importService)
    {
        $this->seoService = $seoService;
        $this->importService = $importService;
    }

    public function index()
    {
        $articles = Article::with('category')->latest()->paginate(10);
        return view('admin.articles.index', compact('articles'));
    }

    public function create()
    {
        $categories = ArticleCategory::orderBy('name')->get();
        return view('admin.articles.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:articles',
            'category_id' => 'nullable|exists:article_categories,id',
            'content' => 'required|string',
            'image' => 'nullable|image|max:4096',
            'is_published' => 'nullable|boolean',
            'seo_title' => 'nullable|string|max:255',
            'meta_title' => 'nullable|string|max:255',
            'meta_desc' => 'nullable|string',
            'seo_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'meta_keywords' => 'nullable|string',
            'social_title' => 'nullable|string|max:255',
            'social_desc' => 'nullable|string',
        ]);

        $slugSource = !empty($request->slug) ? $request->slug : $request->title;
        $validated['slug'] = $this->importService->generateUniqueSlug($slugSource);
        $validated['is_published'] = $request->has('is_published');

        $webpService = app(\App\Services\ImageWebpService::class);

        if ($request->hasFile('image')) {
            $validated['image'] = $webpService->storePublicUrl($request->file('image'), 'articles', 1600, 82);
        }

        if ($request->hasFile('seo_image')) {
            $validated['seo_image'] = $webpService->storePublicUrl($request->file('seo_image'), 'articles/seo', 1200, 82);
        }

        $validated['meta_keywords'] = $this->normalizeTagifyKeywords($request->input('meta_keywords'));

        $categoryName = !empty($validated['category_id'])
            ? optional(ArticleCategory::find($validated['category_id']))->name
            : null;

        // Automatic fallback SEO generation when admin leaves SEO fields blank
        $validated = $this->seoService->fillMissingSeoFields($validated, $categoryName);

        Article::create($validated);

        return redirect()->route('admin.articles.index')->with('success', 'Artikel berhasil ditambahkan.');
    }

    public function edit(Article $article)
    {
        $categories = ArticleCategory::orderBy('name')->get();
        return view('admin.articles.edit', compact('article', 'categories'));
    }

    public function update(Request $request, Article $article)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:articles,slug,' . $article->id,
            'category_id' => 'nullable|exists:article_categories,id',
            'content' => 'required|string',
            'image' => 'nullable|image|max:4096',
            'is_published' => 'nullable|boolean',
            'seo_title' => 'nullable|string|max:255',
            'meta_title' => 'nullable|string|max:255',
            'meta_desc' => 'nullable|string',
            'seo_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'meta_keywords' => 'nullable|string',
            'social_title' => 'nullable|string|max:255',
            'social_desc' => 'nullable|string',
        ]);

        $slugSource = !empty($request->slug) ? $request->slug : $request->title;
        $validated['slug'] = $this->importService->generateUniqueSlug($slugSource, $article->id);
        $validated['is_published'] = $request->has('is_published');

        $webpService = app(\App\Services\ImageWebpService::class);

        if ($request->hasFile('image')) {
            if ($article->image) {
                $oldPath = str_replace('/storage/', 'public/', $article->image);
                Storage::delete($oldPath);
            }
            $validated['image'] = $webpService->storePublicUrl($request->file('image'), 'articles', 1600, 82);
        }

        if ($request->hasFile('seo_image')) {
            if ($article->seo_image) {
                $oldSeoPath = str_replace('/storage/', 'public/', $article->seo_image);
                Storage::delete($oldSeoPath);
            }
            $validated['seo_image'] = $webpService->storePublicUrl($request->file('seo_image'), 'articles/seo', 1200, 82);
        }

        $validated['meta_keywords'] = $this->normalizeTagifyKeywords($request->input('meta_keywords'));

        $categoryName = !empty($validated['category_id'])
            ? optional(ArticleCategory::find($validated['category_id']))->name
            : null;

        // Automatic fallback SEO generation when admin leaves SEO fields blank
        $validated = $this->seoService->fillMissingSeoFields($validated, $categoryName);

        $article->update($validated);

        return redirect()->route('admin.articles.index')->with('success', 'Artikel berhasil diupdate.');
    }

    public function destroy(Article $article)
    {
        if ($article->image) {
            $oldPath = str_replace('/storage/', 'public/', $article->image);
            Storage::delete($oldPath);
        }
        if ($article->seo_image) {
            $oldSeoPath = str_replace('/storage/', 'public/', $article->seo_image);
            Storage::delete($oldSeoPath);
        }
        $article->delete();
        return back()->with('success', 'Artikel berhasil dihapus.');
    }

    /**
     * Show Bulk Article Import (.md / .html / Paste) page.
     */
    public function importForm()
    {
        $categories = ArticleCategory::orderBy('name')->get();
        return view('admin.articles.import', compact('categories'));
    }

    /**
     * Process batch import of up to 50 Markdown/HTML files or pasted article content.
     */
    public function importProcess(Request $request)
    {
        @set_time_limit(300);
        @ini_set('memory_limit', '512M');

        $request->validate([
            'files' => 'nullable|array|max:50',
            'files.*' => 'file|max:10240',
            'format' => 'required|in:auto,markdown,html',
            'is_published' => 'required|in:0,1',
            'category_id' => 'nullable|exists:article_categories,id',
            'focus_keyword' => 'nullable|string|max:255',
            'pasted_content' => 'nullable|string',
            'download_images' => 'nullable|boolean',
        ]);

        $uploadedFiles = $request->file('files', []);
        $pastedContent = trim((string) $request->input('pasted_content', ''));

        if (empty($uploadedFiles) && $pastedContent === '') {
            return back()
                ->withInput()
                ->with('error', 'Silakan unggah minimal 1 file (.md/.html) atau tempelkan konten artikel di kolom Paste.');
        }

        $baseOptions = [
            'format' => $request->input('format', 'auto'),
            'is_published' => $request->input('is_published') == '1',
            'category_id' => $request->input('category_id'),
            'focus_keyword' => $request->input('focus_keyword'),
            'download_images' => $request->boolean('download_images'),
        ];

        $imported = [];
        $failed = [];

        // Process uploaded files (up to 50 in one batch)
        foreach ($uploadedFiles as $file) {
            $origName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension());
            if (!in_array($ext, ['html', 'htm', 'md', 'markdown', 'txt'], true)) {
                $failed[] = "{$origName}: Format file tidak didukung (.{$ext}).";
                continue;
            }

            try {
                $raw = file_get_contents($file->getRealPath());
                $article = $this->importService->importSingle($raw, array_merge($baseOptions, [
                    'filename' => $origName,
                ]));
                $imported[] = [
                    'id' => $article->id,
                    'title' => $article->title,
                    'slug' => $article->slug,
                    'is_published' => $article->is_published,
                    'source' => $origName,
                ];
            } catch (\Throwable $e) {
                $failed[] = "{$origName}: " . $e->getMessage();
            }
        }

        // Process pasted content if provided
        if ($pastedContent !== '') {
            try {
                $article = $this->importService->importSingle($pastedContent, array_merge($baseOptions, [
                    'filename' => null,
                ]));
                $imported[] = [
                    'id' => $article->id,
                    'title' => $article->title,
                    'slug' => $article->slug,
                    'is_published' => $article->is_published,
                    'source' => 'Paste Konten',
                ];
            } catch (\Throwable $e) {
                $failed[] = 'Paste Konten: ' . $e->getMessage();
            }
        }

        $countImported = count($imported);
        $countFailed = count($failed);

        if ($countImported === 0) {
            return back()
                ->withInput()
                ->with('error', 'Gagal mengimpor artikel. ' . implode(' | ', $failed));
        }

        $summaryMsg = "Berhasil mengimpor {$countImported} artikel" . ($countFailed > 0 ? " ({$countFailed} gagal)." : '!');

        return redirect()
            ->route('admin.articles.import')
            ->with('success', $summaryMsg)
            ->with('import_results', $imported)
            ->with('import_errors', $failed);
    }

    /**
     * Local image upload endpoint exclusively for the upgraded Article Rich Text Editor.
     */
    public function uploadImage(Request $request)
    {
        $request->validate([
            'file' => 'required|image|mimes:jpeg,png,jpg,gif,webp,bmp|max:5120',
        ]);

        $location = app(\App\Services\ImageWebpService::class)->storePublicUrl(
            $request->file('file'),
            'articles/editor/' . date('Y/m'),
            1600,
            82
        );

        return response()->json([
            'location' => $location,
        ]);
    }

    /**
     * Normalize Tagify JSON string or comma-separated keywords into clean comma-separated text.
     */
    protected function normalizeTagifyKeywords(?string $raw): string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return '';
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $vals = array_filter(array_map('trim', array_column($decoded, 'value')));
            return implode(', ', $vals);
        }

        return $raw;
    }
}
