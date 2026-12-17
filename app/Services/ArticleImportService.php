<?php

namespace App\Services;

use App\Helpers\AdSlotHelper;
use App\Models\Article;
use App\Models\ArticleCategory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Autolink\AutolinkExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Strikethrough\StrikethroughExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\Extension\TaskList\TaskListExtension;
use League\CommonMark\MarkdownConverter;

class ArticleImportService
{
    /** @var ArticleSeoService */
    protected $seoService;

    /** @var MarkdownConverter */
    protected $markdownConverter;

    public function __construct(ArticleSeoService $seoService)
    {
        $this->seoService = $seoService;

        // Enable all GFM features (Tables, Autolinks, Strikethrough, TaskLists)
        // WITHOUT DisallowedRawHtmlExtension so YouTube <iframe> embeds & JSON-LD survive intact
        $environment = new Environment([
            'html_input' => 'allow',
            'allow_unsafe_links' => false,
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new AutolinkExtension());
        $environment->addExtension(new StrikethroughExtension());
        $environment->addExtension(new TableExtension());
        $environment->addExtension(new TaskListExtension());

        $this->markdownConverter = new MarkdownConverter($environment);
    }

    /**
     * Import a single article from raw Markdown/HTML content.
     *
     * @param  array{format?:string,is_published?:bool,category_id?:int|null,focus_keyword?:string|null,download_images?:bool,filename?:string|null}  $options
     */
    public function importSingle(string $rawContent, array $options = []): Article
    {
        $rawContent = $this->stripUtf8Bom($rawContent);
        if (trim($rawContent) === '') {
            throw new \InvalidArgumentException('Konten artikel kosong.');
        }

        $requestedFormat = $options['format'] ?? 'auto';
        $filename = $options['filename'] ?? null;
        $isPublished = (bool) ($options['is_published'] ?? true);
        $categoryId = !empty($options['category_id']) ? (int) $options['category_id'] : null;
        $focusKeyword = !empty($options['focus_keyword']) ? trim((string) $options['focus_keyword']) : null;
        $downloadImages = (bool) ($options['download_images'] ?? true);

        // 1. Parse optional YAML Frontmatter (--- ... ---)
        $frontmatter = $this->parseYamlFrontmatter($rawContent);
        $meta = $frontmatter['meta'];
        $body = $frontmatter['body'];

        // 2. Detect format (markdown vs html)
        $format = $this->detectFormat($body, $filename, $requestedFormat);

        // 3. Convert to clean HTML & extract document-level metadata if HTML
        $htmlMeta = [];
        if ($format === 'markdown') {
            $html = $this->convertMarkdownToHtml($body);
        } else {
            $docParts = $this->extractHtmlDocumentParts($body);
            $html = $docParts['body'];
            $htmlMeta = $docParts['meta'];
        }

        // 4. Extract Title (Frontmatter -> H1 -> HTML <title> -> Filename) and remove duplicate H1 from body
        $h1Info = $this->extractAndRemoveFirstH1($html);
        $html = $h1Info['html'];

        $title = trim((string) (
            $meta['title']
            ?? $h1Info['title']
            ?? $htmlMeta['title']
            ?? $this->titleFromFilename($filename)
            ?? 'Artikel Baru ' . now()->format('Y-m-d H:i')
        ));

        // 5. Resolve Category (explicit select > frontmatter category match)
        $categoryName = null;
        if ($categoryId) {
            $cat = ArticleCategory::find($categoryId);
            $categoryName = $cat ? $cat->name : null;
        } elseif (!empty($meta['category'])) {
            $catSlug = Str::slug((string) $meta['category']);
            $cat = ArticleCategory::whereRaw('LOWER(name) = ?', [mb_strtolower(trim((string) $meta['category']))])
                ->orWhere('slug', $catSlug)
                ->first();
            if ($cat) {
                $categoryId = $cat->id;
                $categoryName = $cat->name;
            } else {
                $categoryName = trim((string) $meta['category']);
            }
        }

        // 6. Process external images, base64 images, and responsive YouTube iframes
        $mediaResult = $this->processMediaAndImages($html, $downloadImages);
        $html = $mediaResult['html'];
        $coverImage = $mediaResult['first_image'];

        // Check frontmatter image or og:image if explicitly provided
        $explicitImage = $meta['image'] ?? $meta['cover_image'] ?? $meta['featured_image'] ?? ($htmlMeta['og_image'] ?? null);
        if (!empty($explicitImage)) {
            if ($downloadImages && preg_match('/^https?:\/\//i', (string) $explicitImage)) {
                $savedExplicit = $this->downloadExternalImage((string) $explicitImage);
                if ($savedExplicit) {
                    $coverImage = $savedExplicit;
                }
            } elseif ($downloadImages && preg_match('/^data:image\//i', (string) $explicitImage)) {
                $savedExplicit = $this->saveBase64Image((string) $explicitImage);
                if ($savedExplicit) {
                    $coverImage = $savedExplicit;
                }
            } elseif (str_starts_with((string) $explicitImage, '/storage/') || str_starts_with((string) $explicitImage, 'storage/')) {
                $coverImage = '/' . ltrim((string) $explicitImage, '/');
            }
        }

        // 7. Build unique slug
        $slugSource = !empty($meta['slug']) ? (string) $meta['slug'] : $title;
        $slug = $this->generateUniqueSlug($slugSource);

        // 8. Focus keyword resolution (form input > frontmatter focus_keyword/keyword)
        $effectiveFocusKeyword = $focusKeyword ?: ($meta['focus_keyword'] ?? $meta['keyword'] ?? null);

        // 9. Combine metadata & apply automatic SEO fallbacks
        $rawMetaKeywords = $meta['keywords'] ?? $meta['meta_keywords'] ?? $meta['tags'] ?? ($htmlMeta['keywords'] ?? '');
        if (is_array($rawMetaKeywords)) {
            $rawMetaKeywords = implode(', ', array_filter(array_map('trim', $rawMetaKeywords)));
        }

        $articleData = [
            'title' => Str::limit($title, 191, ''),
            'slug' => $slug,
            'category_id' => $categoryId,
            'content' => trim($html),
            'image' => $coverImage,
            'seo_image' => $coverImage,
            'is_published' => $isPublished,
            'seo_title' => $meta['seo_title'] ?? $meta['meta_title'] ?? '',
            'meta_title' => $meta['meta_title'] ?? $meta['seo_title'] ?? '',
            'meta_desc' => $meta['description'] ?? $meta['meta_description'] ?? $meta['meta_desc'] ?? ($htmlMeta['description'] ?? ''),
            'meta_keywords' => (string) $rawMetaKeywords,
            'social_title' => $meta['social_title'] ?? '',
            'social_desc' => $meta['social_desc'] ?? '',
        ];

        $articleData = $this->seoService->fillMissingSeoFields($articleData, $categoryName, $effectiveFocusKeyword);

        return Article::create($articleData);
    }

    /**
     * Parse YAML frontmatter block at the top of a Markdown file.
     *
     * @return array{meta:array<string,mixed>,body:string}
     */
    public function parseYamlFrontmatter(string $content): array
    {
        $meta = [];
        $body = $content;

        if (preg_match('/\A---\r?\n(.*?)\r?\n---(?:\r?\n|\z)/s', $content, $matches)) {
            $yamlBlock = $matches[1];
            $body = substr($content, strlen($matches[0]));

            $lines = preg_split('/\r?\n/', $yamlBlock);
            $currentKey = null;

            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                    continue;
                }

                // YAML array item: - value
                if ($currentKey !== null && preg_match('/^-\s+(.*)$/', $trimmed, $listMatch)) {
                    if (!isset($meta[$currentKey]) || !is_array($meta[$currentKey])) {
                        $meta[$currentKey] = [];
                    }
                    $meta[$currentKey][] = $this->unquoteYamlValue($listMatch[1]);
                    continue;
                }

                // Key: value pair
                if (preg_match('/^([A-Za-z0-9_\-]+)\s*:\s*(.*)$/', $trimmed, $kv)) {
                    $key = strtolower(trim($kv[1]));
                    $val = trim($kv[2]);
                    $currentKey = $key;

                    if ($val === '') {
                        $meta[$key] = [];
                    } elseif (preg_match('/^\[(.*)\]$/', $val, $arrMatch)) {
                        $items = array_map(function ($item) {
                            return $this->unquoteYamlValue($item);
                        }, explode(',', $arrMatch[1]));
                        $meta[$key] = array_values(array_filter($items, function ($v) {
                            return $v !== '';
                        }));
                    } else {
                        $meta[$key] = $this->unquoteYamlValue($val);
                    }
                }
            }
        }

