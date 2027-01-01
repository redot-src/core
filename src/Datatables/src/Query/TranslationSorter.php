<?php

namespace Redot\Datatables\Query;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class TranslationSorter
{
    /**
     * Determine if the column holds a translation per locale.
     */
    public static function supports(Builder $query, string $column): bool
    {
        $model = $query->getModel();

        return method_exists($model, 'isTranslatableAttribute') && $model->isTranslatableAttribute($column);
    }

    /**
     * Sort the query by the column's translation in the current locale, ignoring case.
     */
    public static function apply(Builder $query, string $column, string $direction): void
    {
        $translation = $query->getGrammar()->wrap($column . '->' . app()->getLocale());

        $query->orderBy(DB::raw("LOWER({$translation})"), $direction);
    }
}
