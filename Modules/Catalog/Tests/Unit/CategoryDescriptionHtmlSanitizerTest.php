<?php

namespace Modules\Catalog\Tests\Unit;

use Modules\Catalog\App\Services\CategoryDescriptionHtmlSanitizer;
use PHPUnit\Framework\TestCase;

class CategoryDescriptionHtmlSanitizerTest extends TestCase
{
    public function test_empty_and_non_string_return_empty(): void
    {
        $this->assertSame('', CategoryDescriptionHtmlSanitizer::sanitize(''));
        $this->assertSame('', CategoryDescriptionHtmlSanitizer::sanitize('   '));
        $this->assertSame('', CategoryDescriptionHtmlSanitizer::sanitize(null));
    }

    public function test_preserves_simple_paragraph(): void
    {
        $in = '<p>Above</p>';
        $out = CategoryDescriptionHtmlSanitizer::sanitize($in);
        $this->assertStringContainsString('Above', $out);
        $this->assertStringContainsString('<p>', $out);
    }

    public function test_removes_empty_paragraphs(): void
    {
        $in = '<p></p><p>Hello</p><p><br></p><p> &nbsp; </p>';
        $out = CategoryDescriptionHtmlSanitizer::sanitize($in);
        $this->assertStringContainsString('Hello', $out);
        $this->assertStringNotContainsString('></p><p></p>', $out);
        $this->assertSame(1, substr_count(strtolower($out), '<p>'));
    }

    public function test_keeps_paragraph_with_image(): void
    {
        $in = '<p><img src="/x.png" alt=""></p>';
        $out = CategoryDescriptionHtmlSanitizer::sanitize($in);
        $this->assertStringContainsString('img', $out);
    }

    public function test_preserves_utf8_text(): void
    {
        $in = '<p>Ћирилица и čćž š</p>';
        $out = CategoryDescriptionHtmlSanitizer::sanitize($in);
        $this->assertStringContainsString('Ћирилица', $out);
    }
}
