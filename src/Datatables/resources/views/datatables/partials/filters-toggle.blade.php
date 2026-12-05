<button type="button" :class="{ 'active': filtersOpen }" class="btn btn-icon" x-on:click="toggleFilters()">
    <i class="ti ti-filter"></i>
</button>

@if ($resettable)
    <button type="button" class="btn btn-icon" wire:click="resetFilters">
        <i class="ti ti-x"></i>
    </button>
@endif
