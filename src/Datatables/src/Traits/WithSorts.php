<?php

namespace Redot\Datatables\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Redot\Datatables\Columns\Column;
use Redot\Datatables\Datatable;
use Redot\Datatables\SortState;

/**
 * @mixin Datatable
 */
trait WithSorts
{
    /**
     * Sort state for the datatable (`title,-age`; a leading `-` is descending).
     */
    #[Url(as: 'sort')]
    public string $sortColumn = '';

    /**
     * Sort the datatable by the given column.
     *
     * Clicking a column cycles unsorted → asc → desc → unsorted and
     * replaces any existing sort. Shift-click appends a column and
     * cycles that key in place.
     */
    public function sort(?string $column = null, bool $append = false): void
    {
        $state = SortState::fromString($this->sortColumn);

        $state = match (true) {
            $column === null => SortState::empty(),
            $append => $state->cycleAppend($column),
            default => $state->cycle($column),
        };

        $this->sortColumn = $state->toString();
    }

    /**
     * Get the active sorts keyed by column name.
     */
    protected function sorts(): Collection
    {
        return SortState::fromString($this->sortColumn)->all();
    }

    /**
     * Apply sorting to the query, falling back to the primary key descending.
     */
    protected function applySorting(Builder $query): void
    {
        $columns = collect($this->columns());
        $applied = false;

        foreach ($this->sorts() as $name => $direction) {
            $column = $columns->first(fn (Column $column) => $column->sortable && $column->name === $name);

            if ($column) {
                $column->applySort($query, $direction);
                $applied = true;
            }
        }

        if (! $applied) {
            $query->orderBy($query->getModel()->getKeyName(), 'desc');
        }
    }
}
