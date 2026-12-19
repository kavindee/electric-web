<?php

namespace App\Livewire\Purchasing;

use App\Models\Account;
use App\Models\GoodsReceivedNote;
use App\Models\GrnItem;
use App\Models\CompanySettings;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Unit;
use App\Services\ActivityLogService;
use Illuminate\Validation\Rule;
use App\Models\Supplier;
use App\Services\AccountTransactionService;
use App\Services\StockMovementService;
use App\Services\SupplierLedgerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

class GrnCreate extends Component
{
    public string $supplierId = '';
    public string $receivedDate;
    public string $paymentStatus = 'paid';
    public string $paidAmount = '';
    public string $accountId = '';
    public string $note = '';

    public string $itemSearch = '';
    public array $lines = [];

    public function mount(): void
    {
        $this->authorize('create grn');
        $this->receivedDate = now()->format('Y-m-d');
    }

    public function clearErrors(): void
    {
        $this->resetErrorBag();
    }

    /**
     * Create a new item from the GRN screen. Stock starts at 0: this GRN adds it.
     * Returns the item so the page can list it and add it to the note.
     */
    public function quickAddItem(array $data): array
    {
        $this->authorize('create items');

        $rules = [
            'name' => 'required|string|max:255',
            'item_category_id' => 'required|exists:item_categories,id',
            'unit_id' => 'required|exists:units,id',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
        ];

        if (CompanySettings::barcodesEnabled()) {
            $rules['barcode'] = ['required', 'string', 'max:255', Rule::unique('items', 'barcode')->whereNull('deleted_at')];
        }

        $validated = Validator::make($data, $rules, [
            'barcode.unique' => "The barcode '" . ($data['barcode'] ?? '') . "' is already assigned to another item.",
        ])->validate();

        $item = Item::create($validated + [
            'reorder_level' => 0,
            'is_active' => true,
            'created_by' => auth()->id(),
        ]);

        app(ActivityLogService::class)->log(
            action: 'created',
            description: "Created item '{$item->name}' from the goods received screen",
            subject: $item,
        );

        return ['id' => $item->id, 'name' => $item->name, 'barcode' => $item->barcode];
    }

    public function getSearchResultsProperty()
    {
        if (strlen($this->itemSearch) < 1) {
            return collect();
        }

        return Item::where('is_active', true)
            ->where(function ($q) {
                $q->where('barcode', 'like', "%{$this->itemSearch}%")
                    ->orWhere('name', 'like', "%{$this->itemSearch}%");
            })
            ->limit(8)
            ->get();
    }

    public function addItem(int $itemId): void
    {
        $item = Item::findOrFail($itemId);

        if (isset($this->lines[$itemId])) {
            $this->lines[$itemId]['quantity']++;
        } else {
            $this->lines[$itemId] = [
                'name' => $item->name,
                'barcode' => $item->barcode,
                'quantity' => 1,
                'cost_price' => (float) $item->cost_price,
            ];
        }

        $this->itemSearch = '';
        $this->dispatch('item-added');
    }

    public function addFirstMatch(): void
    {
        $match = Item::where('is_active', true)->where('barcode', $this->itemSearch)->first();
        if (! $match) {
            $results = $this->searchResults;
            $match = $results->count() === 1 ? $results->first() : null;
        }
        if ($match) {
            $this->addItem($match->id);
        }
    }

    public function removeLine(int $itemId): void
    {
        unset($this->lines[$itemId]);
    }

    public function getGrandTotalProperty(): float
    {
        return collect($this->lines)->sum(fn ($line) => $line['quantity'] * $line['cost_price']);
    }

