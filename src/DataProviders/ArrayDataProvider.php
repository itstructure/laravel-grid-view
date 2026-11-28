<?php

namespace Itstructure\GridView\DataProviders;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Itstructure\GridView\Grid;
use Itstructure\GridView\Helpers\SortHelper;

/**
 * Class ArrayDataProvider.
 * Data provider for an array or a collection, without a database.
 * Sorting, filtering and pagination are made in memory.
 * @package Itstructure\GridView\DataProviders
 */
class ArrayDataProvider extends BaseDataProvider
{
    /**
     * All rows.
     * @var Collection
     */
    protected $items;

    /**
     * Rows after filtering and sorting.
     * @var Collection
     */
    protected $selectedItems;

    /**
     * ArrayDataProvider constructor.
     * @param array|Collection|\Traversable $items Rows: arrays or objects.
     */
    public function __construct($items)
    {
        $this->items = Collection::make($items)->map(function ($item) {
            // Columns take values as object properties ($row->name), so array rows become objects
            return is_array($item) ? (object)$item : $item;
        })->values();

        $this->selectedItems = $this->items;
    }

    /**
     * @param int $perPage
     * @param int $page
     * @return Collection
     */
    public function get(int $perPage = Grid::INIT_ROWS_PER_PAGE, int $page = Grid::INIT_PAGE_NUMBER): Collection
    {
        return $this->selectedItems->slice(max(0, ($page - 1) * $perPage), $perPage)->values();
    }

    /**
     * @param Request $request
     * @param bool $strictFilters
     * @return void
     */
    public function selectionConditions(Request $request, bool $strictFilters = false): void
    {
        $items = $this->items;

        if (is_array($request->filters)) {
            foreach ($request->filters as $column => $value) {
                if (!is_scalar($value)) {
                    continue;
                }

                $items = $items->filter(function ($item) use ($column, $value, $strictFilters) {
                    return $this->matches(data_get($item, $column), (string)$value, $strictFilters);
                });
            }
        }

        $sort = $request->get('sort', null);
        if (!empty($sort) && is_string($sort)) {
            $column = SortHelper::getSortColumn($request);

            $items = $items->sortBy(function ($item) use ($column) {
                return data_get($item, $column);
            }, SORT_REGULAR, SortHelper::getDirection($request) === SortHelper::SORT_DESC);
        }

        $this->selectedItems = $items->values();
    }

    /**
     * @return int
     */
    public function getCount(): int
    {
        return $this->selectedItems->count();
    }

    /**
     * The same as EloquentDataProvider: "like" (a part of the value, case insensitive) or "=" for strict filters.
     * @param mixed $itemValue
     * @param string $filterValue
     * @param bool $strictFilters
     * @return bool
     */
    protected function matches($itemValue, string $filterValue, bool $strictFilters): bool
    {
        if (!is_scalar($itemValue)) {
            return false;
        }

        $itemValue = (string)$itemValue;

        if ($strictFilters) {
            return $itemValue === $filterValue;
        }

        return $filterValue === '' || mb_stripos($itemValue, $filterValue) !== false;
    }
}
