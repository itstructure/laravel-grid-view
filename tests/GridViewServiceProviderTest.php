<?php

namespace Itstructure\GridView\Tests;

use Illuminate\Support\Facades\Blade;
use Itstructure\GridView\DataProviders\EloquentDataProvider;
use Itstructure\GridView\Tests\Models\Item;

/**
 * @package Itstructure\GridView\Tests
 */
class GridViewServiceProviderTest extends TestCase
{
    public function test_blade_directive_is_registered(): void
    {
        $this->assertSame('<?php echo grid_view($config); ?>', Blade::compileString('@gridView($config)'));
    }

    public function test_grid_view_function_renders_grid(): void
    {
        $this->createItems(['Apple']);
        $this->setCurrentRequest('/items');

        $html = grid_view([
            'dataProvider' => new EloquentDataProvider(Item::query()),
            'columnFields' => ['name'],
        ]);

        $this->assertHtmlContains('<td>Apple</td>', $html);
    }

    public function test_translations_are_loaded(): void
    {
        $this->assertSame('Search', trans('grid_view::grid.search'));
    }
}
