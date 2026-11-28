<?php

namespace Itstructure\GridView\Tests;

use Exception;
use Itstructure\GridView\Columns\{ActionColumn, CheckboxColumn};
use Itstructure\GridView\DataProviders\EloquentDataProvider;
use Itstructure\GridView\Filters\DropdownFilter;
use Itstructure\GridView\Grid;
use Itstructure\GridView\Tests\Models\Item;

/**
 * @package Itstructure\GridView\Tests
 */
class GridTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createItems(['Apple', 'Banana', 'Cherry']);
    }

    /**
     * @param array $config
     * @return string
     */
    private function renderGrid(array $config = []): string
    {
        return (new Grid(array_merge([
            'dataProvider' => new EloquentDataProvider(Item::query()),
            'columnFields' => ['id', 'name'],
        ], $config)))->render();
    }

    public function test_constructor_requires_data_provider(): void
    {
        $this->expectException(Exception::class);

        new Grid(['columnFields' => ['id']]);
    }

    public function test_renders_title_labels_and_rows(): void
    {
        $this->setCurrentRequest('/items');

        $html = $this->renderGrid([
            'title' => 'My items',
            'columnFields' => [
                'id',
                ['attribute' => 'name', 'label' => 'Item name'],
                ['label' => 'Price x2', 'value' => function ($row) {
                    return $row->price * 2;
                }],
            ],
        ]);

        $this->assertHtmlContains('My items', $html);
        $this->assertHtmlContains('>Id</a>', $html);
        $this->assertHtmlContains('>Item name</a>', $html);
        $this->assertHtmlContains('Price x2', $html);
        $this->assertHtmlContains('<td>Apple</td>', $html);
        $this->assertHtmlContains('<td>Cherry</td>', $html);
        $this->assertHtmlContains('<td>60</td>', $html);
        $this->assertHtmlContains('name="filters[name]"', $html);
    }

    public function test_cell_values_are_escaped(): void
    {
        $this->setCurrentRequest('/items');
        Item::query()->insert(['name' => '<script>x</script>Tom & "Jerry"', 'price' => 1]);

        $html = $this->renderGrid(['columnFields' => ['name']]);

        $this->assertHtmlContains('<td>xTom &amp; &quot;Jerry&quot;</td>', $html);
        $this->assertHtmlNotContains('<script>x', $html);
    }

    public function test_markup_works_with_bootstrap_4_and_5_without_jquery(): void
    {
        $this->setCurrentRequest('/items');

        $html = $this->renderGrid([
            'columnFields' => [
                'name',
                ['class' => CheckboxColumn::class, 'field' => 'delete', 'attribute' => 'id'],
            ],
        ]);

        $this->assertHtmlContains('<div class="table-responsive">', $html);
        $this->assertHtmlContains('class="float-right float-end"', $html);
        $this->assertHtmlContains('text-lg-left text-lg-start', $html);
        $this->assertHtmlContains('text-lg-right text-lg-end', $html);
        $this->assertHtmlContains('class="form-check-input position-static ml-0 ms-0 mt-0" name="delete[]"', $html);
        $this->assertHtmlNotContains('form-control-sm', $html);
        $this->assertHtmlNotContains('$(', $html);
        $this->assertSame(1, preg_match('/<div class="text-center">\s*<input type="checkbox" id="grid_view_checkbox_main"/', $html), 'The main checkbox is not centered');
        $this->assertHtmlContains('cursor: pointer;', $html);
    }

    public function test_serial_column_can_be_hidden(): void
    {
        $this->setCurrentRequest('/items');

        $html = $this->renderGrid();
        $this->assertHtmlContains('<th width="5%">#</th>', $html);
        $this->assertHtmlContains('colspan="3"', $html);

        $html = $this->renderGrid(['useSerialColumn' => false]);
        $this->assertHtmlNotContains('<th width="5%">#</th>', $html);
        $this->assertHtmlContains('colspan="2"', $html);
        $this->assertSame(1, preg_match('/<tr>\s*<td>1<\/td>\s*<td>Apple<\/td>/', $html), 'The first cell must be "id" column');
    }

    public function test_row_options_as_array_and_callback(): void
    {
        $this->setCurrentRequest('/items');

        $html = $this->renderGrid(['rowOptions' => ['class' => ['item-row']]]);
        $this->assertSame(3, substr_count($html, '<tr class="item-row">'));

        $html = $this->renderGrid(['rowOptions' => function ($row) {
            return ['class' => $row->name === 'Banana' ? 'table-warning' : null, 'data-id' => (string)$row->id];
        }]);
        $this->assertHtmlContains('<tr class="table-warning" data-id="2">', $html);
        $this->assertHtmlContains('<tr data-id="1">', $html);
    }

    public function test_row_url(): void
    {
        $this->setCurrentRequest('/items');

        $html = $this->renderGrid(['rowUrl' => function ($row) {
            return '/items/' . $row->id . '?a=1&b="2"';
        }]);

        $this->assertHtmlContains('<tr data-grid-view-row-url="/items/1?a=1&amp;b=&quot;2&quot;">', $html);
        $this->assertHtmlContains("querySelectorAll('tr[data-grid-view-row-url]')", $html);
    }

    public function test_without_filters(): void
    {
        $this->setCurrentRequest('/items');

        $html = $this->renderGrid(['useFilters' => false]);

        $this->assertHtmlNotContains('name="filters[name]"', $html);
        $this->assertHtmlContains('<td>Banana</td>', $html);
    }

    public function test_pagination(): void
    {
        $this->setCurrentRequest('/items?page=2');

        $html = $this->renderGrid(['rowsPerPage' => 2]);

        $this->assertHtmlContains('<td>Cherry</td>', $html);
        $this->assertHtmlNotContains('<td>Apple</td>', $html);
        $this->assertHtmlContains('page=1', $html);
    }

    public function test_custom_page_name(): void
    {
        $this->setCurrentRequest('/items?p=2');

        $html = $this->renderGrid(['rowsPerPage' => 2, 'paginatorOptions' => ['pageName' => 'p']]);

        $this->assertHtmlContains('<td>Cherry</td>', $html);
        $this->assertHtmlNotContains('<td>Apple</td>', $html);
    }

    public function test_not_numeric_page_shows_first_page(): void
    {
        foreach (['/items?page=abc', '/items?page=2abc', '/items?page[]=2'] as $uri) {
            $this->setCurrentRequest($uri);

            $html = $this->renderGrid(['rowsPerPage' => 2]);

            $this->assertHtmlContains('<td>Apple</td>', $html);
            $this->assertHtmlNotContains('<td>Cherry</td>', $html);
        }
    }

    public function test_sort_and_filter_from_request(): void
    {
        $this->setCurrentRequest('/items?sort=-name&filters[name]=an');

        $html = $this->renderGrid();

        $this->assertHtmlContains('<td>Banana</td>', $html);
        $this->assertHtmlNotContains('<td>Apple</td>', $html);
        $this->assertHtmlContains('name="filters[name]" value="an"', $html);
    }

    public function test_wrong_sort_and_filters_types_are_ignored(): void
    {
        $uris = [
            '/items?sort[]=name',
            '/items?filters=abc',
            '/items?filters[name][]=an',
        ];

        foreach ($uris as $uri) {
            $this->setCurrentRequest($uri);

            $html = $this->renderGrid();

            $this->assertHtmlContains('<td>Apple</td>', $html);
            $this->assertHtmlContains('<td>Cherry</td>', $html);
        }
    }

    /**
     * @param string $html
     * @return array
     */
    private function rowsOrder(string $html): array
    {
        $positions = [];
        foreach (['Apple', 'Banana', 'Cherry'] as $name) {
            $position = strpos($html, '<td>' . $name . '</td>');
            if ($position !== false) {
                $positions[$name] = $position;
            }
        }
        asort($positions);

        return array_keys($positions);
    }

    public function test_filter_by_column_not_in_grid_is_ignored(): void
    {
        $this->setCurrentRequest('/items?filters[id]=2');

        $html = $this->renderGrid(['columnFields' => ['name']]);

        $this->assertSame(['Apple', 'Banana', 'Cherry'], $this->rowsOrder($html));
    }

    public function test_filter_from_allowed_filters_option(): void
    {
        $this->setCurrentRequest('/items?filters[id]=2');

        $html = $this->renderGrid(['columnFields' => ['name'], 'allowedFilters' => ['id']]);

        $this->assertSame(['Banana'], $this->rowsOrder($html));
    }

    public function test_filter_with_custom_filter_name(): void
    {
        $this->setCurrentRequest('/items?filters[price]=30');

        $html = $this->renderGrid([
            'strictFilters' => true,
            'columnFields' => [
                'name',
                [
                    'label' => 'Price',
                    'value' => function ($row) {
                        return $row->price;
                    },
                    'filter' => [
                        'class' => DropdownFilter::class,
                        'name' => 'price',
                        'data' => [10 => 'Ten', 30 => 'Thirty'],
                    ],
                ],
            ],
        ]);

        $this->assertSame(['Cherry'], $this->rowsOrder($html));
    }

    public function test_filters_are_ignored_without_filters_in_grid(): void
    {
        $this->setCurrentRequest('/items?filters[name]=an');

        $html = $this->renderGrid(['useFilters' => false]);

        $this->assertSame(['Apple', 'Banana', 'Cherry'], $this->rowsOrder($html));
    }

    public function test_sort_by_column_not_in_grid_is_ignored(): void
    {
        $this->setCurrentRequest('/items?sort=-price');

        $html = $this->renderGrid(['columnFields' => ['name']]);

        $this->assertSame(['Apple', 'Banana', 'Cherry'], $this->rowsOrder($html));
    }

    public function test_sort_from_allowed_sorts_option_and_column_sort_key(): void
    {
        $this->setCurrentRequest('/items?sort=-price');

        $this->assertSame(['Cherry', 'Banana', 'Apple'], $this->rowsOrder($this->renderGrid([
            'columnFields' => ['name'],
            'allowedSorts' => ['price'],
        ])));

        $this->assertSame(['Cherry', 'Banana', 'Apple'], $this->rowsOrder($this->renderGrid([
            'columnFields' => [
                'name',
                ['label' => 'Price', 'value' => function ($row) {
                    return $row->price;
                }, 'sort' => 'price'],
            ],
        ])));
    }

    public function test_checkbox_and_action_columns(): void
    {
        $this->setCurrentRequest('/items');

        $html = $this->renderGrid([
            'rowsFormAction' => '/items/delete',
            'columnFields' => [
                'name',
                [
                    'class' => ActionColumn::class,
                    'actionTypes' => [
                        'view',
                        'edit' => function ($row) {
                            return '/custom/' . $row->id;
                        },
                    ],
                ],
                [
                    'class' => CheckboxColumn::class,
                    'field' => 'delete',
                    'attribute' => 'id',
                ],
            ],
        ]);

        $this->assertHtmlContains('href="http://localhost/items/1/view"', $html);
        $this->assertHtmlContains('href="/custom/2"', $html);
        $this->assertHtmlContains('name="delete[]"', $html);
        $this->assertHtmlContains('action="/items/delete"', $html);
    }
}
