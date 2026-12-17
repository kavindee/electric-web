<?php

namespace App\Livewire\Pos;

use App\Exceptions\InsufficientStockException;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Item;
use App\Models\PosSale;
use App\Models\PosSaleItem;
use App\Services\AccountTransactionService;
use App\Services\CustomerLedgerService;
use App\Services\StockMovementService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\On;
use Livewire\Component;
use App\Services\ActivityLogService;

class PosScreen extends Component
{
    public string $itemSearch = '';
    public ?int $itemCategoryFilter = null;
    public int $resultLimit = 30; // grows as the cashier scrolls the item list
    public array $cart = []; // item_id => ['name','barcode','quantity','unit_price','discount_type','discount_value','max_stock']
    public array $qtyWarnings = [];

    public ?int $customerId = null;
    public string $customerSearch = '';

    public array $payments = []; // sequential list: ['account_id' => x, 'amount' => y]

    public string $billDiscountType = 'fixed'; // 'fixed' or 'percent'
    public $billDiscountValue = 0;

    public bool $confirmFullCredit = false;

    public function mount(): void
    {
        $this->authorize('access pos');
    }

    // --- Item search / cart ---

    public function getItemResultsProperty()
    {
        $query = Item::with('category')->where('is_active', true)->where('current_stock', '>', 0);

        if ($this->itemCategoryFilter) {
            $query->where('item_category_id', $this->itemCategoryFilter);
        }

        if (strlen($this->itemSearch) >= 1) {
            $query->where(function ($q) {
                $q->where('barcode', 'like', "%{$this->itemSearch}%")
                    ->orWhere('name', 'like', "%{$this->itemSearch}%");
            });
        }

        return $query->orderBy('name')->limit($this->resultLimit)->get();
    }

    public function loadMoreItems(): void
    {
        $this->resultLimit += 30;
    }

    public function updatedItemSearch(): void
    {
        $this->resultLimit = 30;
    }

    public function updatedItemCategoryFilter(): void
    {
        $this->resultLimit = 30;
    }

    public function addItem(int $itemId): void
    {
        $item = Item::findOrFail($itemId);

        if (isset($this->cart[$itemId])) {
            $this->cart[$itemId]['quantity']++;

            if ($this->cart[$itemId]['quantity'] > $item->current_stock) {
                $this->qtyWarnings[$itemId] = "Only {$item->current_stock} in stock.";
            } else {
                unset($this->qtyWarnings[$itemId]);
            }
        } else {
            $this->cart[$itemId] = [
                'name' => $item->name,
                'barcode' => $item->barcode,
                'quantity' => 1,
                'unit_price' => (float) $item->selling_price,
                'discount_type' => 'fixed',
                'discount_value' => 0,
                'discount_price' => $item->discount_price === null ? null : (float) $item->discount_price,
                'use_discount_price' => false,
                'max_stock' => $item->current_stock,
            ];
        }

        $this->itemSearch = '';
        $this->dispatch('item-added');
    }

    public function addFirstMatch(): void
    {
        $this->itemSearch = trim($this->itemSearch);

        // An empty box must never add an item just because only one is listed.
        if ($this->itemSearch === '') {
            return;
        }

        $match = Item::where('is_active', true)->where('current_stock', '>', 0)->where('barcode', $this->itemSearch)->first();
        if (! $match) {
            $results = $this->itemResults;
            $match = $results->count() === 1 ? $results->first() : null;
        }
        if ($match) {
            $this->addItem($match->id);
        }
    }

    public function removeItem($itemId): void
    {
        unset($this->cart[$itemId]);
        unset($this->qtyWarnings[$itemId]);
    }

