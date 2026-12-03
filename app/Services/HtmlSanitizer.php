<?php

namespace App\Services;

use Stevebauman\Purify\Facades\Purify;

class HtmlSanitizer
{
    public function sanitize(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }

        // Purify::config() is what applies a custom config; extra arguments to
        // Purify::clean() are ignored. This list is the package default (what has
        // always been enforced) plus the table markup the question editor writes.
        $html = Purify::config([
            'HTML.Allowed' => 'h1,h2,h3,h4,h5,h6,b,u,strong,i,em,s,del,a[href|title],ul,ol,li,p[style],br,span,'
                .'img[width|height|alt|src],blockquote,'
                .'table[style|width],colgroup[span],col[width|span|style],thead,tbody,tfoot,'
                .'tr[style],th[colspan|rowspan|style|scope],td[colspan|rowspan|style]',
            'CSS.AllowedProperties' => 'font,font-size,font-weight,font-style,font-family,text-decoration,padding-left,'
                .'color,background-color,text-align,'
                .'width,height,vertical-align,border,border-width,border-style,border-color,border-collapse',
        ])->clean($html);

        return $this->normalizeStorageUrls($html);
    }

    public function resolveForDisplay(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }

        return preg_replace_callback(
            '#\bsrc=(["\'])(?!https?://)((?:/)?storage/[^"\']+)\1#i',
            function (array $matches): string {
                $path = ltrim($matches[2], '/');

                return 'src='.$matches[1].storage_asset($path).$matches[1];
            },
            $html
        ) ?? $html;
    }

    private function normalizeStorageUrls(string $html): string
    {
        $html = preg_replace(
            '#https?://[^/"\'\s]+(?:/[^/"\']*)*/storage/([^"\'\s>]+)#i',
            'storage/$1',
            $html
        ) ?? $html;

        return preg_replace(
            '#(?<=["\'])/storage/([^"\'\s>]+)#i',
            'storage/$1',
            $html
        ) ?? $html;
    }
}
