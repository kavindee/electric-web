<div class="max-w-3xl">
    <h1 class="text-2xl font-semibold mb-1">Company Settings</h1>
    <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">This information appears on receipts, reports, and other printed documents.</p>

    <form wire:submit="save" class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden">

        {{-- Business Info --}}
        <div class="p-6 space-y-5">
            <h2 class="text-sm font-semibold text-gray-500 dark:text-gray-400">Business Info</h2>

            <div>
                <label class="block text-sm font-medium mb-1.5">Business Name</label>
                <input type="text" wire:model="business_name"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
                @error('business_name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium mb-1.5">Address</label>
                <textarea wire:model="address" rows="3"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none"></textarea>
                @error('address') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="border-t border-gray-200 dark:border-gray-700"></div>

        {{-- Items --}}
        <div class="p-6 space-y-3">
            <h2 class="text-sm font-semibold text-gray-500 dark:text-gray-400">Items</h2>
            <label class="flex items-start gap-3">
                <input type="checkbox" wire:model="barcode_enabled" class="mt-0.5 rounded border-gray-300 text-brand-blue focus:ring-brand-blue">
                <span>
                    <span class="block text-sm font-medium">Enable barcodes</span>
                    <span class="block text-sm text-gray-500 dark:text-gray-400">Turn off if the shop doesn't use barcodes. Items are then added and searched by name. Saved barcodes are kept.</span>
                </span>
            </label>
        </div>

        <div class="border-t border-gray-200 dark:border-gray-700"></div>

        {{-- Contact --}}
        <div class="p-6 space-y-5">
            <h2 class="text-sm font-semibold text-gray-500 dark:text-gray-400">Contact</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium mb-1.5">Phone</label>
                    <input type="text" wire:model="phone"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
                    @error('phone') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5">Email</label>
                    <input type="email" wire:model="email"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
                    @error('email') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium mb-1.5">Tax Registration No.</label>
                    <input type="text" wire:model="tax_registration_no"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
                    @error('tax_registration_no') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1.5">Currency Symbol</label>
                    <input type="text" wire:model="currency_symbol"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
                    @error('currency_symbol') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="border-t border-gray-200 dark:border-gray-700"></div>

        {{-- Branding --}}
        <div class="p-6 space-y-5">
            <h2 class="text-sm font-semibold text-gray-500 dark:text-gray-400">Branding</h2>

            <div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-2">Main Logo</p>
                <div class="flex items-center gap-4">
                    <div class="h-16 w-16 rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden flex items-center justify-center bg-gray-50 dark:bg-gray-900 shrink-0">
                        @if ($logo)
                            <img src="{{ $logo->temporaryUrl() }}" class="h-full w-full object-cover">
                        @elseif ($settings->logo_path)
                            <img src="{{ Storage::url($settings->logo_path) }}" class="h-full w-full object-cover">
                        @else
                            <span class="text-xs text-gray-400">No logo</span>
                        @endif
                    </div>

                    <div>
                        <label class="inline-flex items-center gap-2 text-sm font-medium border border-gray-300 dark:border-gray-600 rounded-lg px-3.5 py-2 cursor-pointer hover:border-brand-blue hover:text-brand-blue transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                            </svg>
                            Upload logo
                            <input type="file" wire:model="logo" accept="image/*" class="hidden">
                        </label>
                        <p class="text-xs text-gray-400 mt-1.5">PNG or JPG, up to 2MB. Used on A4 reports, invoices, and screens.</p>
                        <div wire:loading wire:target="logo" class="text-xs text-brand-blue mt-1">Uploading…</div>
                        @error('logo') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-2">Receipt Logo (thermal printer)</p>
                <div class="flex items-center gap-4">
                    <div class="h-16 w-16 rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden flex items-center justify-center bg-gray-50 dark:bg-gray-900 shrink-0">
                        @if ($receiptLogo)
                            <img src="{{ $receiptLogo->temporaryUrl() }}" class="h-full w-full object-cover">
                        @elseif ($settings->receipt_logo_path)
                            <img src="{{ Storage::url($settings->receipt_logo_path) }}" class="h-full w-full object-cover">
                        @else
                            <span class="text-xs text-gray-400">No logo</span>
                        @endif
                    </div>

                    <div>
                        <label class="inline-flex items-center gap-2 text-sm font-medium border border-gray-300 dark:border-gray-600 rounded-lg px-3.5 py-2 cursor-pointer hover:border-brand-blue hover:text-brand-blue transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                            </svg>
                            Upload receipt logo
                            <input type="file" wire:model="receiptLogo" accept="image/*" class="hidden">
                        </label>
                        <p class="text-xs text-gray-400 mt-1.5">Black &amp; white, transparent background works best for thermal paper.</p>
                        <div wire:loading wire:target="receiptLogo" class="text-xs text-brand-blue mt-1">Uploading…</div>
                        @error('receiptLogo') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Footer --}}
        <div class="border-t border-gray-200 dark:border-gray-700 px-6 py-4 bg-gray-50 dark:bg-gray-900/40 flex justify-end">
            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="save"
                class="bg-brand-blue text-white text-sm font-medium px-5 py-2.5 rounded-lg hover:opacity-90 disabled:opacity-50"
            >
                <span wire:loading.remove wire:target="save">Save Settings</span>
                <span wire:loading wire:target="save">Saving...</span>
            </button>
        </div>
    </form>

    <livewire:settings.reset-data />
</div>