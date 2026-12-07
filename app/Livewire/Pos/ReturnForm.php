<?php

namespace App\Livewire\Pos;

use App\Models\PosReturn;
use App\Models\PosReturnItem;
use App\Models\PosSale;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

class ReturnForm extends Component
{
    public PosSale $sale;
    public array $returnQty = []; // pos_sale_item_id => qty
    public string $reason = '';

    public function mount(PosSale $sale): void
    {
        $this->authorize('initiate return');
        $this->sale = $sale->load('items.item');

        foreach ($this->sale->items as $line) {
            $this->returnQty[$line->id] = 0;
        }
    }

    public function getAlreadyReturnedProperty(): array
    {
        // Sum of quantity_returned per pos_sale_item_id across all NON-rejected returns for this sale
        return PosReturnItem::whereHas('return', function ($q) {
                $q->where('pos_sale_id', $this->sale->id)->where('status', '!=', 'rejected');
            })
            ->selectRaw('pos_sale_item_id, SUM(quantity_returned) as total')
            ->groupBy('pos_sale_item_id')
            ->pluck('total', 'pos_sale_item_id')
            ->toArray();
    }

    public function getRefundPreviewProperty(): float
    {
        $total = 0;
        foreach ($this->sale->items as $line) {
            $qty = (int) ($this->returnQty[$line->id] ?? 0);
            if ($qty > 0) {
                $unitRefund = $line->quantity > 0 ? $line->line_total / $line->quantity : 0;
                $total += $unitRefund * $qty;
            }
        }
        return round($total, 2);
    }

    public function submit(): void
    {
        $this->authorize('initiate return');

        Validator::make(
            ['reason' => $this->reason],
            ['reason' => 'required|string|max:1000']
        )->validate();

        $alreadyReturned = $this->alreadyReturned;
        $linesToReturn = [];

        foreach ($this->sale->items as $line) {
            $qty = (int) ($this->returnQty[$line->id] ?? 0);
            if ($qty <= 0) continue;

            $maxReturnable = $line->quantity - ($alreadyReturned[$line->id] ?? 0);
            if ($qty > $maxReturnable) {
                $this->addError('returnQty', "Cannot return more than {$maxReturnable} of {$line->item->name}.");
                return;
            }
            $linesToReturn[$line->id] = $qty;
        }

        if (empty($linesToReturn)) {
            $this->addError('returnQty', 'Select at least one item and quantity to return.');
            return;
        }

        $return = DB::transaction(function () use ($linesToReturn) {
            $return = PosReturn::create([
                'pos_sale_id' => $this->sale->id,
                'return_no' => 'PENDING',
                'status' => 'pending_approval',
                'requested_by' => auth()->id(),
                'reason' => $this->reason,
                'total_refund_amount' => $this->refundPreview,
            ]);

            $return->update(['return_no' => 'RET-' . str_pad($return->id, 6, '0', STR_PAD_LEFT)]);

            foreach ($this->sale->items as $line) {
                $qty = $linesToReturn[$line->id] ?? 0;
                if ($qty <= 0) continue;

                $unitRefund = $line->quantity > 0 ? $line->line_total / $line->quantity : 0;

                PosReturnItem::create([
                    'pos_return_id' => $return->id,
                    'pos_sale_item_id' => $line->id,
                    'quantity_returned' => $qty,
                    'refund_amount' => round($unitRefund * $qty, 2),
                ]);
            }

            return $return;
        });

        $this->dispatch('toast', message: "Return {$return->return_no} submitted for approval.");
        $this->redirect(route('pos.sales.show', $this->sale->id), navigate: false);
    }

    public function render()
    {
        return view('livewire.pos.return-form', [
            'alreadyReturned' => $this->alreadyReturned,
        ]);
    }
}