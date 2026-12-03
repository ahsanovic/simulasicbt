<?php

namespace Tests\Unit;

use App\Services\HtmlSanitizer;
use Tests\TestCase;

class HtmlSanitizerEmbeddedImageTest extends TestCase
{
    private const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    public function test_keeps_embedded_png_images_with_their_attributes(): void
    {
        $long = 'data:image/jpeg;base64,'.str_repeat('QUJD', 20000).'==';
        $html = '<p>Keterangan soal.</p><p><img src="'.self::PNG.'" alt="soal figural" width="40" height="20"></p>'
            .'<p><img src="'.$long.'"></p><p>Gambar yang tepat adalah ...</p>'
            .'<p><img src="data:image/webp;base64,UklGRg=="></p>';

        $clean = app(HtmlSanitizer::class)->sanitize($html);

        $this->assertStringContainsString('src="'.self::PNG.'"', $clean);
        $this->assertStringContainsString('alt="soal figural"', $clean);
        $this->assertStringContainsString('width="40"', $clean);
        $this->assertStringContainsString($long, $clean);
        $this->assertStringContainsString('data:image/webp;base64,UklGRg==', $clean);
        $this->assertStringContainsString('Gambar yang tepat adalah', $clean);
        $this->assertStringNotContainsString('embedded-', $clean);
    }

    public function test_embedded_image_survives_a_second_save(): void
    {
        $sanitizer = app(HtmlSanitizer::class);
        $once = $sanitizer->sanitize('<p><img src="'.self::PNG.'" alt="x"></p>');

        $this->assertSame($once, $sanitizer->sanitize($once));
    }

    public function test_still_strips_dangerous_data_uris_and_scripts(): void
    {
        $clean = app(HtmlSanitizer::class)->sanitize(
            '<script>alert(1)</script><p>ok</p>'
            .'<p><img src="data:text/html;base64,PHNjcmlwdD4="></p>'
            .'<p><img src="data:image/svg+xml;base64,PHN2Zz4="></p>'
            .'<p><img src="data:image/png;base64,AAAA<script>"></p>'
            .'<p><a href="data:image/png;base64,'.substr(self::PNG, 22).'">x</a></p>'
            .'<p><img src="embedded-guess-0"></p>'
        );

        $this->assertStringNotContainsString('script', $clean);
        $this->assertStringNotContainsString('data:text/html', $clean);
        $this->assertStringNotContainsString('svg', $clean);
        $this->assertStringNotContainsString('data:image/png;base64,AAAA', $clean);
        $this->assertStringNotContainsString('href="data:', $clean);
        $this->assertStringContainsString('ok', $clean);
    }
}
