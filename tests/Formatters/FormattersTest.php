<?php

namespace Itstructure\GridView\Tests\Formatters;

use Itstructure\GridView\Formatters\{HtmlFormatter, ImageFormatter, TextFormatter, UrlFormatter};
use Itstructure\GridView\Tests\TestCase;

/**
 * @package Itstructure\GridView\Tests\Formatters
 */
class FormattersTest extends TestCase
{
    public function test_text_formatter_strips_tags(): void
    {
        $this->assertSame('bold text', (new TextFormatter())->format('<b>bold</b> text'));
        $this->assertSame('<b>bold</b> text', (new TextFormatter(['allowableTags' => '<b>']))->format('<b>bold</b> <i>text</i>'));
    }

    public function test_text_formatter_escapes_special_chars(): void
    {
        $formatter = new TextFormatter();

        $this->assertSame('Tom &amp; &quot;Jerry&quot;', $formatter->format('<b>Tom</b> & "Jerry"'));
        $this->assertSame('a &lt; b', $formatter->format('a < b'));
        $this->assertSame('already &amp; escaped', $formatter->format('already &amp; escaped'));
        $this->assertSame('', $formatter->format(null));
        $this->assertSame('15', $formatter->format(15));
    }

    public function test_html_formatter_returns_value_as_is(): void
    {
        $this->assertSame('<b>bold</b>', (new HtmlFormatter())->format('<b>bold</b>'));
    }

    public function test_image_formatter(): void
    {
        $formatter = new ImageFormatter(['htmlAttributes' => ['width' => 100]]);

        $this->assertSame('<img src="/a.png"  width="100" />', $formatter->format('/a.png'));
        $this->assertSame('<img src="/a.png?x=1&amp;y=&quot;2&quot;"  width="100" />', $formatter->format('/a.png?x=1&y="2"'));
    }

    public function test_url_formatter_renders_link_with_value_as_text(): void
    {
        $this->assertSame('<a href="/page"  >/page</a>', (new UrlFormatter())->format('/page'));
    }

    public function test_url_formatter_renders_link_with_title(): void
    {
        $formatter = new UrlFormatter(['title' => 'Open', 'htmlAttributes' => ['target' => '_blank']]);

        $this->assertSame('<a href="/page"  target="_blank" >Open</a>', $formatter->format('/page'));
    }

    public function test_url_formatter_escapes_value_but_not_title(): void
    {
        $this->assertSame(
            '<a href="/p?a=1&amp;b=&quot;x&quot;"  >/p?a=1&amp;b=&quot;x&quot;</a>',
            (new UrlFormatter())->format('/p?a=1&b="x"')
        );
        $this->assertSame(
            '<a href="/p?a=&quot;x&quot;"  ><i class="icon"></i></a>',
            (new UrlFormatter(['title' => '<i class="icon"></i>']))->format('/p?a="x"')
        );
    }
}
