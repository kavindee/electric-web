<?php

namespace App\Livewire\Expenses;

use App\Models\Account;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\AccountTransactionService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ExpensesList extends Component
{
    use WithPagination;

    // A filter changed: go back to page 1, otherwise a page that no longer exists shows an empty table.
    public function updated(string $property): void
    {
        if (in_array($property, ['filterCategoryId', 'fromDate', 'toDate'], true)) {
            $this->resetPage();
        }
    }

    // --- Filters (URL-bound, same pattern as Items search) ---
    #[Url]
    public ?int $filterCategoryId = null;

    #[Url]
    public ?string $fromDate = null;

    #[Url]
    public ?string $toDate = null;

    // --- Form fields ---
    public ?int $expense_category_id = null;
    public ?int $account_id = null;
    public ?float $amount = null; // nullable float — avoids the TypeError-on-empty-field bug
    public string $description = '';
    public ?string $expense_date = null;

    public function mount(): void
    {
        $this->authorize('view expenses');
    }

    public function resetForm(): void
    {
        $this->expense_category_id = null;
        $this->account_id = null;
        $this->amount = null;
        $this->description = '';
        $this->expense_date = now()->toDateString();
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->authorize('create expenses');

        $validated = $this->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
            'account_id' => 'required|exists:accounts,id',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:1000',
            'expense_date' => 'required|date',
        ]);

        DB::transaction(function () use ($validated) {
            $expense = Expense::create([
                'expense_category_id' => $validated['expense_category_id'],
                'account_id' => $validated['account_id'],
                'amount' => $validated['amount'],
                'description' => $validated['description'] ?: null,
                'expense_date' => $validated['expense_date'],
                'created_by' => auth()->id(),
            ]);

            $account = Account::findOrFail($validated['account_id']);

            app(AccountTransactionService::class)->record(
                account: $account,
                direction: 'out',
                amount: (float) $validated['amount'],
                transactionable: $expense,
                description: $validated['description'] ?: 'Expense: ' . $expense->category->name,
                createdBy: auth()->id(),
            );
        });

        $this->dispatch('expense-saved');
        $this->dispatch('toast', message: 'Expense recorded.');
        $this->resetForm();
    }

    public function render()
    {
        $expenses = Expense::query()
            ->with(['category', 'account', 'createdBy'])
            ->when($this->filterCategoryId, fn ($q) => $q->where('expense_category_id', $this->filterCategoryId))
            ->when($this->fromDate, fn ($q) => $q->whereDate('expense_date', '>=', $this->fromDate))
            ->when($this->toDate, fn ($q) => $q->whereDate('expense_date', '<=', $this->toDate))
            ->latest('expense_date')
            ->latest('id')
            ->paginate(15);

        return view('livewire.expenses.expenses-list', [
            'expenses' => $expenses,
            'categories' => ExpenseCategory::orderBy('name')->get(),
            'accounts' => Account::orderBy('name')->get(),
        ]);
    }
}