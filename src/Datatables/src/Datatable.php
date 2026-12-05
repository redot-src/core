<?php

namespace Redot\Datatables;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Traits\Macroable;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Redot\Datatables\Attributes\ResetPage;
use Redot\Datatables\Columns\Column;
use Redot\Datatables\Traits\InheritsPropertyAttributes;
use Redot\Datatables\Traits\WithActions;
use Redot\Datatables\Traits\WithExports;
use Redot\Datatables\Traits\WithFilters;
use Redot\Datatables\Traits\WithSearch;
use Redot\Datatables\Traits\WithSorts;
use Redot\Toastify\Concerns\InteractsWithToastify;

abstract class Datatable extends Component
{
    use InheritsPropertyAttributes;
    use InteractsWithToastify;
    use Macroable;
    use WithActions;
    use WithExports;
    use WithFilters;
    use WithPagination;
    use WithSearch;
    use WithSorts;

    /**
     * Unique identifier for the datatable.
     */
    #[Locked]
    public string $id;

    /**
     * Model bound to the datatable.
     */
    protected string $model;

    /**
     * The default per page options.
     */
    #[Locked]
    public array $perPageOptions = [5, 10, 25, 50, 100, 250, 500];

    /**
     * The default per page value.
     */
    #[Url]
    #[ResetPage]
    public int $perPage = 10;

    /**
     * The per page value declared by the datatable class, accepted
     * even when it is not listed in the per page options.
     */
    protected int $defaultPerPage;

    /**
     * Set the datatable maximum height.
     */
    #[Locked]
    public string $height = 'auto';

    /**
     * Determine if the datatable has a sticky header.
     */
    #[Locked]
    public bool $stickyHeader = true;

    /**
     * Determine if the datatable is bordered.
     */
    #[Locked]
    public bool $bordered = true;

    /**
     * Set the datatable empty message.
     */
    #[Locked]
    public ?string $emptyMessage = null;

    /**
     * Create a new datatable instance.
     */
    public function __construct()
    {
        $this->id ??= uniqid('datatable-');
        $this->emptyMessage ??= __('redot::datatables.empty');
        $this->defaultPerPage = $this->perPage;

        // Set the PDF adapter and options
        $this->pdfTemplate ??= config('redot.datatables.export.pdf.template');
        $this->pdfAdapter ??= config('redot.datatables.export.pdf.adapter');
        $this->pdfOptions = array_merge(config('redot.datatables.export.pdf.options') ?? [], $this->pdfOptions);

        // Set the allowed export formats
        if (! isset($this->allowedExports)) {
            $this->allowedExports = array_keys(array_filter(config('redot.datatables.export') ?? [], fn ($export) => $export['enabled']));
        }
    }

    /**
     * Get the query source of the datatable.
     */
    public function query(): Builder
    {
        if (isset($this->model)) {
            return app($this->model)->query();
        }

        throw new Exceptions\ResourceNotFoundException('Resource not found. Please set the model property in your datatable class.');
    }

    /**
     * Get the columns for the datatable.
     */
    abstract public function columns(): array;

    /**
     * Get the pagination view.
     */
    public function paginationView(): string
    {
        return 'redot::datatables.pagination.default';
    }

    /**
     * Refresh the datatable.
     */
    public function refresh(): void
    {
        $this->resetPage();
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('redot::datatables.datatable', $this->viewData());
    }

    /**
     * Get the view parameters.
     */
    protected function viewData(): array
    {
        if ($this->perPage !== $this->defaultPerPage && ! in_array($this->perPage, $this->perPageOptions, true)) {
            $this->perPage = $this->defaultPerPage;
        }

        $columns = $this->getVisibleColumns();
        $actions = $this->getVisibleActions();
        $bulkActions = $this->getVisibleBulkActions();
        $filters = $this->filters();

        // Build the query and get the rows
        $rows = $this->buildQuery($filters)->paginate($this->perPage);

        return [
            'columns' => $columns,
            'filters' => $filters,
            'actions' => $actions,
            'bulkActions' => $bulkActions,

            'colspan' => $this->getColspanForColumns($columns, $actions, count($bulkActions) > 0),
            'filtersOpen' => count($this->filtered) > 0,
            'resettable' => $this->filtered != $this->defaultFilters($filters),

            'filterable' => count($filters) > 0,
            'selectable' => count($bulkActions) > 0,
            'searchable' => count(array_filter($columns, fn (Column $column) => $column->searchable)) > 0,
            'exportable' => $this->exportable && count($this->allowedExports) > 0 && count(array_filter($columns, fn (Column $column) => $column->exportable)) > 0,

            'sorts' => $this->sorts(),
            'rows' => $rows,
        ];
    }

    /**
     * Get the visible columns.
     */
    protected function getVisibleColumns(): array
    {
        return array_filter($this->columns(), fn (Column $column) => $column->shouldRender());
    }

    /**
     * Get the colspan for the columns.
     */
    protected function getColspanForColumns(array $columns, array $actions, bool $selectable = false): int
    {
        $colspan = count(array_filter($columns, fn (Column $column) => $column->shouldRender()));

        // Add one for the selection column
        if ($selectable) {
            $colspan++;
        }

        // Add one for the actions column
        if (count($actions) > 0) {
            $colspan++;
        }

        return $colspan;
    }

    /**
     * Build the datatable query with filters, search, and sorting applied.
     */
    protected function buildQuery(?array $filters = null): Builder
    {
        $query = $this->query();

        $this->applyFilters($query, $filters ?? $this->filters());
        $this->applySearch($query);
        $this->applySorting($query);

        return $query;
    }
}
