<?php

namespace Itstructure\GridView\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Itstructure\GridView\GridViewServiceProvider;
use Itstructure\GridView\Tests\Models\Item;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

/**
 * Base test case.
 *
 * The package supports PHP 7.1+ and Laravel 5.5+, so the tests must run there too:
 * no syntax newer than PHP 7.1 and only PHPUnit assertions that exist in PHPUnit 6.5 ... 12.
 *
 * @package Itstructure\GridView\Tests
 */
abstract class TestCase extends OrchestraTestCase
{
    /**
     * @param \Illuminate\Foundation\Application $app
     * @return array
     */
    protected function getPackageProviders($app)
    {
        return [GridViewServiceProvider::class];
    }

    /**
     * @param \Illuminate\Foundation\Application $app
     * @return void
     */
    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('a', 32)));
        $app['config']->set('database.default', 'gridview');
        $app['config']->set('database.connections.gridview', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }

    /**
     * Create the "items" table and fill it.
     * @param array $names
     * @return void
     */
    protected function createItems(array $names): void
    {
        $this->app['db']->connection()->getSchemaBuilder()->create('items', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->integer('price')->nullable();
        });

        foreach ($names as $i => $name) {
            Item::query()->insert(['name' => $name, 'price' => ($i + 1) * 10]);
        }
    }

    /**
     * Make the given URI the current request for request(), url() and the Request facade.
     * @param string $uri
     * @return Request
     */
    protected function setCurrentRequest(string $uri): Request
    {
        $request = Request::create($uri, 'GET');

        $this->app->instance('request', $request);
        $this->app['url']->setRequest($request);
        Facade::clearResolvedInstance('request');

        return $request;
    }

    /**
     * assertStringContainsString() does not exist in PHPUnit 6.5 / 7.0.
     * @param string $needle
     * @param string $haystack
     * @return void
     */
    protected function assertHtmlContains(string $needle, string $haystack): void
    {
        $this->assertTrue(strpos($haystack, $needle) !== false, 'Failed asserting that the HTML contains: ' . $needle);
    }

    /**
     * @param string $needle
     * @param string $haystack
     * @return void
     */
    protected function assertHtmlNotContains(string $needle, string $haystack): void
    {
        $this->assertTrue(strpos($haystack, $needle) === false, 'Failed asserting that the HTML does not contain: ' . $needle);
    }
}
