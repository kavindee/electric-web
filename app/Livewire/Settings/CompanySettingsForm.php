<?php

namespace App\Livewire\Settings;

use App\Models\CompanySettings;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use App\Services\ActivityLogService;

#[Layout('components.layouts.app')]
class CompanySettingsForm extends Component
{
    use WithFileUploads;

    public CompanySettings $settings;

    public string $business_name = '';
    public ?string $address = null;
    public ?string $phone = null;
    public ?string $email = null;
    public ?string $tax_registration_no = null;
    public string $currency_symbol = 'Rs.';
    public bool $barcode_enabled = true;

    public $logo = null; // new upload, temporary
    public $receiptLogo = null; // new upload, temporary — black & white version for thermal receipts

    public function mount()
    {
        $this->settings = CompanySettings::firstOrCreate([], [
            'business_name' => 'PS Auto Care',
            'currency_symbol' => 'Rs.',
        ]);

        $this->business_name = $this->settings->business_name;
        $this->address = $this->settings->address;
        $this->phone = $this->settings->phone;
        $this->email = $this->settings->email;
        $this->tax_registration_no = $this->settings->tax_registration_no;
        $this->currency_symbol = $this->settings->currency_symbol;
        $this->barcode_enabled = $this->settings->barcode_enabled ?? true;
    }

    public function save()
    {
        $validated = $this->validate([
            'business_name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'tax_registration_no' => 'nullable|string|max:100',
            'currency_symbol' => 'required|string|max:10',
            'barcode_enabled' => 'boolean',
            'logo' => 'nullable|image|max:2048',
            'receiptLogo' => 'nullable|image|max:2048',
        ]);

        $before = $this->settings->only([
            'business_name', 'address', 'phone', 'email', 'tax_registration_no', 'currency_symbol', 'barcode_enabled',
        ]);

        if ($this->logo) {
            if ($this->settings->logo_path) {
                \Storage::disk('public')->delete($this->settings->logo_path);
            }
            $validated['logo_path'] = $this->logo->store('logos', 'public');
        }

        if ($this->receiptLogo) {
            if ($this->settings->receipt_logo_path) {
                \Storage::disk('public')->delete($this->settings->receipt_logo_path);
            }
            $validated['receipt_logo_path'] = $this->receiptLogo->store('logos', 'public');
        }

        unset($validated['logo'], $validated['receiptLogo']);
        $validated['updated_by'] = auth()->id();

        $this->settings->update($validated);

        $after = collect($validated)->only([
            'business_name', 'address', 'phone', 'email', 'tax_registration_no', 'currency_symbol', 'barcode_enabled',
        ])->toArray();

        $logoNote = '';
        if ($this->logo) $logoNote .= ' (logo updated)';
        if ($this->receiptLogo) $logoNote .= ' (receipt logo updated)';

        app(ActivityLogService::class)->log(
            action: 'updated',
            description: 'Updated company settings' . $logoNote,
            subject: $this->settings,
            changes: ['before' => $before, 'after' => $after],
        );

        $this->dispatch('toast', message: 'Company settings saved successfully.');
    }

    public function render()
    {
        return view('livewire.settings.company-settings-form');
    }
}