        /**
     * Runs whenever a cart field changes. For quantity changes, clamp the
     * value using the item's CURRENT stock from the database (not the
     * max_stock snapshot, which can be stale or tampered with).
     */
    public function updatedCart($value, $key): void
    {
        $parts = explode('.', (string) $key);

        if (count($parts) !== 2 || $parts[1] !== 'quantity') {
            return;
        }

        $itemId = (int) $parts[0];

        if (! isset($this->cart[$itemId])) {
            return;
        }

        $item = Item::find($itemId);
        $stock = $item ? (int) $item->current_stock : 0;

        $qty = (int) $value;
        if ($qty < 1) {
            $qty = 1;
        }

        $this->cart[$itemId]['quantity'] = $qty;
        $this->cart[$itemId]['max_stock'] = $stock;

        if ($qty > $stock) {
            $this->qtyWarnings[$itemId] = "Only {$stock} in stock.";
        } else {
            unset($this->qtyWarnings[$itemId]);
        }
    }

    /**
     * Computed discount amount for a single cart line, respecting its
     * discount_type ('fixed' or 'percent'). Capped so a line can never
     * go negative, regardless of what was typed in.
     */
    public function lineDiscountAmount(array $line): float
    {
        $lineSubtotal = ($line['quantity'] ?? 0) * ($line['unit_price'] ?? 0);

        // The item's discount price replaces whatever is in the discount boxes.
        if (! empty($line['use_discount_price']) && isset($line['discount_price'])) {
            $amount = ($line['quantity'] ?? 0) * (($line['unit_price'] ?? 0) - $line['discount_price']);

            return round(min(max($amount, 0), $lineSubtotal), 2);
        }

        $type = $line['discount_type'] ?? 'fixed';
        $value = (float) ($line['discount_value'] ?? 0);

        $amount = $type === 'percent'
            ? $lineSubtotal * ($value / 100)
            : $value;

        return round(min(max($amount, 0), $lineSubtotal), 2);
    }

    public function getSubtotalProperty(): float
    {
        return collect($this->cart)->sum(fn ($l) => $l['quantity'] * $l['unit_price']);
    }

    public function getItemDiscountTotalProperty(): float
    {
        return round(collect($this->cart)->sum(fn ($line) => $this->lineDiscountAmount($line)), 2);
    }

    public function getSubtotalAfterItemDiscountsProperty(): float
    {
        return round($this->subtotal - $this->itemDiscountTotal, 2);
    }

    /**
     * Whole-bill discount, applied to what's left AFTER item-level
     * discounts (per your decision), capped so it can't exceed that amount.
     */
    public function getBillDiscountAmountProperty(): float
    {
        $base = $this->subtotalAfterItemDiscounts;
        $value = (float) ($this->billDiscountValue ?: 0);

        $amount = $this->billDiscountType === 'percent'
            ? $base * ($value / 100)
            : $value;

        return round(min(max($amount, 0), $base), 2);
    }

    public function getGrandTotalProperty(): float
    {
        return round($this->subtotalAfterItemDiscounts - $this->billDiscountAmount, 2);
    }

    public function getTotalPaidProperty(): float
    {
        return collect($this->payments)->sum(fn ($p) => (float) ($p['amount'] ?? 0));
    }

    public function getBalanceDueProperty(): float
    {
        return $this->grandTotal - $this->totalPaid;
    }

    // --- Customer ---

