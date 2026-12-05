<?php

namespace Redot\Datatables\Traits;

use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Redot\Datatables\Attributes\ResetPage;
use Redot\Datatables\Filters\Filter;

trait WithFilters
{
    /**
     * Filters values for the datatable.
     */
    #[Url(as: 'filter')]
    #[ResetPage]
    public array $filtered = [];

    /**
     * Get the filters for the datatable.
     */
    public function filters(): array
    {
        return [];
    }

    /**
     * Apply filters to the query.
     */
    protected function applyFilters(Builder $query, array $filters): void
    {
        [$global, $nested] = collect($filters)->partition(fn (Filter $filter) => $filter->global);

        foreach ($global as $filter) {
            $filter->applyTo($query, $this->filtered[$filter->index] ?? null);
        }

        if ($nested->isNotEmpty()) {
            $query->where(function (Builder $query) use ($nested) {
                foreach ($nested as $filter) {
                    $filter->applyTo($query, $this->filtered[$filter->index] ?? null);
                }
            });
        }
    }

    /**
     * Apply the filters' defaults the URL doesn't set, without each datatable calling it from its own mount.
     */
    public function mountWithFilters(): void
    {
        foreach ($this->defaultFilters() as $index => $default) {
            if (! array_key_exists($index, $this->filtered)) {
                $this->filtered[$index] = $default;
            }
        }
    }

    /**
     * Reset the filters to their defaults.
     */
    public function resetFilters(): void
    {
        $this->filtered = $this->defaultFilters();
    }

    /**
     * Get the filters' default values keyed by their index.
     *
     * @param  array<int, Filter>|null  $filters
     * @return array<string, mixed>
     */
    protected function defaultFilters(?array $filters = null): array
    {
        $defaults = [];

        foreach ($filters ?? $this->filters() as $filter) {
            if ($filter->default !== null) {
                $defaults[$filter->index] = $filter->default;
            }
        }

        return $defaults;
    }
}
