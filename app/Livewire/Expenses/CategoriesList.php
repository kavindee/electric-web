<?php

namespace App\Livewire\Expenses;

use App\Models\ExpenseCategory;
use Livewire\Component;
use Livewire\WithPagination;
use App\Services\ActivityLogService;

class CategoriesList extends Component
{
    use WithPagination;

    public ?int $editingId = null;
    public string $name = '';

    public function mount(): void
    {
        $this->authorize('manage expense categories');
    }

    public function edit(int $id): void
    {
        $category = ExpenseCategory::findOrFail($id);
        $this->editingId = $category->id;
        $this->name = $category->name;
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->authorize('manage expense categories');

        $validated = $this->validate([
            'name' => 'required|string|max:255|unique:expense_categories,name,' . ($this->editingId ?? 'NULL'),
        ]);

        if ($this->editingId) {
            $category = ExpenseCategory::findOrFail($this->editingId);
            $before = $category->only(['name']);
            $category->update($validated);

            app(ActivityLogService::class)->log(
                action: 'updated',
                description: "Updated expense category '{$category->name}'",
                subject: $category,
                changes: ['before' => $before, 'after' => $validated],
            );

            $message = 'Category updated.';
        } else {
            $category = ExpenseCategory::create($validated);

            app(ActivityLogService::class)->log(
                action: 'created',
                description: "Created expense category '{$category->name}'",
                subject: $category,
            );

            $message = 'Category added.';
        }

        $this->dispatch('category-saved');
        $this->dispatch('toast', message: $message);
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $this->authorize('manage expense categories');

        $category = ExpenseCategory::findOrFail($id);

        if ($category->expenses()->exists()) {
            $this->dispatch('toast', message: 'Cannot delete — this category has expenses recorded against it.');
            return;
        }

        $name = $category->name;

        app(ActivityLogService::class)->log(
            action: 'deleted',
            description: "Deleted expense category '{$name}'",
            subject: $category,
        );

        $category->delete();
        $this->dispatch('toast', message: 'Category deleted.');
    }

    public function render()
    {
        return view('livewire.expenses.categories-list', [
            'categories' => ExpenseCategory::orderBy('name')->paginate(15),
        ]);
    }
}