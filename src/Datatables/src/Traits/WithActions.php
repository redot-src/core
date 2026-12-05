<?php

namespace Redot\Datatables\Traits;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Redot\Datatables\Actions\Action;
use Redot\Datatables\Actions\ActionGroup;
use Redot\Datatables\Actions\BulkAction;
use Redot\Datatables\Datatable;
use Redot\Datatables\Exceptions\InvalidActionException;
use Throwable;

/**
 * @mixin Datatable
 */
trait WithActions
{
    /**
     * Get the actions for the datatable.
     */
    public function actions(): array
    {
        return [];
    }

    /**
     * Get the bulk actions for the datatable.
     */
    public function bulkActions(): array
    {
        return [];
    }

    /**
     * Run an inline action against a row.
     */
    public function runAction(string $name, mixed $key): mixed
    {
        $row = $this->queryIncludingTrashed()->find($key);

        if (! $row) {
            throw new InvalidActionException("Row [$key] not found.");
        }

        $action = $this->findActionByName($name, $row);

        if (! $action || ! $action->callback) {
            throw new InvalidActionException("Action [$name] not found.");
        }

        if (! $action->shouldRender($row)) {
            throw new InvalidActionException("Action [$name] is not available for this row.");
        }

        return $this->invoke($action, $row);
    }

    /**
     * Run a bulk action against the selected rows.
     *
     * The selection lives in the browser so ticking a checkbox never hits the
     * server, which means the keys arrive here as untrusted client input.
     */
    public function runBulkAction(string $name, array $keys = []): mixed
    {
        $action = $this->findBulkActionByName($name);

        if (! $action || ! $action->callback) {
            throw new InvalidActionException("Bulk action [$name] not found.");
        }

        $records = $this->getSelectedRecords($keys);

        if ($records->isEmpty() || ! $action->shouldRender($records)) {
            throw new InvalidActionException("Bulk action [$name] is not available for the selected rows.");
        }

        return $this->invoke($action, $records, onSuccess: fn () => $this->clearSelection());
    }

    /**
     * Invoke an action's callback, routing the outcome through its
     * success and failure callbacks.
     */
    protected function invoke(Action $action, mixed $subject, ?Closure $onSuccess = null): mixed
    {
        try {
            $result = call_user_func($action->callback, $subject, $this);

            if ($action->successCallback) {
                call_user_func($action->successCallback, $subject, $result, $this);
            }

            if ($onSuccess) {
                $onSuccess($result);
            }

            return $result;
        } catch (Throwable $exception) {
            if (! $action->failureCallback) {
                throw $exception;
            }

            call_user_func($action->failureCallback, $subject, $exception, $this);

            return null;
        }
    }

    /**
     * Find an action by its unique name.
     */
    protected function findActionByName(string $name, Model $row): ?Action
    {
        foreach ($this->actions() as $action) {
            if ($action->isActionGroup) {
                if ($action->shouldRender($row) && ($found = $action->find($name))) {
                    return $found;
                }

                continue;
            }

            if ($action->name === $name) {
                return $action;
            }
        }

        return null;
    }

    /**
     * Find a bulk action by its unique name.
     */
    protected function findBulkActionByName(string $name): ?BulkAction
    {
        foreach ($this->bulkActions() as $action) {
            if ($action->name === $name) {
                return $action;
            }
        }

        return null;
    }

    /**
     * Clear the row selection held by the browser.
     */
    protected function clearSelection(): void
    {
        $this->js('selected = []');
    }

    /**
     * Get the selected rows, scoped to the datatable query.
     */
    protected function getSelectedRecords(array $keys): Collection
    {
        $keys = array_values(array_unique(array_map('strval', array_filter($keys, 'is_scalar'))));

        if ($keys === []) {
            return new Collection;
        }

        return $this->queryIncludingTrashed()->whereKey($keys)->get();
    }

    /**
     * Get the base query including soft-deleted rows when the model supports them.
     */
    protected function queryIncludingTrashed(): Builder
    {
        $query = $this->query();

        if (in_array(SoftDeletes::class, class_uses_recursive($query->getModel()), true)) {
            $query->withTrashed();
        }

        return $query;
    }

    /**
     * Get the visible actions, groups are copied so the originals stay untouched.
     */
    protected function getVisibleActions(): array
    {
        $actions = array_map(function (Action|ActionGroup $action) {
            if ($action->isActionGroup) {
                $visible = array_filter($action->actions, fn (Action $action) => $action->visible);

                return $action->visible && count($visible) > 0 ? $action->withActions($visible) : null;
            }

            return $action->visible ? $action : null;
        }, $this->actions());

        return array_filter($actions);
    }

    /**
     * Get the visible bulk actions.
     */
    protected function getVisibleBulkActions(): array
    {
        return array_filter($this->bulkActions(), fn (BulkAction $action) => $action->visible);
    }
}
