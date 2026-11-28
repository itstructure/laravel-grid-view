<?php

namespace Itstructure\GridView\Tests\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Test model for the "items" table.
 *
 * @property int $id
 * @property string $name
 * @property int|null $price
 *
 * @package Itstructure\GridView\Tests\Models
 */
class Item extends Model
{
    /**
     * @var string
     */
    protected $table = 'items';

    /**
     * @var bool
     */
    public $timestamps = false;

    /**
     * @var array
     */
    protected $guarded = [];
}
