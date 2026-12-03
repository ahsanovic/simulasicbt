<?php

namespace Tests\Unit;

use App\Services\HtmlSanitizer;
use Tests\TestCase;

class HtmlSanitizerTableTest extends TestCase
{
    public function test_keeps_table_structure_from_the_editor(): void
    {
        $html = '<table style="width: 100%" class="ql-table-better"><colgroup><col width="120"></colgroup><tbody>'
            .'<tr><td data-row="row-1" colspan="2" style="border: 1px solid #000; text-align: center">'
            .'<p class="ql-table-block" data-cell="c1">Judul</p></td></tr>'
            .'<tr><td rowspan="1"><p>A</p></td><td><p>B</p></td></tr></tbody></table>';

        $clean = app(HtmlSanitizer::class)->sanitize($html);

        $this->assertStringContainsString('<table', $clean);
        $this->assertStringContainsString('colspan="2"', $clean);
        $this->assertStringContainsString('border:1px solid #000', $clean);
        $this->assertStringContainsString('<td rowspan="1">', $clean);
        $this->assertStringNotContainsString('data-row', $clean);
    }

    public function test_still_strips_scripts_handlers_and_dangerous_css(): void
    {
        $clean = app(HtmlSanitizer::class)->sanitize(
            '<table onclick="x()"><tbody><tr><td style="position: fixed; width: 50%"><script>alert(1)</script>Isi</td></tr></tbody></table>'
            .'<p><img src="/storage/a.png" onerror="x()"></p>'
        );

        $this->assertStringNotContainsString('script', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('position', $clean);
        $this->assertStringContainsString('width:50%', $clean);
    }

    public function test_keeps_the_formatting_it_always_allowed(): void
    {
        $clean = app(HtmlSanitizer::class)->sanitize('<h2>Judul</h2><p><strong>b</strong> <em>i</em></p><ul><li>x</li></ul><blockquote>q</blockquote>');

        $this->assertSame('<h2>Judul</h2><p><strong>b</strong> <em>i</em></p><ul><li>x</li></ul><blockquote>q</blockquote>', $clean);
    }
}
