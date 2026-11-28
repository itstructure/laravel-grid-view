<?php

namespace Itstructure\GridView\Tests\Helpers;

use Illuminate\Http\Request;
use Itstructure\GridView\Columns\DefaultColumn;
use Itstructure\GridView\Helpers\SortHelper;
use Itstructure\GridView\Tests\TestCase;

/**
 * @package Itstructure\GridView\Tests\Helpers
 */
class SortHelperTest extends TestCase
{
    public function test_sort_column_and_direction(): void
    {
        $this->assertSame('name', SortHelper::getSortColumn(Request::create('/?sort=name', 'GET')));
        $this->assertSame('asc', SortHelper::getDirection(Request::create('/?sort=name', 'GET')));
        $this->assertSame('name', SortHelper::getSortColumn(Request::create('/?sort=-name', 'GET')));
        $this->assertSame('desc', SortHelper::getDirection(Request::create('/?sort=-name', 'GET')));
    }

    public function test_sortable_link_toggles_direction(): void
    {
        $column = new DefaultColumn(['attribute' => 'name']);

        $this->assertHtmlContains('sort=name', SortHelper::getSortableLink(Request::create('/items', 'GET'), $column));
        $this->assertHtmlContains('sort=-name', SortHelper::getSortableLink(Request::create('/items?sort=name', 'GET'), $column));
        $this->assertHtmlContains('sort=name', SortHelper::getSortableLink(Request::create('/items?sort=-name', 'GET'), $column));
        $this->assertSame('', SortHelper::getSortableLink(Request::create('/items', 'GET'), new DefaultColumn(['attribute' => 'name', 'sort' => false])));
    }
}
