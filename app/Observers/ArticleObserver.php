<?php

namespace App\Observers;

use App\Models\Article;
use App\Services\GoogleIndexingService;

class ArticleObserver
{
    public function created(Article $article): void
    {
        if ($this->isPublished($article) && !empty($article->slug)) {
            $this->dispatchIndex($article->slug, 'URL_UPDATED');
        }
    }

    public function updated(Article $article): void
    {
        $wasPublished = (bool) $article->getOriginal('is_published');
        $isPublished = $this->isPublished($article);
        $oldSlug = (string) ($article->getOriginal('slug') ?? '');
        $newSlug = (string) ($article->slug ?? '');

        // Newly published (Draft -> Published)
        if (!$wasPublished && $isPublished && $newSlug !== '') {
            $this->dispatchIndex($newSlug, 'URL_UPDATED');
            return;
        }

        // Unpublished (Published -> Draft)
        if ($wasPublished && !$isPublished && $oldSlug !== '') {
            $this->dispatchIndex($oldSlug, 'URL_DELETED');
            return;
        }

        // Still published, slug changed
        if ($isPublished && $oldSlug !== '' && $newSlug !== '' && $oldSlug !== $newSlug) {
            $this->dispatchIndex($oldSlug, 'URL_DELETED');
            $this->dispatchIndex($newSlug, 'URL_UPDATED');
        }
    }

    public function deleted(Article $article): void
    {
        if ($this->isPublished($article) && !empty($article->slug)) {
            $this->dispatchIndex((string) $article->slug, 'URL_DELETED');
        }
    }

    protected function isPublished(Article $article): bool
    {
        return (bool) $article->is_published;
    }

    protected function dispatchIndex(string $slug, string $actionType): void
    {
        try {
            $service = app(GoogleIndexingService::class);
            $url = $service->buildPublicUrl('/artikel/' . ltrim($slug, '/'));
            $service->submitSingle($url, $actionType, 'auto:article');
        } catch (\Throwable $e) {
            // Never interrupt article save/import/delete flow
        }
    }
}
