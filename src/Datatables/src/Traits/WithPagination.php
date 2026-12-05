<?php

namespace Redot\Datatables\Traits;

use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\WithPagination as LivewirePagination;
use Redot\Datatables\Attributes\ResetPage;

trait WithPagination
{
    use LivewirePagination;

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
     * Fall back to the declared per page value when the current one isn't allowed.
     */
    protected function validatePerPage(): void
    {
        if ($this->perPage !== $this->defaultPerPage && ! in_array($this->perPage, $this->perPageOptions, true)) {
            $this->perPage = $this->defaultPerPage;
        }
    }
}
