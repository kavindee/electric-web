<?php

namespace App\Livewire\Customers;

use App\Models\Customer;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\On;
use Livewire\Component;
use App\Services\ActivityLogService;

class CustomerForm extends Component
{
    public bool $showModal = false;
    public ?int $editingId = null;
    public string $name = '';
    public string $phone = '';
    public string $address = '';
    public string $note = '';
    public string $context = 'full'; // 'full' shows Address/Note, 'quick' (POS) hides them

    #[On('open-customer-form')]
    public function open(?int $customerId = null, string $context = 'full'): void
    {
        $this->resetValidation();
        $this->editingId = $customerId;
        $this->context = $context;

        if ($customerId) {
            $this->authorize('edit customers');
            $customer = Customer::findOrFail($customerId);
            $this->name = $customer->name;
            $this->phone = $customer->phone;
            $this->address = $customer->address ?? '';
            $this->note = $customer->note ?? '';
        } else {
            $this->authorize('create customers');
            $this->reset(['name', 'phone', 'address', 'note']);
        }

        $this->showModal = true;
    }

    public function close(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->authorize($this->editingId ? 'edit customers' : 'create customers');

        $validated = Validator::make(
            [
                'name' => $this->name,
                'phone' => $this->phone,
                'address' => $this->address,
                'note' => $this->note,
            ],
            [
                'name' => 'required|string|max:255',
                'phone' => 'nullable|string|max:50',
                'address' => 'nullable|string|max:1000',
                'note' => 'nullable|string|max:1000',
            ]
        )->validate();

        // Quick-add (POS) never sends address/note — keep them null rather than empty strings
        if ($this->context === 'quick') {
            $validated['address'] = null;
            $validated['note'] = null;
        } else {
            $validated['address'] = $validated['address'] ?: null;
            $validated['note'] = $validated['note'] ?: null;
        }

        if ($this->editingId) {
            $customer = Customer::findOrFail($this->editingId);
            $before = $customer->only(['name', 'phone', 'address', 'note']);
            $customer->update($validated);

            app(ActivityLogService::class)->log(
                action: 'updated',
                description: "Updated customer '{$customer->name}'",
                subject: $customer,
                changes: ['before' => $before, 'after' => $validated],
            );
        } else {
            $validated['is_active'] = true;
            $validated['dues_balance'] = 0;
            $customer = Customer::create($validated);

            app(ActivityLogService::class)->log(
                action: 'created',
                description: "Created customer '{$customer->name}'",
                subject: $customer,
            );
        }

        $this->showModal = false;
        $this->dispatch('customer-saved', customerId: $customer->id, customerName: $customer->name);
        $this->dispatch('toast', message: $this->editingId ? 'Customer updated.' : 'Customer added.');
    }

    public function render()
    {
        return view('livewire.customers.customer-form');
    }
}