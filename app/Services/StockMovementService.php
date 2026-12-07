<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Item;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class StockMovementService
{
    /**
     * Record a stock movement and update the item's cached current_stock.
     * This is the ONLY place current_stock should ever be modified —
     * per the Schema doc's rule that stock is never edited directly.
     *
     * @throws InsufficientStockException if the movement would drive stock negative
     */
    public function record(
        Item $item,
        string $type,
        int $quantityChange,
        ?Model $sourceable = null,
        ?string $note = null,
        ?int $createdBy = null,
    ): StockMovement {
        return DB::transaction(function () use ($item, $type, $quantityChange, $sourceable, $note, $createdBy) {
            // Lock the row to prevent a race condition if two movements
            // hit the same item at the same instant (e.g. a sale and an
            // adjustment happening simultaneously).
            $lockedItem = Item::where('id', $item->id)->lockForUpdate()->firstOrFail();

            $quantityBefore = $lockedItem->current_stock;
            $quantityAfter = $quantityBefore + $quantityChange;

            if ($quantityAfter < 0) {
                throw new InsufficientStockException(
                    "Cannot reduce '{$lockedItem->name}' by " . abs($quantityChange) .
                    " — only {$quantityBefore} in stock."
                );
            }

            $movement = StockMovement::create([
                'item_id' => $lockedItem->id,
                'type' => $type,
                'quantity_change' => $quantityChange,
                'quantity_before' => $quantityBefore,
                'quantity_after' => $quantityAfter,
                'sourceable_type' => $sourceable?->getMorphClass(),
                'sourceable_id' => $sourceable?->getKey(),
                'note' => $note,
                'created_by' => $createdBy ?? auth()->id(),
            ]);

            $lockedItem->update(['current_stock' => $quantityAfter]);

            return $movement;
        });
    }
}