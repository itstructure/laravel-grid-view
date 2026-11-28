<?php

namespace Itstructure\GridView\Tests;

use Exception;
use Itstructure\GridView\Columns\{ActionColumn, CheckboxColumn};
use Itstructure\GridView\DataProviders\EloquentDataProvider;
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
