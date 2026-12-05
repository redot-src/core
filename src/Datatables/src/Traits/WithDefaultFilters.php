<?php

namespace Redot\Datatables\Traits;

use Redot\Datatables\Filters\Filter;

trait WithDefaultFilters
{
    /**
     * Apply the filters' defaults the URL doesn't set, without each datatable calling it from its own mount.
     */
    public function mountWithDefaultFilters(): void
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
