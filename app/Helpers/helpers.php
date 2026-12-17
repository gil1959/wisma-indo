<?php

use App\Helpers\AdSlotHelper;

if (!function_exists('renderDescriptionWithAds')) {
    /**
     * Render listing description HTML/text with middle (after 2nd paragraph)
     * and bottom (after last paragraph) ad slots injected automatically.
     *
     * @param  string|null  $description
     * @param  string|null  $middleAd
     * @param  string|null  $bottomAd
     * @return string
     */
    function renderDescriptionWithAds(?string $description, ?string $middleAd = null, ?string $bottomAd = null): string
    {
        return AdSlotHelper::renderDescriptionWithAds($description, $middleAd, $bottomAd);
    }
}

if (!function_exists('renderArticleWithAds')) {
    /**
     * Render article content HTML/text with 3 proportionally distributed in-article ad slots:
     * - Slot 1: after 2nd paragraph (if >= 3 paragraphs)
     * - Slot 2: around midpoint (floor($total / 2), min after 4th paragraph)
     * - Slot 3: right after the last paragraph of article content
     *
     * @param  string|null  $content
     * @param  string|null  $slot1
     * @param  string|null  $slot2
     * @param  string|null  $slot3
     * @return string
     */
    function renderArticleWithAds(
        ?string $content,
        ?string $slot1 = null,
        ?string $slot2 = null,
        ?string $slot3 = null
    ): string {
        return AdSlotHelper::renderArticleWithAds($content, $slot1, $slot2, $slot3);
    }
}

if (!function_exists('convertYoutubeLinksToEmbed')) {
    /**
     * Convert standalone YouTube URLs in HTML/Markdown output into responsive 16:9 iframe embeds.
     *
     * @param  string|null  $html
     * @return string
     */
    function convertYoutubeLinksToEmbed(?string $html): string
    {
        return AdSlotHelper::convertYoutubeLinksToEmbed($html);
    }
}