    public function save(): void
    {
        $this->authorize('create grn');

        $validated = Validator::make(
            [
                'supplier_id' => $this->supplierId,
                'received_date' => $this->receivedDate,
                'payment_status' => $this->paymentStatus,
                'paid_amount' => $this->paidAmount,
                'account_id' => $this->accountId,
            ],
            [
                'supplier_id' => 'required|exists:suppliers,id',
                'received_date' => 'required|date',
                'payment_status' => 'required|in:paid,credit,partial',
                'paid_amount' => 'nullable|numeric|min:0',
                'account_id' => 'required_unless:payment_status,credit|nullable|exists:accounts,id',
            ],
            [
                'account_id.required_unless' => 'Please select which account this payment came from.',
            ]
        )->validate();

        if (empty($this->lines)) {
            $this->addError('lines', 'Add at least one item line.');
            return;
        }

        $total = $this->grandTotal;

        if ($validated['payment_status'] === 'partial') {
            $paid = (float) ($validated['paid_amount'] ?? 0);
            if ($paid <= 0 || $paid >= $total) {
                $this->addError('paid_amount', 'For a partial payment, amount paid must be greater than 0 and less than the total.');
                return;
            }
        }

        $grn = DB::transaction(function () use ($validated, $total) {
            $paidAmount = match ($validated['payment_status']) {
                'paid' => $total,
                'credit' => 0,
                'partial' => (float) $validated['paid_amount'],
            };
            $dueAmount = $total - $paidAmount;

            $grn = GoodsReceivedNote::create([
                'grn_no' => 'PENDING',
                'supplier_id' => $validated['supplier_id'],
                'payment_status' => $validated['payment_status'],
                'total_amount' => $total,
                'paid_amount' => $paidAmount,
                'due_amount' => $dueAmount,
                'received_by' => auth()->id(),
                'received_date' => $validated['received_date'],
                'note' => $this->note ?: null,
            ]);

            $grn->update(['grn_no' => 'GRN-' . str_pad($grn->id, 6, '0', STR_PAD_LEFT)]);

            foreach ($this->lines as $itemId => $line) {
                $item = Item::findOrFail($itemId);
                $lineTotal = $line['quantity'] * $line['cost_price'];

                GrnItem::create([
                    'grn_id' => $grn->id,
                    'item_id' => $itemId,
                    'quantity' => $line['quantity'],
                    'cost_price' => $line['cost_price'],
                    'line_total' => $lineTotal,
                ]);

                app(StockMovementService::class)->record(
                    item: $item,
                    type: 'supplier_receipt',
                    quantityChange: $line['quantity'],
                    sourceable: $grn,
                    note: "Received via {$grn->grn_no}",
                    createdBy: auth()->id(),
                );

                if ((float) $item->cost_price !== (float) $line['cost_price']) {
                    $item->update(['cost_price' => $line['cost_price']]);
                }
            }

            if ($paidAmount > 0) {
                $account = Account::findOrFail($validated['account_id']);
                app(AccountTransactionService::class)->record(
                    account: $account,
                    direction: 'out',
                    amount: $paidAmount,
                    transactionable: $grn,
                    description: "GRN {$grn->grn_no} — {$grn->supplier->name}" . ($validated['payment_status'] === 'partial' ? ' (partial payment)' : ''),
                    createdBy: auth()->id(),
                );
            }

            if ($dueAmount > 0) {
                $supplier = Supplier::findOrFail($validated['supplier_id']);
                app(SupplierLedgerService::class)->record(
                    supplier: $supplier,
                    entryType: 'debit',
                    amount: $dueAmount,
                    reference: $grn,
                    note: "GRN {$grn->grn_no}",
                    createdBy: auth()->id(),
                );
            }

            return $grn;
        });

        $this->dispatch('toast', message: "GRN {$grn->grn_no} created successfully.");
        $this->redirect(route('purchasing.grn.show', $grn->id), navigate: false);
    }

    public function render()
    {
        return view('livewire.purchasing.grn-create', [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'accounts' => Account::orderBy('id')->get(),
            'items' => Item::where('is_active', true)->orderBy('name')->get(),
            'categories' => ItemCategory::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'units' => Unit::orderBy('name')->get(['id', 'name', 'short_code']),
        ]);
    }
}