<?php

namespace Itstructure\GridView\Tests\DataProviders;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Itstructure\GridView\DataProviders\ArrayDataProvider;
use Itstructure\GridView\Grid;
use Itstructure\GridView\Tests\TestCase;

/**
 * @package Itstructure\GridView\Tests\DataProviders
 */
class ArrayDataProviderTest extends TestCase
{
    /**
     * @return array
     */
    private function rows(): array
    {
        return [
            ['id' => 1, 'name' => 'Banana', 'price' => 20],
            ['id' => 2, 'name' => 'apple', 'price' => 100],
            ['id' => 3, 'name' => 'Cherry', 'price' => 3],
            ['id' => 4, 'name' => 'Pineapple', 'price' => null],
        ];
    }

    /**
     * @param string $uri
     * @param bool $strictFilters
     * @param mixed $items
     * @return array
     */
    private function names(string $uri, bool $strictFilters = false, $items = null): array
    {
        $provider = new ArrayDataProvider($items === null ? $this->rows() : $items);
        $provider->selectionConditions(Request::create($uri, 'GET'), $strictFilters);

        return $provider->get(100, 1)->pluck('name')->all();
    }

    public function test_get_and_count(): void
    {
        $provider = new ArrayDataProvider($this->rows());

        $this->assertSame(4, $provider->getCount());
        $this->assertSame(['Cherry', 'Pineapple'], $provider->get(2, 2)->pluck('name')->all());
        $this->assertSame([], $provider->get(2, 5)->all());
        $this->assertSame(1, $provider->get(1, 1)->first()->id);
    }

    public function test_array_collection_and_objects(): void
    {
        $objects = array_map(function ($row) {
            return (object)$row;
        }, $this->rows());

        $this->assertSame(['Banana', 'apple', 'Cherry', 'Pineapple'], $this->names('/', false, Collection::make($this->rows())));
        $this->assertSame(['Banana', 'apple', 'Cherry', 'Pineapple'], $this->names('/', false, $objects));
    }

    public function test_sort(): void
    {
        // null is the smallest value, as in SQL "order by" of MySQL and SQLite
        $this->assertSame(['Pineapple', 'Cherry', 'Banana', 'apple'], $this->names('/?sort=price'));
        $this->assertSame(['apple', 'Banana', 'Cherry', 'Pineapple'], $this->names('/?sort=-price'));
        $this->assertSame(['Pineapple', 'Cherry', 'apple', 'Banana'], $this->names('/?sort=-id'));
    }

    public function test_like_filter_is_case_insensitive_and_strict_filter_is_exact(): void
    {
        $this->assertSame(['apple', 'Pineapple'], $this->names('/?filters[name]=APPLE'));
        $this->assertSame(['apple'], $this->names('/?filters[name]=apple', true));
        $this->assertSame(['Banana'], $this->names('/?filters[price]=20', true));
        $this->assertSame(['Banana', 'apple', 'Cherry', 'Pineapple'], $this->names('/?filters[name]='));
    }

    public function test_like_filter_with_not_latin_characters(): void
    {
        $this->assertSame(['Яблоко'], $this->names('/?filters[name]=' . urlencode('ябл'), false, [
            ['id' => 1, 'name' => 'Яблоко'],
            ['id' => 2, 'name' => 'Груша'],
        ]));
    }

    public function test_wrong_request_types_are_ignored(): void
    {
        $all = ['Banana', 'apple', 'Cherry', 'Pineapple'];

        $this->assertSame($all, $this->names('/?sort[]=name'));
        $this->assertSame($all, $this->names('/?filters=abc'));
        $this->assertSame($all, $this->names('/?filters[name][]=apple'));
    }

    public function test_grid_renders_array_data(): void
    {
        $this->setCurrentRequest('/items?sort=-price&filters[name]=an&page=1');

        $html = (new Grid([
            'dataProvider' => new ArrayDataProvider($this->rows()),
            'rowsPerPage' => 10,
            'columnFields' => ['id', 'name', 'price'],
        ]))->render();

        $this->assertHtmlContains('<td>Banana</td>', $html);
        $this->assertHtmlNotContains('<td>apple</td>', $html);
        $this->assertHtmlNotContains('<td>Cherry</td>', $html);
        $this->assertHtmlContains('of <b>1</b>', $html);
    }
}
