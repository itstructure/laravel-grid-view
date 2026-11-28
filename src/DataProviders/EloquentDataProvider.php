<?php

namespace Itstructure\GridView\DataProviders;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Builder;
use Itstructure\GridView\Grid;
use Itstructure\GridView\Helpers\SortHelper;

/**
 * Class EloquentDataProvider.
 * @package Itstructure\GridView\DataProviders
 */
class EloquentDataProvider extends BaseDataProvider
{
    /**
     * @var Builder
     */
    protected $query;

    /**
     * EloquentDataProvider constructor.
     * @param Builder $query
     */
    public function __construct(Builder $query)
    {
        $this->query = clone $query;
    }

    /**
     * @param int $perPage
     * @param int $page
     * @return Collection
     */
    public function get(int $perPage = Grid::INIT_ROWS_PER_PAGE, int $page = Grid::INIT_PAGE_NUMBER): Collection
    {
        return $this->query->offset(($page - 1) * $perPage)->limit($perPage)->get() ?? new Collection();
    }

    /**
     * @param Request $request
     * @param bool $strictFilters
     * @return void
     */
    public function selectionConditions(Request $request, bool $strictFilters = false): void
    {
        $sort = $request->get('sort', null);
        if (!empty($sort) && is_string($sort)) {
            $this->query->orderBy(SortHelper::getSortColumn($request), SortHelper::getDirection($request));
        }

        if (is_array($request->filters)) {
            foreach ($request->filters as $column => $value) {
                if (!is_scalar($value)) {
                    continue;
                }

                if ($strictFilters) {
                    $this->query->where($column, '=', $value);
                } else {
                    $this->query->where($column, 'like', '%' . $this->escapeLike((string)$value) . '%');
                }
            }
        }
    }

    /**
     * Search "%" and "_" typed by the user literally.
     * Only for MySQL / MariaDB / PostgreSQL, where "\" is the default LIKE escape character.
     * Other databases (SQLite, SQL Server) have no default escape character, so the value is kept as is.
     * @param string $value
     * @return string
     */
    protected function escapeLike(string $value): string
    {
        $driver = $this->query->getQuery()->getConnection()->getDriverName();

        if (!in_array($driver, ['mysql', 'mariadb', 'pgsql'])) {
            return $value;
        }

        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /**
     * @return int
     */
    public function getCount(): int
    {
        return $this->query->count();
    }
}
