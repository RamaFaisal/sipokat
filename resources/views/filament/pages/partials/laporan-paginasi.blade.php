@if ($paginator->total() > 0)
    <div class="mt-4 border-t border-gray-100 pt-4 dark:border-gray-800">
        <x-filament::pagination
            :paginator="$paginator"
            :page-options="$this->pilihanPerHalaman()"
            current-page-option-property="perPage"
        />
    </div>
@endif
