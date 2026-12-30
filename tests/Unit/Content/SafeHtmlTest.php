<?php

namespace Tests\Unit\Content;

use App\Modules\Content\Support\SafeHtml;
use PHPUnit\Framework\TestCase;

class SafeHtmlTest extends TestCase
{
    public function test_it_strips_scripts_and_event_handlers(): void
    {
        $html = '<p onclick="alert(1)">Hello <script>alert(2)</script><strong>world</strong></p>';

        $safe = SafeHtml::sanitize($html);

        $this->assertStringContainsString('<strong>world</strong>', $safe);
        $this->assertStringNotContainsString('script', strtolower($safe));
        $this->assertStringNotContainsString('onclick', strtolower($safe));
    }

    public function test_it_blocks_javascript_urls(): void
    {
        $html = '<a href="javascript:alert(1)">Click</a><a href="/products">Shop</a>';

        $safe = SafeHtml::sanitize($html);

        $this->assertStringNotContainsString('javascript:', strtolower($safe));
        $this->assertStringContainsString('href="/products"', $safe);
    }
}
