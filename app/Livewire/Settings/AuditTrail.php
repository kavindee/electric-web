<?php

namespace App\Livewire\Settings;

use App\Models\AccountSettlement;
use App\Models\AccountTransaction;
use App\Models\CustomerLedgerEntry;
use App\Models\DayEndReconciliation;
use App\Models\Expense;
use App\Models\GoodsReceivedNote;
use App\Models\PosReturn;
use App\Models\PosSale;
use App\Models\StockMovement;
use App\Models\SupplierLedgerEntry;
use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;
use App\Models\ActivityLog;

class AuditTrail extends Component
{
    #[Url]
    public ?string $fromDate = null;

    #[Url]
    public ?string $toDate = null;

    #[Url]
    public ?int $userId = null;

    #[Url]
    public ?string $actionFilter = null;

    public function mount(): void
    {
        $this->authorize('view audit trail');
        $this->fromDate = $this->fromDate ?: now()->toDateString();
        $this->toDate = $this->toDate ?: now()->toDateString();
    }

    protected function inRange($query, string $column = 'created_at')
    {
        return $query
            ->whereDate($column, '>=', $this->fromDate)
            ->whereDate($column, '<=', $this->toDate);
    }

    protected function events(): Collection
    {
        $events = collect();

        // Stock movements
        $this->inRange(StockMovement::query())
            ->with(['item', 'createdBy'])
            ->get()
            ->each(function ($m) use (&$events) {
                $events->push([
                    'timestamp' => $m->created_at,
                    'user' => $m->createdBy->name ?? '—',
                    'action' => 'Stock ' . str_replace('_', ' ', $m->type),
                    'description' => "{$m->item->name}: " . ($m->quantity_change >= 0 ? '+' : '') . $m->quantity_change . " ({$m->quantity_before} → {$m->quantity_after})",
                ]);
            });

        // Account transactions
        $this->inRange(AccountTransaction::query())
            ->with(['account', 'createdBy'])
            ->get()
            ->each(function ($t) use (&$events) {
                $events->push([
                    'timestamp' => $t->created_at,
                    'user' => $t->createdBy->name ?? '—',
                    'action' => 'Money ' . $t->direction,
                    'description' => "{$t->account->name}: " . number_format($t->amount, 2) . ($t->description ? " — {$t->description}" : ''),
                ]);
            });

        // Customer ledger
        $this->inRange(CustomerLedgerEntry::query())
            ->with(['customer', 'createdBy', 'allocations.sale'])
            ->get()
            ->each(function ($e) use (&$events) {
                $allocationNote = $e->allocations->isNotEmpty()
                    ? ' [' . $e->allocations->map(fn ($a) => ($a->sale->invoice_no ?? '?') . ': ' . number_format($a->amount, 2))->implode(', ') . ']'
                    : '';

                $events->push([
                    'timestamp' => $e->created_at,
                    'user' => $e->createdBy->name ?? '—',
                    'action' => $e->entry_type === 'debit' ? 'Customer charged' : 'Customer paid',
                    'description' => "{$e->customer->name}: " . number_format($e->amount, 2) . ($e->note ? " — {$e->note}" : '') . $allocationNote,
                ]);
            });

        // Supplier ledger
        $this->inRange(SupplierLedgerEntry::query())
            ->with(['supplier', 'createdBy', 'allocations.grn'])
            ->get()
            ->each(function ($e) use (&$events) {
                $allocationNote = $e->allocations->isNotEmpty()
                    ? ' [' . $e->allocations->map(fn ($a) => ($a->grn->grn_no ?? '?') . ': ' . number_format($a->amount, 2))->implode(', ') . ']'
                    : '';

                $events->push([
                    'timestamp' => $e->created_at,
                    'user' => $e->createdBy->name ?? '—',
                    'action' => $e->entry_type === 'debit' ? 'Supplier billed' : 'Supplier paid',
                    'description' => "{$e->supplier->name}: " . number_format($e->amount, 2) . ($e->note ? " — {$e->note}" : '') . $allocationNote,
                ]);
            });

        // Generic activity log (supplier/customer/item/user edits, role permission changes, etc.)
        $this->inRange(ActivityLog::query())
            ->with('user')
            ->get()
            ->each(function ($log) use (&$events) {
                $events->push([
                    'timestamp' => $log->created_at,
                    'user' => $log->user->name ?? '—',
                    'action' => ucfirst($log->action),
                    'description' => $log->description,
                    'changes' => $log->changes,
                ]);
            });

        // Expenses
        $this->inRange(Expense::query())
            ->with(['category', 'createdBy'])
            ->get()
            ->each(function ($ex) use (&$events) {
                $events->push([
                    'timestamp' => $ex->created_at,
                    'user' => $ex->createdBy->name ?? '—',
                    'action' => 'Expense recorded',
                    'description' => "{$ex->category->name}: " . number_format($ex->amount, 2),
                ]);
            });

        // GRNs
        $this->inRange(GoodsReceivedNote::query())
            ->with(['supplier', 'receivedBy'])
            ->get()
            ->each(function ($g) use (&$events) {
                $events->push([
                    'timestamp' => $g->created_at,
                    'user' => $g->receivedBy->name ?? '—',
                    'action' => 'GRN created',
                    'description' => "{$g->grn_no} — {$g->supplier->name}: " . number_format($g->total_amount, 2),
                ]);
            });

        // POS sales
        $this->inRange(PosSale::withTrashed(), 'sale_date')
            ->with(['cashier', 'customer'])
            ->get()
            ->each(function ($s) use (&$events) {
                $events->push([
                    'timestamp' => $s->sale_date,
                    'user' => $s->cashier->name ?? '—',
                    'action' => 'Sale completed',
                    'description' => "{$s->invoice_no} — " . ($s->customer->name ?? 'Walk-in') . ": " . number_format($s->total_amount, 2),
                ]);
            });

        // POS returns (requested)
        $this->inRange(PosReturn::query())
            ->with(['sale', 'requestedBy'])
            ->get()
            ->each(function ($r) use (&$events) {
                $events->push([
                    'timestamp' => $r->created_at,
                    'user' => $r->requestedBy->name ?? '—',
                    'action' => 'Return requested',
                    'description' => "{$r->return_no} on {$r->sale->invoice_no}",
                ]);
            });

        // POS returns (approved/rejected) — separate event, different user/timestamp
        PosReturn::query()
            ->whereNotNull('approved_at')
            ->whereDate('approved_at', '>=', $this->fromDate)
            ->whereDate('approved_at', '<=', $this->toDate)
            ->with(['sale', 'approvedBy'])
            ->get()
            ->each(function ($r) use (&$events) {
                $events->push([
                    'timestamp' => $r->approved_at,
                    'user' => $r->approvedBy->name ?? '—',
                    'action' => 'Return ' . $r->status,
                    'description' => "{$r->return_no}: " . number_format($r->total_refund_amount, 2),
                ]);
            });

        // Settlements
        $this->inRange(AccountSettlement::query(), 'settled_at')
            ->with(['account', 'settledToAccount', 'settledBy'])
            ->get()
            ->each(function ($s) use (&$events) {
                $events->push([
                    'timestamp' => $s->settled_at,
                    'user' => $s->settledBy->name ?? '—',
                    'action' => 'Settlement',
                    'description' => "{$s->account->name} → {$s->settledToAccount->name}: " . number_format($s->total_amount, 2),
                ]);
            });

        // Day-end reconciliations
        $this->inRange(DayEndReconciliation::query())
            ->with('cashier')
            ->get()
            ->each(function ($d) use (&$events) {
                $events->push([
                    'timestamp' => $d->created_at,
                    'user' => $d->cashier->name ?? '—',
                    'action' => 'Day-end closed',
                    'description' => $d->business_date->format('d M Y') . ' — Variance: ' . number_format($d->variance, 2),
                ]);
            });

        if ($this->userId) {
            $events = $events->filter(fn ($e) => $e['user'] === User::find($this->userId)?->name);
        }

        if ($this->actionFilter) {
            $events = $events->filter(fn ($e) => $e['action'] === $this->actionFilter);
        }

        return $events->sortByDesc('timestamp')->values();
    }

    public function getAvailableActionsProperty(): array
    {
        return [
            'Login',
            'Logout',
            'Created',
            'Updated',
            'Stock supplier receipt',
            'Stock pos sale',
            'Stock pos return',
            'Stock stock adjustment',
            'Money in',
            'Money out',
            'Customer charged',
            'Customer paid',
            'Supplier billed',
            'Supplier paid',
            'Expense recorded',
            'GRN created',
            'Sale completed',
            'Price override',
            'Return requested',
            'Return approved',
            'Return rejected',
            'Settlement',
            'Day-end closed',
        ];
    }

    public function render()
    {
        $all = $this->events();

        $page = (int) request()->query('page', 1);
        $perPage = 30;
        $paginated = new \Illuminate\Pagination\LengthAwarePaginator(
            $all->forPage($page, $perPage),
            $all->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('livewire.settings.audit-trail', [
            'events' => $paginated,
            'users' => User::orderBy('name')->get(),
        ]);
    }
}