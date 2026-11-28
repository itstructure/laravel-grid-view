<?php

namespace Itstructure\GridView\Tests\Filters;

use Itstructure\GridView\Filters\{DropdownFilter, StubFilter, TextFilter};
use Itstructure\GridView\Tests\TestCase;

/**
 * @package Itstructure\GridView\Tests\Filters
 */
class FiltersTest extends TestCase
{
    public function test_text_filter_takes_value_from_request(): void
    {
        $this->setCurrentRequest('/?filters[name]=abc');

        $html = (new TextFilter(['name' => 'name']))->render();

        $this->assertHtmlContains('name="filters[name]" value="abc"', $html);
    }

    public function test_text_filter_ignores_array_value(): void
    {
        $this->setCurrentRequest('/?filters[name][]=abc');

        $html = (new TextFilter(['name' => 'name']))->render();

        $this->assertHtmlContains('name="filters[name]" value=""', $html);
    }

    public function test_dropdown_filter_marks_selected_option(): void
    {
        $this->setCurrentRequest('/?filters[status]=2');

        $html = (string)(new DropdownFilter(['name' => 'status', 'data' => [1 => 'New', 2 => 'Done']]))->render();

        $this->assertHtmlContains('name="filters[status]"', $html);
        $this->assertHtmlContains('<option value="2"  selected="selected"  >Done</option>', $html);
        $this->assertHtmlContains('<option value="1"  >New</option>', $html);
    }

    public function test_dropdown_filter_escapes_options(): void
    {
        $this->setCurrentRequest('/');

        $html = (string)(new DropdownFilter(['name' => 'status', 'data' => ['"x"' => '<b>A</b> & B']]))->render();

        $this->assertHtmlContains('<option value="&quot;x&quot;"  >&lt;b&gt;A&lt;/b&gt; &amp; B</option>', $html);
    }

    public function test_stub_filter_renders_nothing_visible(): void
    {
        $this->assertHtmlNotContains('filters[', (string)(new StubFilter())->render());
    }
}
