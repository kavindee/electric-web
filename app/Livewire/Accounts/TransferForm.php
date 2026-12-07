<?php

namespace App\Livewire\Accounts;

use App\Models\Account;
use App\Services\AccountTransactionService;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

class TransferForm extends Component
{
    public string $fromAccountId = '';
    public string $toAccountId = '';
    public string $amount = '';
    public string $reason = '';
    public string $note = '';

    public function mount(): void
    {
        $this->authorize('transfer accounts');
    }

    public function submit(): void
    {
        $this->authorize('transfer accounts');

        $validated = Validator::make(
            [
                'fromAccountId' => $this->fromAccountId,
                'toAccountId' => $this->toAccountId,
                'amount' => $this->amount,
                'reason' => $this->reason,
            ],
            [
                'fromAccountId' => 'required|exists:accounts,id|different:toAccountId',
                'toAccountId' => 'required|exists:accounts,id',
                'amount' => 'required|numeric|min:0.01',
                'reason' => 'required|string|max:255',
            ],
            [
                'fromAccountId.different' => 'From and To accounts must be different.',
            ]
        )->validate();

        $from = Account::findOrFail($validated['fromAccountId']);
        $to = Account::findOrFail($validated['toAccountId']);

        app(AccountTransactionService::class)->transfer(
            from: $from,
            to: $to,
            amount: (float) $validated['amount'],
            reason: $validated['reason'],
            note: $this->note ?: null,
            createdBy: auth()->id(),
        );

        $this->dispatch('toast', message: "Transferred {$validated['amount']} from {$from->name} to {$to->name}.");
        $this->redirect(route('accounts.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.accounts.transfer-form', [
            'accounts' => Account::orderBy('id')->get(),
        ]);
    }
}