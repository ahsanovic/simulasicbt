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

        // HTMLPurifier drops every data: URI except png/jpeg/gif and removes an <img>
        // that loses its src, so embedded (figural) images vanish. Park the vetted
        // data:image URIs behind tokens, purify, then put them back on <img> only.
        [$html, $images, $nonce] = $this->parkEmbeddedImages($html);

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

        $html = $this->restoreEmbeddedImages($html, $images, $nonce);

        return $this->normalizeStorageUrls($html);
    }

    /** Only raster image types: data:image/svg+xml and data:text/html can carry script. */
    private const EMBEDDED_IMAGE = '#^data:image/(?:png|jpe?g|gif|webp);base64,[A-Za-z0-9+/]++={0,2}$#i';

    /**
     * @return array{0: string, 1: array<int, string>, 2: string}
     */
    private function parkEmbeddedImages(string $html): array
    {
        $images = [];
        $nonce = bin2hex(random_bytes(8));

        $parked = preg_replace_callback(
            '#<img\b[^>]*+>#i',
            function (array $tag) use (&$images, $nonce): string {
                return preg_replace_callback(
                    '#\bsrc\s*=\s*(["\'])(data:[^"\']*+)\1#i',
                    function (array $src) use (&$images, $nonce): string {
                        $uri = preg_replace('/\s+/', '', $src[2]) ?? '';

                        if (! preg_match(self::EMBEDDED_IMAGE, $uri)) {
                            return $src[0]; // left as is: Purify strips it
                        }

                        $images[] = $uri;

                        return 'src="embedded-'.$nonce.'-'.(count($images) - 1).'"';
                    },
                    $tag[0]
                ) ?? $tag[0];
            },
            $html
        );

        // On a failed regex the HTML goes to Purify unparked, which strips every data: URI (safe).
        return [$parked ?? $html, $images, $nonce];
    }

    /** @param  array<int, string>  $images */
    private function restoreEmbeddedImages(string $html, array $images, string $nonce): string
    {
        if ($images === []) {
            return $html;
        }

        $html = preg_replace_callback(
            '#\bsrc="embedded-'.$nonce.'-(\d+)"#',
            fn (array $m): string => isset($images[(int) $m[1]]) ? 'src="'.$images[(int) $m[1]].'"' : $m[0],
            $html
        ) ?? $html;

        // Purify fills a missing alt with the file name of the src, i.e. the token.
        return preg_replace('#\balt="embedded-'.$nonce.'-\d+"#', 'alt=""', $html) ?? $html;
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
