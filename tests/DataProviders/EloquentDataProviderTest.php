<?php

namespace Itstructure\GridView\Tests\DataProviders;

use Illuminate\Http\Request;
use Itstructure\GridView\DataProviders\EloquentDataProvider;
use Itstructure\GridView\Tests\Models\Item;
use Itstructure\GridView\Tests\TestCase;

/**
 * @package Itstructure\GridView\Tests\DataProviders
 */
class EloquentDataProviderTest extends TestCase
{
    /**
     * @param string $uri
     * @param bool $strictFilters
     * @return array
     */
    private function names(string $uri, bool $strictFilters = false): array
    {
        $provider = new EloquentDataProvider(Item::query());
        $provider->selectionConditions(Request::create($uri, 'GET'), $strictFilters);

        return $provider->get(100, 1)->pluck('name')->all();
    }

    public function test_get_and_count(): void
    {
        $this->createItems(['a', 'b', 'c', 'd', 'e']);

        $provider = new EloquentDataProvider(Item::query());

        $this->assertSame(5, $provider->getCount());
        $this->assertSame(['c', 'd'], $provider->get(2, 2)->pluck('name')->all());
        $this->assertSame(['e'], $provider->get(2, 3)->pluck('name')->all());
    }

    public function test_original_query_is_not_changed(): void
    {
        $this->createItems(['a', 'b']);

        $query = Item::query();
        $provider = new EloquentDataProvider($query);
        $provider->selectionConditions(Request::create('/?filters[name]=a', 'GET'));

        $this->assertSame(1, $provider->getCount());
        $this->assertSame(2, $query->count());
    }

    public function test_sort(): void
    {
        $this->createItems(['b', 'c', 'a']);

        $this->assertSame(['a', 'b', 'c'], $this->names('/?sort=name'));
        $this->assertSame(['c', 'b', 'a'], $this->names('/?sort=-name'));
    }

    public function test_like_and_strict_filters(): void
    {
        $this->createItems(['apple', 'pineapple', 'banana']);

        $this->assertSame(['apple', 'pineapple'], $this->names('/?filters[name]=apple'));
        $this->assertSame(['apple'], $this->names('/?filters[name]=apple', true));
        $this->assertSame(['apple', 'pineapple', 'banana'], $this->names('/?filters[name]='));
    }

    public function test_wrong_request_types_are_ignored(): void
    {
        $this->createItems(['a', 'b']);

        $this->assertSame(['a', 'b'], $this->names('/?sort[]=name'));
        $this->assertSame(['a', 'b'], $this->names('/?filters=abc'));
        $this->assertSame(['a', 'b'], $this->names('/?filters[name][]=a'));
        $this->assertSame(['b'], $this->names('/?filters[name][]=a&filters[id]=2'));
    }

    /**
     * MySQL and PostgreSQL treat "\" as the LIKE escape character by default,
     * so "%" and "_" typed by the user are searched literally.
     */
    public function test_like_wildcards_are_escaped_for_mysql_and_postgres(): void
    {
        foreach (['mysql', 'pgsql'] as $driver) {
            $this->app['config']->set('database.connections.like_' . $driver, [
                'driver' => $driver,
                'host' => '127.0.0.1',
                'database' => 'none',
                'username' => 'none',
                'password' => '',
                'charset' => 'utf8',
                'prefix' => '',
            ]);

            // Only the SQL is built here, no real connection is opened.
            $query = Item::on('like_' . $driver);
            $provider = new EloquentDataProvider($query);
            $provider->selectionConditions(Request::create('/?' . http_build_query(['filters' => ['name' => '5%_a\\b']]), 'GET'));

            $property = new \ReflectionProperty($provider, 'query');
            $property->setAccessible(true);

            $this->assertSame(['%5\\%\\_a\\\\b%'], $property->getValue($provider)->getQuery()->getBindings(), $driver);
        }
    }

    /**
     * SQLite has no default LIKE escape character, the value is sent as is.
     */
    public function test_like_value_is_not_changed_for_sqlite(): void
    {
        $this->createItems(['50% off', '500 items']);

        $this->assertSame(['50% off', '500 items'], $this->names('/?filters[name]=' . urlencode('50%')));
    }
}