        return ['meta' => $meta, 'body' => $body];
    }

    protected function unquoteYamlValue(string $val): string
    {
        $val = trim($val);
        if ((str_starts_with($val, '"') && str_ends_with($val, '"')) ||
            (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
            return substr($val, 1, -1);
        }
        return $val;
    }

    /**
     * Auto-detect whether input is Markdown or HTML.
     */
    public function detectFormat(string $content, ?string $filename, string $requestedFormat = 'auto'): string
    {
        if (in_array($requestedFormat, ['markdown', 'html'], true)) {
            return $requestedFormat;
        }

        if ($filename) {
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            if (in_array($ext, ['md', 'markdown'], true)) {
                return 'markdown';
            }
            if (in_array($ext, ['html', 'htm'], true)) {
                return 'html';
            }
        }

        // Content heuristics
        if (preg_match('/<!DOCTYPE\s+html|<html\b|<body\b|<article\b|<p\b[^>]*>|<h[1-4]\b[^>]*>/i', $content)) {
            return 'html';
        }

        if (preg_match('/^#{1,6}\s+.+/m', $content) || preg_match('/^\s*\|.+\|\s*$/m', $content) || preg_match('/!\[[^\]]*\]\([^)]+\)/', $content)) {
            return 'markdown';
        }

        return 'markdown';
    }

    /**
     * Convert GitHub Flavored Markdown to clean HTML.
     */
    public function convertMarkdownToHtml(string $markdown): string
    {
        return (string) $this->markdownConverter->convert($markdown);
    }

    /**
     * Extract metadata & inner body from a full HTML document (or return HTML fragment directly).
     *
     * @return array{body:string,meta:array<string,string>}
     */
    protected function extractHtmlDocumentParts(string $html): array
    {
        $meta = [];

        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $tm)) {
            $meta['title'] = trim(html_entity_decode(strip_tags($tm[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
        if (preg_match('/<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']*)["\']/is', $html, $dm) ||
            preg_match('/<meta[^>]+content=["\']([^"\']*)["\'][^>]+name=["\']description["\']/is', $html, $dm)) {
            $meta['description'] = trim(html_entity_decode($dm[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
        if (preg_match('/<meta[^>]+name=["\']keywords["\'][^>]+content=["\']([^"\']*)["\']/is', $html, $km) ||
            preg_match('/<meta[^>]+content=["\']([^"\']*)["\'][^>]+name=["\']keywords["\']/is', $html, $km)) {
            $meta['keywords'] = trim(html_entity_decode($km[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
        if (preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']*)["\']/is', $html, $im) ||
            preg_match('/<meta[^>]+content=["\']([^"\']*)["\'][^>]+property=["\']og:image["\']/is', $html, $im)) {
            $meta['og_image'] = trim(html_entity_decode($im[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        $body = $html;
        if (preg_match('/<body[^>]*>(.*?)<\/body>/is', $html, $bm)) {
            $body = $bm[1];
        } else {
            $body = preg_replace('/<head[^>]*>.*?<\/head>/is', '', $body);
            $body = preg_replace('/<\/?(?:!DOCTYPE|html|body)[^>]*>/i', '', $body);
        }

        // Remove inline <style> blocks; preserve <script type="application/ld+json"> while removing arbitrary scripts
        $body = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $body);
        $body = preg_replace_callback('/<script\b([^>]*)>.*?<\/script>/is', function ($m) {
            if (preg_match('/type=["\']application\/ld\+json["\']/i', $m[1])) {
                return $m[0];
            }
            return '';
        }, $body);

        return ['body' => trim($body), 'meta' => $meta];
    }

    /**
     * Extract text of first <h1> and remove it from body so article page doesn't render duplicate H1.
     *
     * @return array{title:?string,html:string}
     */
    protected function extractAndRemoveFirstH1(string $html): array
    {
        $title = null;
        if (preg_match('/<h1\b[^>]*>(.*?)<\/h1>/is', $html, $match, PREG_OFFSET_CAPTURE)) {
            $title = trim(html_entity_decode(strip_tags($match[1][0]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $offset = $match[0][1];
            $length = strlen($match[0][0]);
            $html = substr($html, 0, $offset) . substr($html, $offset + $length);
        }

        return ['title' => ($title !== '' ? $title : null), 'html' => trim($html)];
    }

    /**
     * Process <img> tags (external URLs in src/data-src/srcset & base64 data URIs)
     * and wrap YouTube <iframe> embeds in responsive containers.
     *
     * @return array{html:string,first_image:?string}
     */
    public function processMediaAndImages(string $html, bool $downloadImages = true): array
    {
        $firstImage = null;

        // 1. Process <img> tags
        $html = preg_replace_callback('/<img\b[^>]*>/is', function ($matches) use ($downloadImages, &$firstImage) {
            $tag = $matches[0];

            // Extract candidate source (prefer data-src if src is empty/placeholder/data:image/svg)
            $src = $this->extractHtmlAttr($tag, 'src');
            $dataSrc = $this->extractHtmlAttr($tag, 'data-src') ?: $this->extractHtmlAttr($tag, 'data-lazy-src');
            $srcset = $this->extractHtmlAttr($tag, 'srcset');

            $targetUrl = $src;
            if ((!$targetUrl || str_starts_with($targetUrl, 'data:image/svg') || str_starts_with($targetUrl, 'data:image/gif;base64,R0lGOD')) && $dataSrc) {
                $targetUrl = $dataSrc;
            }
            if (!$targetUrl && $srcset) {
                $firstCandidate = trim(explode(',', $srcset)[0]);
                $targetUrl = trim(preg_split('/\s+/', $firstCandidate)[0] ?? '');
            }

            if (!$targetUrl) {
                return $tag;
            }

            $finalUrl = $targetUrl;

            if ($downloadImages) {
                if (preg_match('/^data:image\/([a-zA-Z0-9+]+);base64,/i', $targetUrl)) {
                    $localPath = $this->saveBase64Image($targetUrl);
                    if ($localPath) {
                        $finalUrl = $localPath;
                    }
                } elseif (preg_match('/^https?:\/\//i', $targetUrl)) {
                    $localPath = $this->downloadExternalImage($targetUrl);
                    if ($localPath) {
                        $finalUrl = $localPath;
                    }
                }
            }

            if ($firstImage === null && $finalUrl && !str_starts_with($finalUrl, 'data:')) {
                $firstImage = $finalUrl;
            }

            // Replace src and clean stale lazy-loading external attributes
            if ($finalUrl !== $src || $dataSrc || $srcset) {
                $tag = preg_replace('/\s+(?:data-src|data-lazy-src|srcset|data-srcset)\s*=\s*(["\']).*?\1/is', '', $tag);
                if (preg_match('/\bsrc\s*=\s*(["\']).*?\1/is', $tag)) {
                    $tag = preg_replace('/\bsrc\s*=\s*(["\']).*?\1/is', 'src="' . htmlspecialchars($finalUrl, ENT_QUOTES, 'UTF-8') . '"', $tag, 1);
                } else {
                    $tag = preg_replace('/<img\b/i', '<img src="' . htmlspecialchars($finalUrl, ENT_QUOTES, 'UTF-8') . '"', $tag, 1);
                }
            }

            return $tag;
        }, $html);

        // 2. Convert standalone YouTube URLs (<p>https://youtube...</p>, <p><a href="...">...</a></p>, shorts, youtu.be) to responsive embeds
        $html = AdSlotHelper::convertYoutubeLinksToEmbed($html);

        // 3. Make existing bare YouTube <iframe> embeds responsive (avoid double wrapping)
        $html = preg_replace_callback('/(<div[^>]*class=["\'][^"\']*(?:video-responsive|youtube-embed-wrapper|aspect-video)[^"\']*["\'][^>]*>.*?<\/div>)|(<iframe\b[^>]*src=["\'][^"\']*(?:youtube\.com|youtu\.be|youtube-nocookie\.com)[^"\']*["\'][^>]*>.*?<\/iframe>)/is', function ($m) {
            if (!empty($m[1])) {
                return $m[1]; // Already wrapped
            }
            $iframe = $m[2];
            $src = $this->extractHtmlAttr($iframe, 'src');
            $videoId = $src ? AdSlotHelper::extractYoutubeVideoId($src) : null;
            if ($videoId !== null) {
                return AdSlotHelper::buildYoutubeEmbedHtml($videoId);
            }

            // Generic responsive fallback if YouTube iframe URL format is non-standard
            $iframe = preg_replace('/\s+(?:width|height)\s*=\s*(["\']).*?\1/i', '', $iframe);
            if (!preg_match('/\bstyle\s*=/i', $iframe)) {
                $iframe = preg_replace('/<iframe\b/i', '<iframe style="position:absolute;top:0;left:0;width:100%;height:100%;border:0;"', $iframe, 1);
            }
            if (!preg_match('/\ballowfullscreen\b/i', $iframe)) {
                $iframe = preg_replace('/<iframe\b/i', '<iframe allowfullscreen', $iframe, 1);
            }

            return '<div class="my-6 w-full overflow-hidden rounded-xl shadow-sm aspect-video youtube-embed-wrapper not-prose" style="position:relative;padding-bottom:56.25%;height:0;overflow:hidden;margin-top:1.5rem;margin-bottom:1.5rem;">' . $iframe . '</div>';
        }, $html);

        return ['html' => $html, 'first_image' => $firstImage];
    }

    protected function extractHtmlAttr(string $tag, string $attr): ?string
    {
        if (preg_match('/\b' . preg_quote($attr, '/') . '\s*=\s*"([^"]*)"/is', $tag, $m)) {
            return html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        if (preg_match('/\b' . preg_quote($attr, '/') . "\s*=\s*'([^']*)'/is", $tag, $m)) {
            return html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        return null;
    }

    /**
     * Decode a base64 image data URI and store it locally under storage/app/public/articles/imported/.
     */
    public function saveBase64Image(string $dataUri): ?string
    {
        if (!preg_match('/^data:image\/(png|jpeg|jpg|gif|webp|bmp);base64,(.+)$/is', $dataUri, $matches)) {
            return null;
        }

        $binary = base64_decode(preg_replace('/\s+/', '', $matches[2]), true);
        if ($binary === false || strlen($binary) === 0 || strlen($binary) > 10 * 1024 * 1024) {
            return null;
        }

        return app(ImageWebpService::class)->storeBinaryAsWebpUrl($binary, 'articles/imported/' . date('Y/m'), 1600, 82);
    }

    /**
     * Download an external image URL, convert to optimized WebP, and store locally under storage/app/public/articles/imported/.
     */
    public function downloadExternalImage(string $url): ?string
    {
        try {
            $response = Http::timeout(12)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; WismaindoImporter/1.0)'])
                ->get($url);

            if (!$response->successful()) {
                return null;
            }

            $binary = $response->body();
            if (empty($binary) || strlen($binary) > 10 * 1024 * 1024) {
                return null;
            }

            return app(ImageWebpService::class)->storeBinaryAsWebpUrl($binary, 'articles/imported/' . date('Y/m'), 1600, 82);
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function guessImageExtension(string $contentType, string $url, string $binary): ?string
    {
        $mimeMap = [
            'image/jpeg' => 'jpg',
            'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];

        foreach ($mimeMap as $mime => $ext) {
            if (str_contains($contentType, $mime)) {
                return $ext;
            }
        }

        // Detect from binary magic bytes via getimagesizefromstring
        $info = @getimagesizefromstring($binary);
        if (is_array($info) && isset($info['mime']) && isset($mimeMap[$info['mime']])) {
            return $mimeMap[$info['mime']];
        }

        // Fallback to URL path extension only if binary looks like image
        $urlExt = strtolower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
        if (in_array($urlExt, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) && is_array($info)) {
            return $urlExt === 'jpeg' ? 'jpg' : $urlExt;
        }

        return null;
    }

    public function generateUniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source);
        if ($base === '') {
            $base = 'artikel-' . Str::lower(Str::random(8));
        }

        $base = Str::limit($base, 175, '');
        $slug = $base;
        $counter = 1;

        while (
            Article::where('slug', $slug)
                ->when($ignoreId, function ($q) use ($ignoreId) {
                    $q->where('id', '!=', $ignoreId);
                })
                ->exists()
        ) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    protected function titleFromFilename(?string $filename): ?string
    {
        if (!$filename) {
            return null;
        }
        $name = pathinfo($filename, PATHINFO_FILENAME);
        $clean = trim(preg_replace('/[\-_]+/', ' ', $name));
        return $clean !== '' ? Str::title($clean) : null;
    }

    protected function stripUtf8Bom(string $text): string
    {
        return preg_replace('/^\xEF\xBB\xBF/', '', $text);
    }
}
