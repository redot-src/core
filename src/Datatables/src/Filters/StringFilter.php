<?php

namespace Redot\Datatables\Filters;

use Illuminate\Database\Eloquent\Builder;

class StringFilter extends OperatorFilter
{
    /**
     * The filter's view.
     */
    public string $view = 'redot::datatables.filters.string';

    /**
     * Initialize the filter.
     */
    protected function init(): void
    {
        $this->operators = [
            'equals' => __('redot::datatables.filters.string.equals'),
            'not_equals' => __('redot::datatables.filters.string.not_equals'),
            'contains' => __('redot::datatables.filters.string.contains'),
            'not_contains' => __('redot::datatables.filters.string.not_contains'),
            'starts_with' => __('redot::datatables.filters.string.starts_with'),
            'not_starts_with' => __('redot::datatables.filters.string.not_starts_with'),
            'ends_with' => __('redot::datatables.filters.string.ends_with'),
            'not_ends_with' => __('redot::datatables.filters.string.not_ends_with'),
        ];
    }

    /**
     * Apply the given operator constraint to the query column.
     */
    protected function applyOperator(Builder $query, string $column, string $operator, mixed $value): void
    {
        match ($operator) {
            'equals' => $this->applyEquals($query, $column, $value),
            'not_equals' => $this->applyEquals($query, $column, $value, true),
            'contains' => $query->whereLike($column, "%$value%"),
            'not_contains' => $query->whereNotLike($column, "%$value%"),
            'starts_with' => $query->whereLike($column, "$value%"),
            'not_starts_with' => $query->whereNotLike($column, "$value%"),
            'ends_with' => $query->whereLike($column, "%$value"),
            'not_ends_with' => $query->whereNotLike($column, "%$value"),
            default => null,
        };
    }

    /**
     * Compare the whole column with the value. PostgreSQL compares by case and can't compare JSON columns,
     * so there the column is matched as text, ignoring case.
     */
    protected function applyEquals(Builder $query, string $column, mixed $value, bool $not = false): void
    {
        if ($query->getConnection()->getDriverName() !== 'pgsql') {
            $query->where($column, $not ? '!=' : '=', $value);

            return;
        }

        $value = addcslashes((string) $value, '\\%_');

        $query->whereLike($column, $value, not: $not);
    }
}
