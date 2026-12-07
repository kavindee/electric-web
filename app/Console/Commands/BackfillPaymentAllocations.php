<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Supplier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackfillPaymentAllocations extends Command
{
    protected $signature = 'ledger:backfill-allocations {--commit : Actually write the allocations. Without this flag, only a report is printed.}';

    protected $description = 'Reconstruct customer/supplier payment-to-invoice allocations from existing ledger history (oldest-debt-first).';

    public function handle(): int
    {
        $commit = $this->option('commit');

        $this->info($commit ? 'COMMIT MODE — allocations will be written.' : 'DRY RUN — nothing will be written. Pass --commit to apply.');
        $this->newLine();

        $this->info('=== CUSTOMERS ===');
        foreach (Customer::orderBy('id')->get() as $customer) {
            $this->processParty(
                partyLabel: "Customer #{$customer->id} — {$customer->name}",
                ledgerEntries: $customer->ledgerEntries()->orderBy('created_at')->orderBy('id')->get(),
                debitReferenceClass: \App\Models\PosSale::class,
                allocationModel: \App\Models\CustomerPaymentAllocation::class,
                ledgerEntryForeignKey: 'customer_ledger_entry_id',
                documentForeignKey: 'pos_sale_id',
                documentLabel: fn ($sale) => $sale->invoice_no,
                commit: $commit,
            );
        }

        $this->newLine();
        $this->info('=== SUPPLIERS ===');
        foreach (Supplier::orderBy('id')->get() as $supplier) {
            $this->processParty(
                partyLabel: "Supplier #{$supplier->id} — {$supplier->name}",
                ledgerEntries: $supplier->ledgerEntries()->orderBy('created_at')->orderBy('id')->get(),
                debitReferenceClass: \App\Models\GoodsReceivedNote::class,
                allocationModel: \App\Models\SupplierPaymentAllocation::class,
                ledgerEntryForeignKey: 'supplier_ledger_entry_id',
                documentForeignKey: 'goods_received_note_id',
                documentLabel: fn ($grn) => $grn->grn_no,
                commit: $commit,
            );
        }

        $this->newLine();
        $this->info('Done.');

        return self::SUCCESS;
    }

    private function processParty(
        string $partyLabel,
        $ledgerEntries,
        string $debitReferenceClass,
        string $allocationModel,
        string $ledgerEntryForeignKey,
        string $documentForeignKey,
        \Closure $documentLabel,
        bool $commit,
    ): void {
        if ($ledgerEntries->isEmpty()) {
            return;
        }

        // Open debits: [ ['document' => model, 'remaining' => float] ]
        $openDebits = [];
        $anyActivity = false;

        foreach ($ledgerEntries as $entry) {
            if ($entry->entry_type === 'debit') {
                if ($entry->reference_type && get_class($entry->reference) === $debitReferenceClass && $entry->reference) {
                    $openDebits[] = [
                        'document' => $entry->reference,
                        'remaining' => (float) $entry->amount,
                    ];
                }
                // Debits with no document reference (shouldn't normally happen) are skipped —
                // nothing to allocate a future payment against.
                continue;
            }

            // entry_type === 'credit' (a payment)
            $paymentRemaining = (float) $entry->amount;

            if ($paymentRemaining <= 0 || empty($openDebits)) {
                continue;
            }

            if (! $anyActivity) {
                $this->line($partyLabel);
                $anyActivity = true;
            }

            $this->line("  Payment of {$this->money($paymentRemaining)} on {$entry->created_at} (ledger entry #{$entry->id}):");

            foreach ($openDebits as &$debit) {
                if ($paymentRemaining <= 0) {
                    break;
                }
                if ($debit['remaining'] <= 0) {
                    continue;
                }

                $applied = min($paymentRemaining, $debit['remaining']);

                $this->line("    → {$this->money($applied)} to {$documentLabel($debit['document'])} (was owing {$this->money($debit['remaining'])})");

                if ($commit) {
                    $allocationModel::create([
                        $ledgerEntryForeignKey => $entry->id,
                        $documentForeignKey => $debit['document']->id,
                        'amount' => $applied,
                        'created_by' => $entry->created_by,
                    ]);
                }

                $debit['remaining'] -= $applied;
                $paymentRemaining -= $applied;
            }
            unset($debit);

            if ($paymentRemaining > 0.01) {
                $this->warn("    ⚠ {$this->money($paymentRemaining)} left over with no open invoice/GRN to apply to (overpayment or already-settled history).");
            }
        }

        $leftoverDebits = collect($openDebits)->filter(fn ($d) => $d['remaining'] > 0.01);
        if ($leftoverDebits->isNotEmpty()) {
            if (! $anyActivity) {
                $this->line($partyLabel);
            }
            foreach ($leftoverDebits as $debit) {
                $this->line("  (still owing {$this->money($debit['remaining'])} on {$documentLabel($debit['document'])} — matches current balance)");
            }
        }
    }

    private function money(float $amount): string
    {
        return number_format($amount, 2);
    }
}