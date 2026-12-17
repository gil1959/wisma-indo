<?php

namespace App\Observers;

use App\Models\Listing;
use App\Services\GoogleIndexingService;

class ListingObserver
{
    protected const ACTIVE_STATUSES = ['tersedia', 'active', 'published', 'approved'];

    public function created(Listing $listing): void
    {
        if ($this->isActiveStatus($listing->status) && !empty($listing->slug)) {
            $this->dispatchIndex($this->buildRelativePath($listing), 'URL_UPDATED');
        }
    }

    public function updated(Listing $listing): void
    {
        $wasActive = $this->isActiveStatus($listing->getOriginal('status'));
        $isActive = $this->isActiveStatus($listing->status);

        $oldPath = $this->buildRelativePath(
            $listing,
            $listing->getOriginal('type') ?: $listing->getOriginal('category'),
            $listing->getOriginal('slug')
        );
        $newPath = $this->buildRelativePath($listing);

        // Newly published / approved
        if (!$wasActive && $isActive && !empty($listing->slug)) {
            $this->dispatchIndex($newPath, 'URL_UPDATED');
            return;
        }

        // Deactivated / sold / rented / rejected
        if ($wasActive && !$isActive && !empty($listing->getOriginal('slug'))) {
            $this->dispatchIndex($oldPath, 'URL_DELETED');
            return;
        }

        // Still active, URL path (slug or category/type) changed
        if ($isActive && $oldPath !== $newPath && !empty($listing->slug)) {
            if (!empty($listing->getOriginal('slug'))) {
                $this->dispatchIndex($oldPath, 'URL_DELETED');
            }
            $this->dispatchIndex($newPath, 'URL_UPDATED');
        }
    }

    public function deleted(Listing $listing): void
    {
        if (!empty($listing->slug)) {
            $this->dispatchIndex($this->buildRelativePath($listing), 'URL_DELETED');
        }
    }

    protected function isActiveStatus(?string $status): bool
    {
        return in_array(strtolower(trim((string) $status)), self::ACTIVE_STATUSES, true);
    }

    protected function buildRelativePath(Listing $listing, ?string $overrideType = null, ?string $overrideSlug = null): string
    {
        $type = $overrideType ?? ($listing->type ?: $listing->category);
        $slug = ltrim((string) ($overrideSlug ?? $listing->slug), '/');

        $prefix = match ($type) {
            'property' => 'properti',
            'services' => 'jasa',
            'goods' => 'barang',
            default => 'properti',
        };

        return "/{$prefix}/{$slug}";
    }

    protected function dispatchIndex(string $relativePath, string $actionType): void
    {
        try {
            $service = app(GoogleIndexingService::class);
            $url = $service->buildPublicUrl($relativePath);
            $service->submitSingle($url, $actionType, 'auto:listing');
        } catch (\Throwable $e) {
            // Never interrupt listing save/update/delete flow
        }
    }
}
