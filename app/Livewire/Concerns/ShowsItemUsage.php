<?php

namespace App\Livewire\Concerns;

use App\Models\CompanySettings;
use App\Models\Item;

trait ShowsItemUsage
{
    /**
     * Items that point at a unit or category, including inactive and deleted
     * ones: their rows still reference it, so they also block deletion.
     */
    protected function usageOf(string $column, int $id): array
    {
        $query = Item::withTrashed()->where($column, $id);
        $total = (clone $query)->count();
        $barcodes = CompanySettings::barcodesEnabled();
        $canViewItems = auth()->user()->can('view items');

        $items = $query->orderByRaw('deleted_at is not null')->orderBy('name')->limit(50)->get()
            ->map(function (Item $item) use ($barcodes, $canViewItems) {
                $status = $item->trashed() ? 'Deleted' : ($item->is_active ? 'Active' : 'Inactive');

                $url = null;
                if ($canViewItems && ! $item->trashed()) {
                    $url = route('inventory.items', array_filter([
                        'search' => $item->name,
                        'showInactive' => $item->is_active ? null : 1,
                    ]));
                }

                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'barcode' => $barcodes ? $item->barcode : null,
                    'status' => $status,
                    'url' => $url,
                ];
            })
            ->all();

        return ['total' => $total, 'items' => $items];
    }
}
