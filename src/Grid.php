<?php

namespace Itstructure\GridView;

use Closure;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Itstructure\GridView\Columns\{BaseColumn, CallbackColumn, DefaultColumn};
use Itstructure\GridView\DataProviders\{BaseDataProvider, EloquentDataProvider};
use Itstructure\GridView\Filters\{BaseFilter, StubFilter};
use Itstructure\GridView\Traits\Configurable;

/**
 * Class Grid
 * @package Itstructure\GridView
 */
class Grid
{
    use Configurable;

    const INIT_PAGE_NUMBER = 1;
    const INIT_ROWS_PER_PAGE = 10;

    /**
     * @var EloquentDataProvider
     */
    protected $dataProvider;

    /**
     * @var bool
     */
    protected $useFilters = true;

    /**
     * @var bool
     */
    protected $strictFilters = false;

    /**
     * Filter names, which are allowed from the request besides the filters of the grid columns.
     * For example, to make a link with a filter by a column, which is not displayed in the grid.
     * @var array
     */
    protected $allowedFilters = [];

    /**
     * Sort names, which are allowed from the request besides the sorts of the grid columns.
     * @var array
     */
    protected $allowedSorts = [];

    /**
     * @var array|Request|string
     */
    protected $request;

    /**
     * @var LengthAwarePaginator $paginator
     */
    protected $paginator;

    /**
     * @var array
     */
    protected $paginatorOptions = [];

    /**
     * @var int
     */
    protected $page = self::INIT_PAGE_NUMBER;

    /**
     * @var int
     */
    protected $rowsPerPage = self::INIT_ROWS_PER_PAGE;

    /**
     * @var string
     */
    protected $title;

    /**
     * @var array
     */
    protected $columnFields = [];

    /**
     * @var BaseColumn[]
     */
    protected $columnObjects = [];

    /**
     * @var string
     */
    protected $rowsFormAction = '';

    /**
     * @var string
     */
    protected $filtersFormAction = '';

    /**
     * @var bool
     */
    protected $useSendButtonAnyway = false;

    /**
     * @var string
     */
    protected $sendButtonLabel;

    /**
     * @var string
     */
    protected $searchButtonLabel;

    /**
     * @var string
     */
    protected $resetButtonLabel;

    /**
     * @var bool
     */
    protected $tableBordered = true;

    /**
     * @var bool
     */
    protected $tableStriped = true;

    /**
     * @var bool
     */
    protected $tableHover = true;

    /**
     * @var bool
     */
    protected $tableSmall = true;

    /**
     * Grid constructor.
     * @param array $config
     * @throws Exception
     */
    public function __construct(array $config)
    {
        $this->loadConfig($config);
        $this->request = request();

        if (!($this->dataProvider instanceof BaseDataProvider)) {
            throw new Exception('dataProvider must be instance of '.BaseDataProvider::class);
        }
    }

    /**
     * @return string
     */
    public function render(): string
    {
        $this->applyColumnsConfig();

        $this->dataProvider->selectionConditions($this->getAllowedRequest(), $this->strictFilters);

        $totalCount = $this->dataProvider->getCount();
        $pageNumber = $this->request->get($this->paginatorOptions['pageName'] ?? 'page', $this->page);
        if (!is_scalar($pageNumber) || filter_var($pageNumber, FILTER_VALIDATE_INT) === false) {
            $pageNumber = $this->page;
        }
        $pageNumber = (int)$pageNumber;

        $this->paginator = new LengthAwarePaginator(
            $this->dataProvider->get($this->rowsPerPage, $pageNumber),
            $totalCount,
            $this->rowsPerPage,
            $pageNumber,
            $this->paginatorOptions
        );

        return view('grid_view::grid', [
            'columnObjects' => $this->columnObjects,
            'useFilters' => $this->useFilters,
            'paginator' => $this->paginator,
            'title' => $this->title,
            'rowsFormAction' => $this->rowsFormAction,
            'filtersFormAction' => $this->filtersFormAction,
            'useSendButtonAnyway' => $this->useSendButtonAnyway,
            'searchButtonLabel' => $this->getSearchButtonLabel(),
            'resetButtonLabel' => $this->getResetButtonLabel(),
            'sendButtonLabel' => $this->getSendButtonLabel(),
            'tableBordered' => $this->tableBordered,
            'tableStriped' => $this->tableStriped,
            'tableHover' => $this->tableHover,
            'tableSmall' => $this->tableSmall
        ])->render();
    }

    protected function applyColumnsConfig(): void
    {
        foreach ($this->columnFields as $key => $config) {

            $filterSubConfig = $this->useFilters ? [] : ['filter' => false];

            if (is_string($config)) {
                $config = array_merge(['attribute' => $config], $filterSubConfig);
                $this->fillColumnsObjects(new DefaultColumn($config));
                continue;
            }

            if (is_array($config)) {
                $config = array_merge($config, $filterSubConfig);

                if (isset($config['class']) && class_exists($config['class'])) {
                    $this->fillColumnsObjects(new $config['class']($config));
                    continue;
                }

                if (isset($config['value']) && $config['value'] instanceof Closure) {
                    $this->fillColumnsObjects(new CallbackColumn($config));
                    continue;
                }

                $this->fillColumnsObjects(new DefaultColumn($config));
            }
        }
    }

    /**
     * Copy of the request, where only allowed filters and sort are left:
     * the ones of the grid columns and the ones from allowedFilters / allowedSorts options.
     * Else anybody could filter or sort by any table column (a password hash, for example) just changing the url.
     * @return Request
     */
    protected function getAllowedRequest(): Request
    {
        $allowedFilters = $this->allowedFilters;
        $allowedSorts = $this->allowedSorts;

        foreach ($this->columnObjects as $columnObject) {
            $filter = $columnObject->getFilter();
            if ($filter instanceof BaseFilter && !($filter instanceof StubFilter) && $filter->getRequestName() !== '') {
                $allowedFilters[] = $filter->getRequestName();
            }

            $sort = $columnObject->getSort();
            if (is_string($sort) && $sort !== '') {
                $allowedSorts[] = $sort;
            }
        }

        $clean = function (array $input) use ($allowedFilters, $allowedSorts) {
            if (isset($input['filters'])) {
                if (is_array($input['filters'])) {
                    $input['filters'] = array_intersect_key($input['filters'], array_flip($allowedFilters));
                } else {
                    unset($input['filters']);
                }
            }

            // The column is taken from the sort the same way as in SortHelper::getSortColumn(): "-name" => "name".
            if (isset($input['sort']) && (!is_string($input['sort']) || !in_array(str_replace('-', '', $input['sort']), $allowedSorts, true))) {
                unset($input['sort']);
            }

            return $input;
        };

        return $this->request->duplicate($clean($this->request->query->all()), $clean($this->request->request->all()));
    }

    /**
     * @param BaseColumn $columnObject
     */
    protected function fillColumnsObjects(BaseColumn $columnObject): void
    {
        $this->columnObjects = array_merge($this->columnObjects, [$columnObject]);
    }

    /**
     * @return string
     */
    protected function getSearchButtonLabel(): string
    {
        return $this->searchButtonLabel ?? trans('grid_view::grid.search');
    }

    /**
     * @return string
     */
    protected function getResetButtonLabel(): string
    {
        return $this->resetButtonLabel ?? trans('grid_view::grid.reset');
    }

    /**
     * @return string
     */
    protected function getSendButtonLabel(): string
    {
        return $this->sendButtonLabel ?? trans('grid_view::grid.send');
    }
}
