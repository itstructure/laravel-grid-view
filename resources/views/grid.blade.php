@php
    /** @var \Itstructure\GridView\Columns\BaseColumn[] $columnObjects */
    /** @var \Illuminate\Pagination\LengthAwarePaginator $paginator */
    /** @var boolean $useFilters */
    $checkboxesExist = false;
@endphp
<style>
    .table-bordered tfoot tr td {
        border-width: 0;
    }
    #grid_view_checkbox_main:not(:disabled),
    input[role="grid-view-checkbox-item"]:not(:disabled) {
        cursor: pointer;
    }
    tr[data-grid-view-row-url] {
        cursor: pointer;
    }
</style>
<div class="card">
    <div class="card-header">
        @if($title)
            <h2 class="card-title">{!! $title !!}</h2>
        @endif
        <div class="float-right float-end">
            @if ($paginator->onFirstPage())
                {!! trans('grid_view::grid.page-info', [
                    'start' => '<b>1</b>',
                    'end' => '<b>' . min($paginator->perPage(), $paginator->total()) . '</b>',
                    'total' => '<b>' . $paginator->total() . '</b>',
                ]) !!}
            @elseif ($paginator->currentPage() == $paginator->lastPage())
                {!! trans('grid_view::grid.page-info', [
                    'start' => '<b>' . (($paginator->currentPage() - 1) * $paginator->perPage() + 1) . '</b>',
                    'end' => '<b>' . $paginator->total() . '</b>',
                    'total' => '<b>' . $paginator->total() . '</b>',
                ]) !!}
            @else
                {!! trans('grid_view::grid.page-info', [
                    'start' => '<b>' . (($paginator->currentPage() - 1) * $paginator->perPage() + 1) . '</b>',
                    'end' => '<b>' . (($paginator->currentPage()) * $paginator->perPage()) . '</b>',
                    'total' => '<b>' . $paginator->total() . '</b>',
                ]) !!}
            @endif
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
        <table class="table @if($tableBordered) table-bordered @endif @if($tableStriped) table-striped @endif @if($tableHover) table-hover @endif @if($tableSmall) table-sm @endif">
            <thead>
                <tr>
                    @if($useSerialColumn)
                        <th width="5%">#</th>
                    @endif
                    @foreach($columnObjects as $column_obj)
                        <th {!! $column_obj->buildHtmlAttributes() !!}>

                            @if($column_obj->getSort() === false || $column_obj instanceof \Itstructure\GridView\Columns\ActionColumn)
                                {{ $column_obj->getLabel() }}

                            @elseif($column_obj instanceof \Itstructure\GridView\Columns\CheckboxColumn)
                                @php($checkboxesExist = true)
                                @if($useFilters)
                                    {{ $column_obj->getLabel() }}
                                @else
                                    <div class="text-center">
                                        <input type="checkbox" id="grid_view_checkbox_main" class="form-check-input position-static ml-0 ms-0 mt-0" @if($paginator->count() == 0) disabled="disabled" @endif />
                                    </div>
                                @endif

                            @else
                                <a href="{{ \Itstructure\GridView\Helpers\SortHelper::getSortableLink(request(), $column_obj) }}">{{ $column_obj->getLabel() }}</a>
                            @endif

                        </th>
                    @endforeach
                </tr>
                @if ($useFilters)
                    <tr>
                        <form action="{{ $filtersFormAction }}" method="get" id="grid_view_filters_form">
                            @if($useSerialColumn)
                                <td></td>
                            @endif
                            @foreach($columnObjects as $column_obj)
                                <td>
                                    @if($column_obj instanceof \Itstructure\GridView\Columns\CheckboxColumn)
                                        <div class="text-center">
                                            <input type="checkbox" id="grid_view_checkbox_main" class="form-check-input position-static ml-0 ms-0 mt-0" @if($paginator->count() == 0) disabled="disabled" @endif />
                                        </div>
                                    @else
                                        {!! $column_obj->getFilter()->render() !!}
                                    @endif
                                </td>
                            @endforeach
                            <input type="submit" class="d-none">
                        </form>
                    </tr>
                @endif
            </thead>

            <form action="{{ $rowsFormAction }}" method="post" id="grid_view_rows_form">
                <tbody>
                    @foreach($paginator->items() as $key => $row)
                        <tr{!! $rowAttributes($row) !!}>
                            @if($useSerialColumn)
                                <td>{{ ($paginator->currentPage() - 1) * $paginator->perPage() + $key + 1 }}</td>
                            @endif
                            @foreach($columnObjects as $column_obj)
                                <td>{!! $column_obj->render($row) !!}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>

                <tfoot>
                    <tr>
                        <td colspan="{{ count($columnObjects) + ($useSerialColumn ? 1 : 0) }}">
                            <div class="mx-1">
                                <div class="row mx-0">
                                    <div class="col-12 px-0 col-lg-8 text-center text-lg-left text-lg-start">
                                        {{ $paginator->render('grid_view::pagination') }}
                                    </div>
                                    <div class="col-12 px-0 col-lg-4 text-center text-lg-right text-lg-end">
                                        @if ($useFilters)
                                            <button id="grid_view_search_button" type="button" class="btn btn-primary">{{ $searchButtonLabel }}</button>
                                            <button id="grid_view_reset_button" type="button" class="btn btn-warning">{{ $resetButtonLabel }}</button>
                                        @endif
                                        @if (($checkboxesExist || $useSendButtonAnyway) && $paginator->count() > 0)
                                            <button type="submit" class="btn btn-danger">{{ $sendButtonLabel }}</button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                </tfoot>
                <input type="hidden" value="{!! csrf_token() !!}" name="_token">
            </form>
        </table>
        </div>
    </div>
</div>
<script type="text/javascript">
    document.addEventListener("DOMContentLoaded", function() {
        // Plain JavaScript, without jQuery: it works with Bootstrap 4 (jQuery is there) and Bootstrap 5 (no jQuery).
        var mainCheckbox = document.getElementById('grid_view_checkbox_main');
        if (mainCheckbox) {
            mainCheckbox.addEventListener('click', function (event) {
                Array.prototype.forEach.call(document.querySelectorAll('input[role="grid-view-checkbox-item"]'), function (item) {
                    item.checked = event.target.checked;
                });
            });
        }

        var searchButton = document.getElementById('grid_view_search_button');
        if (searchButton) {
            searchButton.addEventListener('click', function () {
                var form = document.getElementById('grid_view_filters_form');
                // requestSubmit() fires "submit" event handlers, as jQuery submit() did. Old browsers have only submit().
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            });
        }

        // Clickable rows ("rowUrl" option). Clicks on links, buttons and form fields inside a row keep their own behavior.
        Array.prototype.forEach.call(document.querySelectorAll('tr[data-grid-view-row-url]'), function (row) {
            row.addEventListener('click', function (event) {
                if (event.target.closest('a, button, input, select, textarea, label')) {
                    return;
                }
                var url = row.getAttribute('data-grid-view-row-url');
                if (event.ctrlKey || event.metaKey) {
                    window.open(url, '_blank');
                } else {
                    window.location.href = url;
                }
            });
        });

        var resetButton = document.getElementById('grid_view_reset_button');
        if (resetButton) {
            resetButton.addEventListener('click', function () {
                Array.prototype.forEach.call(document.querySelectorAll('input[role="grid-view-filter-item"]'), function (item) {
                    item.value = '';
                });
                Array.prototype.forEach.call(document.querySelectorAll('select[role="grid-view-filter-item"]'), function (item) {
                    item.selectedIndex = 0;
                });
            });
        }
    });
</script>