    public function getCustomerResultsProperty()
    {
        $query = Customer::where('is_active', true);

        if (strlen($this->customerSearch) >= 1) {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->customerSearch}%")
                    ->orWhere('phone', 'like', "%{$this->customerSearch}%");
            });
        }

        return $query->orderBy('name')->limit(12)->get();
    }

    public function selectCustomer(int $customerId): void
    {
        $this->customerId = $customerId;
        $this->customerSearch = '';
    }

    public function clearCustomer(): void
    {
        $this->customerId = null;
    }

    #[On('customer-saved')]
    public function onCustomerSaved($customerId, $customerName): void
    {
        $this->customerId = $customerId;
        $this->dispatch('toast', message: "Customer '{$customerName}' added and selected.");
    }

    // --- Payments ---

    public function addPaymentLine(): void
    {
        $this->payments[] = ['account_id' => '', 'amount' => ''];
    }

    public function removePaymentLine(int $index): void
    {
        unset($this->payments[$index]);
        $this->payments = array_values($this->payments);

        // If that was the last payment line, force re-confirmation
        // rather than silently keeping a stale "confirmed" checkbox state.
        if (empty($this->payments)) {
            $this->confirmFullCredit = false;
        }
    }

    // --- Complete sale ---

    public function completeSale(): void
    {
        $this->authorize('access pos');

        foreach ($this->cart as $itemId => $line) {
            $quantity = $line['quantity'] ?? null;

            if (! is_numeric($quantity) || (int) $quantity != $quantity || (int) $quantity < 1) {
                $this->addError('cart', "Invalid quantity for '{$line['name']}'. Quantity must be a whole number of at least 1.");
                return;
            }
        }

        if (empty($this->cart)) {
            $this->addError('cart', 'Add at least one item to the cart.');
            return;
        }

        // Price enforcement (NFR-6): users without the permission always sell
        // at the item's current list price, whatever the browser sent.
        // This must run BEFORE any totals are read below.
        if (! auth()->user()->can('override sale price')) {
            foreach ($this->cart as $itemId => $line) {
                $item = Item::find($itemId);

                if (! $item) {
                    $this->addError('cart', "An item in the cart no longer exists. Remove it and try again.");
                    return;
                }

                $this->cart[$itemId]['unit_price'] = (float) $item->selling_price;
            }
        }

        // The discount price always comes from the item, not from the browser.
        foreach ($this->cart as $itemId => $line) {
            if (empty($line['use_discount_price'])) {
                continue;
            }

            $price = Item::find($itemId)?->discount_price;
            $this->cart[$itemId]['discount_price'] = $price === null ? null : (float) $price;

            if ($price === null) {
                $this->addError('cart', "'{$line['name']}' no longer has a discount price. Untick it and try again.");
                return;
            }
        }

        $grandTotal = $this->grandTotal;
        $totalPaid = $this->totalPaid;
        $dueAmount = round($grandTotal - $totalPaid, 2);

        foreach ($this->payments as $i => $payment) {
            if (empty($payment['account_id']) || empty($payment['amount']) || $payment['amount'] <= 0) {
                $this->addError('payments', 'Each payment line needs an account and a positive amount.');
                return;
            }
        }

        if ($totalPaid > $grandTotal) {
            $this->addError('payments', 'Total paid cannot exceed the grand total.');
            return;
        }

        if (empty($this->payments) && ! $this->confirmFullCredit) {
            $this->addError('confirm_credit', 'Please confirm this is intentionally a full credit sale.');
            return;
        }

        if ($dueAmount > 0 && ! $this->customerId) {
            $this->addError('customer', 'A customer must be selected for credit sales (unpaid balance).');
            return;
        }

        $combinedDiscount = round($this->itemDiscountTotal + $this->billDiscountAmount, 2);

        // --- Distribute the bill discount proportionally across cart lines ---
        // so each line's discount_amount (and therefore line_total) reflects its
        // true post-discount price. This is what the return/refund math relies on.
        $billDiscountAmount = $this->billDiscountAmount;
        $postItemDiscountBase = $this->subtotalAfterItemDiscounts;
        $lineBillShares = [];

        if ($billDiscountAmount > 0 && $postItemDiscountBase > 0) {
            foreach ($this->cart as $itemId => $line) {
                $lineAfterItemDiscount = ($line['quantity'] * $line['unit_price']) - $this->lineDiscountAmount($line);
                $lineBillShares[$itemId] = round(($lineAfterItemDiscount / $postItemDiscountBase) * $billDiscountAmount, 2);
            }

            // Rounding correction: force the shares to sum exactly to the bill
            // discount by dumping any leftover cents onto the last line.
            $sumOfShares = array_sum($lineBillShares);
            $roundingDiff = round($billDiscountAmount - $sumOfShares, 2);
            if ($roundingDiff != 0) {
                $lastItemId = array_key_last($this->cart);
                $lineBillShares[$lastItemId] = round($lineBillShares[$lastItemId] + $roundingDiff, 2);
            }
        } else {
            foreach ($this->cart as $itemId => $line) {
                $lineBillShares[$itemId] = 0;
            }
        }

        try {
            $sale = DB::transaction(function () use ($grandTotal, $totalPaid, $dueAmount, $combinedDiscount, $lineBillShares) {
                $sale = PosSale::create([
                    'invoice_no' => 'PENDING',
                    'customer_id' => $this->customerId,
                    'cashier_id' => auth()->id(),
                    'subtotal' => $this->subtotal,
                    'discount_amount' => $combinedDiscount,
                    'total_amount' => $grandTotal,
                    'paid_amount' => $totalPaid,
                    'due_amount' => $dueAmount,
                    'status' => 'completed',
                    'sale_date' => now(),
                ]);

                $sale->update(['invoice_no' => 'INV-' . str_pad($sale->id, 6, '0', STR_PAD_LEFT)]);

                $priceChanges = [];

                foreach ($this->cart as $itemId => $line) {
                    $item = Item::findOrFail($itemId);

                    if (round((float) $line['unit_price'], 2) !== round((float) $item->selling_price, 2)) {
                        $priceChanges[$item->name] = [
                            'list' => number_format($item->selling_price, 2, '.', ''),
                            'sold' => number_format($line['unit_price'], 2, '.', ''),
                        ];
                    }
                    $itemLevelDiscount = $this->lineDiscountAmount($line);
                    $fullLineDiscount = round($itemLevelDiscount + $lineBillShares[$itemId], 2);
                    $lineTotal = ($line['quantity'] * $line['unit_price']) - $fullLineDiscount;

                    PosSaleItem::create([
                        'pos_sale_id' => $sale->id,
                        'item_id' => $itemId,
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['unit_price'],
                        'cost_price_at_sale' => $item->cost_price,
                        'discount_amount' => $fullLineDiscount,
                        'line_total' => $lineTotal,
                    ]);

                    app(StockMovementService::class)->record(
                        item: $item,
                        type: 'pos_sale',
                        quantityChange: -$line['quantity'],
                        sourceable: $sale,
                        note: "Sold via {$sale->invoice_no}",
                        createdBy: auth()->id(),
                    );
                }

                if (! empty($priceChanges)) {
                    $summary = collect($priceChanges)
                        ->map(fn ($p, $name) => "{$name} {$p['list']} → {$p['sold']}")
                        ->implode('; ');

                    app(ActivityLogService::class)->log(
                        action: 'price override',
                        description: "Sold at a changed price on {$sale->invoice_no}: {$summary}",
                        subject: $sale,
                        changes: [
                            'before' => collect($priceChanges)->map(fn ($p) => $p['list'])->all(),
                            'after' => collect($priceChanges)->map(fn ($p) => $p['sold'])->all(),
                        ],
                    );
                }

                foreach ($this->payments as $payment) {
                    $account = Account::findOrFail($payment['account_id']);
                    app(AccountTransactionService::class)->record(
                        account: $account,
                        direction: 'in',
                        amount: (float) $payment['amount'],
                        transactionable: $sale,
                        description: "Sale {$sale->invoice_no}",
                        createdBy: auth()->id(),
                    );
                }

                if ($dueAmount > 0) {
                    $customer = Customer::findOrFail($this->customerId);
                    app(CustomerLedgerService::class)->record(
                        customer: $customer,
                        entryType: 'debit',
                        amount: $dueAmount,
                        reference: $sale,
                        note: "Sale {$sale->invoice_no}",
                        createdBy: auth()->id(),
                    );
                }

                return $sale;
            });
        } catch (InsufficientStockException $e) {
            $this->addError('cart', $e->getMessage() . ' Please adjust the quantity and try again.');
            return;
        }

        $this->reset(['cart', 'customerId', 'payments', 'itemSearch', 'customerSearch', 'billDiscountType', 'billDiscountValue', 'confirmFullCredit']);
        $this->dispatch('sale-completed', saleId: $sale->id, invoiceNo: $sale->invoice_no);
    }

    public function render()
    {
        return view('livewire.pos.pos-screen', [
            'accounts' => Account::orderBy('name')->get(),
            'selectedCustomer' => $this->customerId ? Customer::find($this->customerId) : null,
            'itemCategories' => \App\Models\ItemCategory::where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}