<?php

namespace Redot\Datatables\Traits;

use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Redot\Datatables\Attributes\ResetPage;
use Redot\Datatables\Columns\Column;
use Redot\Datatables\Datatable;

/**
 * @mixin Datatable
 */
trait WithSearch
{
    /**
     * Search term for the datatable.
     */
    #[Url(as: 'q')]
    #[ResetPage]
    public string $search = '';

    /**
     * Apply global search to the query.
     */
    protected function applySearch(Builder $query): void
    {
        if ($this->search === '') {
            return;
        }

        $columns = array_filter($this->columns(), fn (Column $column) => $column->searchable);

        if ($columns === []) {
            return;
        }

        $query->where(function (Builder $query) use ($columns) {
            foreach ($columns as $column) {
                $column->applySearch($query, $this->search);
            }
        });
    }
}
