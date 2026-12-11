<?php

namespace Tests\Unit;

use App\Support\ArticleBody;
use Tests\TestCase;

class ArticleBodyTest extends TestCase
{
    public function test_legacy_markdown_keeps_its_formatting(): void
    {
        $html = ArticleBody::render(['body' => "## Heading\n\n**Bold** and *italic*"]);
        $this->assertStringContainsString('<h2>Heading</h2>', $html);
        $this->assertStringContainsString('<strong>Bold</strong>', $html);
        $this->assertStringContainsString('<em>italic</em>', $html);
    }

    public function test_rich_text_preserves_supported_editor_markup(): void
    {
        $body = '<h6>Heading</h6><p style="text-align: center"><strong>Bold</strong> <u>underlined</u> café</p><figure><img src="/public-site/media/12" alt="A &amp; B"><figcaption>Caption</figcaption></figure><table><tr><td colspan="2">Cell</td></tr></table>';
        $html = ArticleBody::render(['body_format' => 'html', 'body' => $body]);
        foreach (['<h6>Heading</h6>', '<p style="text-align:center">', '<strong>Bold</strong>', '<u>underlined</u>', 'café', 'src="/public-site/media/12"', 'alt="A &amp; B"', '<figcaption>Caption</figcaption>', '<td colspan="2">Cell</td>'] as $fragment) {
            $this->assertStringContainsString($fragment, $html);
        }
        $this->assertSame($html, ArticleBody::sanitize($html));
    }

    public function test_rich_text_rejects_active_content_and_unsafe_urls(): void
    {
        $body = '<p onclick="alert(1)" style="background:url(javascript:alert(1))">Safe<script>alert(1)</script><svg onload="alert(1)"></svg><iframe src="https://example.com"></iframe><a href="jav&#x61;script:alert(1)">bad</a><a href="//example.com">relative</a><img src="data:image/svg+xml,bad" onerror="alert(1)"><img src="/public-site/media/5" onerror="alert(1)"><a href="https://example.com">Good</a></p>';
        $html = ArticleBody::render(['body_format' => 'html', 'body' => $body]);
        foreach (['onclick', 'onerror', 'javascript:', '<script', '<svg', '<iframe', 'data:image', 'style=', 'href="//'] as $fragment) {
            $this->assertStringNotContainsString($fragment, $html);
        }
        $this->assertStringContainsString('<a>bad</a>', $html);
        $this->assertStringContainsString('<a href="https://example.com">Good</a>', $html);
        $this->assertStringContainsString('<img src="/public-site/media/5" alt="">', $html);
    }

    public function test_legacy_markdown_strips_raw_html_and_unsafe_links(): void
    {
        $html = ArticleBody::render(['body' => '<script>alert(1)</script>'."\n\n".'[bad](javascript:alert%281%29)']);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('href="javascript:', $html);
    }
}
