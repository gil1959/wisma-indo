<?php

namespace App\Services;

class HtmlSanitizer
{
    /**
     * Sanitize user-submitted rich HTML (e.g. listing description) to prevent XSS
     * while preserving safe formatting tags (<p>, <br>, <ul>, <ol>, <li>, <strong>, <em>, <h2>-<h4>, <a>, etc.).
     * Admin-managed ad slots are NOT passed through this sanitizer.
     */
    public static function sanitizeUserHtml(?string $html): string
    {
        $html = (string) ($html ?? '');
        if (trim($html) === '') {
            return '';
        }

        // 1. Remove dangerous executable / embedded element blocks completely
        $html = preg_replace('/<(script|style|iframe|object|embed|applet|form|input|button|select|textarea|meta|link|base|svg|math)\b[^>]*>.*?<\/\1>/is', '', $html);
        $html = preg_replace('/<(?:script|style|iframe|object|embed|applet|form|input|button|meta|link|base)\b[^>]*\/?>/is', '', $html);

        // 2. Strip inline JavaScript event handlers (onclick, onerror, onload, onmouseover, etc.)
        $html = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/is', '', $html);

        // 3. Neutralize javascript:, vbscript:, and data:text/html URIs in href/src/action attributes
        $html = preg_replace_callback('/\b(href|src|action|xlink:href)\s*=\s*(["\'])(.*?)\2/is', function ($m) {
            $attr = $m[1];
            $quote = $m[2];
            $val = trim(html_entity_decode($m[3], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $normalized = preg_replace('/[\x00-\x20]+/', '', strtolower($val));
            if (preg_match('/^(?:javascript|vbscript|livescript|mocha):|^data:text\/html/i', $normalized)) {
                return $attr . '=' . $quote . '#' . $quote;
            }
            return $m[0];
        }, $html);

        // 4. Neutralize unquoted javascript: URIs
        $html = preg_replace('/\b(href|src|action)\s*=\s*(?:javascript|vbscript):[^\s>]+/i', '$1="#"', $html);

        // 5. Strip CSS expression() / url(javascript:...) inside style attributes
        $html = preg_replace_callback('/\bstyle\s*=\s*(["\'])(.*?)\1/is', function ($m) {
            $css = $m[2];
            if (preg_match('/expression\s*\(|javascript\s*:|vbscript\s*:|behavior\s*:/i', $css)) {
                return '';
            }
            return $m[0];
        }, $html);

        return $html;
    }
}
