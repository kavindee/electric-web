<div
    x-data="{
        open: false,
        editingId: null,
        submitting: false,
        confirmOpen: false,
        confirmId: null,
        confirmName: '',
        importOpen: false,
        importResultsOpen: false,
        form: { name: '', phone: '', email: '', address: '' },
        openCreate() {
            $wire.clearErrors();
            this.editingId = null;
            this.form = { name: '', phone: '', email: '', address: '' };
            this.open = true;
        },
        openEdit(supplier) {
            $wire.clearErrors();
            this.editingId = supplier.id;
            this.form = {
                name: supplier.name,
                phone: supplier.phone,
                email: supplier.email,
                address: supplier.address,
            };
            this.open = true;
        },
        close() { $wire.clearErrors(); this.open = false; this.submitting = false; },
        submit() {
            if (this.submitting) return;
            this.submitting = true;
            $wire.save(this.form, this.editingId).finally(() => {
                this.submitting = false;
            });
        }
    }"
    @supplier-saved.window="close()"
    @import-finished.window="importOpen = false; importResultsOpen = true"
>
    <div class="flex-wrap gap-3 flex items-center justify-between mb-6">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Suppliers</h1>
        <div class="flex items-center gap-2 flex-wrap">
            @can('import suppliers')
                <button type="button" @click="importOpen = true" class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                    Import
                </button>
            @endcan
            <button type="button" wire:click="exportExcel" class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                Export
            </button>
            @can('create suppliers')
                <button type="button" @click="openCreate()" class="inline-flex items-center px-4 py-2 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90 focus:outline-none focus:ring-2 focus:ring-brand-blue focus:ring-offset-2">
                    + Add Supplier
                </button>
            @endcan
        </div>
    </div>

    <div class="mb-4">
        <input
            type="text"
            wire:model.live.debounce.300ms="search"
            placeholder="Search by name or phone..."
            class="w-full max-w-sm rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none"
        >
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto">
        <table class="max-sm:whitespace-nowrap w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Name</th>
                    <th class="px-4 py-3 font-medium">Phone</th>
                    <th class="px-4 py-3 font-medium">Email</th>
                    <th class="px-4 py-3 font-medium text-right">Dues Balance</th>
                    <th class="px-4 py-3 font-medium w-24">Status</th>
                    <th class="px-4 py-3 font-medium w-16">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($suppliers as $supplier)
                    <tr wire:key="supplier-{{ $supplier->id }}">
                        <td class="px-4 py-3">
                            <a href="{{ route('suppliers.show', $supplier->id) }}" class="text-brand-blue hover:underline font-medium">
                                {{ $supplier->name }}
                            </a>
                        </td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $supplier->phone ?: '—' }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $supplier->email ?: '—' }}</td>
                        <td class="px-4 py-3 text-right {{ $supplier->dues_balance > 0 ? 'text-red-600 dark:text-red-400 font-medium' : 'text-gray-500 dark:text-gray-400' }}">
                            {{ number_format($supplier->dues_balance, 2) }}
                        </td>
                        <td class="px-4 py-3">
                            @can('edit suppliers')
                                <button type="button" wire:click="toggleActive({{ $supplier->id }})" wire:loading.attr="disabled" wire:target="toggleActive({{ $supplier->id }})"
                                    class="relative inline-flex h-5 w-9 flex-shrink-0 items-center rounded-full transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-brand-blue focus:ring-offset-1 {{ $supplier->is_active ? 'bg-green-500' : 'bg-gray-300 dark:bg-gray-600' }}"
                                    role="switch" aria-checked="{{ $supplier->is_active ? 'true' : 'false' }}">
                                    <span class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow transition-transform duration-200 ease-in-out {{ $supplier->is_active ? 'translate-x-[18px]' : 'translate-x-1' }}"></span>
                                </button>
                            @endcan
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            @can('edit suppliers')
                                <button type="button" @click="openEdit(@js($supplier))" title="Edit Supplier"
                                    class="inline-flex items-center justify-center h-8 w-8 rounded-lg text-gray-400 hover:text-brand-blue hover:bg-brand-blue/10 dark:text-gray-500 dark:hover:text-brand-blue transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </button>
                            @endcan
                            @can('delete suppliers')
                                <button type="button" @click="confirmId = {{ $supplier->id }}; confirmName = '{{ addslashes($supplier->name) }}'; confirmOpen = true" title="Delete Supplier"
                                    class="inline-flex items-center justify-center h-8 w-8 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 dark:text-gray-500 dark:hover:text-red-400 transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-400">No suppliers yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $suppliers->links() }}
    </div>

    {{-- Add/Edit Modal --}}
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-4">
        <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="close()"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100" x-text="editingId ? 'Edit Supplier' : 'Add Supplier'"></h2>
                <button type="button" @click="close()" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg p-1 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>
            </div>
            <form @submit.prevent="submit()" class="px-6 py-5 space-y-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Name</label>
                    <input type="text" x-model="form.name" autofocus
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition"
                        placeholder="e.g. ABC Auto Parts">
                    @error('name') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Phone <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input type="text" x-model="form.phone"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition"
                        placeholder="e.g. 077 1234567">
                    @error('phone') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Email <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input type="email" x-model="form.email"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition"
                        placeholder="supplier@example.com">
                    @error('email') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Address <span class="text-gray-400 font-normal">(optional)</span></label>
                    <textarea x-model="form.address" rows="2"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition resize-none"></textarea>
                    @error('address') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div class="flex justify-end gap-3 pt-3 border-t border-gray-100 dark:border-gray-700 -mx-6 px-6 pb-1">
                    <button type="button" @click="close()" class="px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition">Cancel</button>
                    <button type="submit" :disabled="submitting" :class="submitting ? 'opacity-50 cursor-not-allowed' : ''" class="px-5 py-2.5 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90 shadow-sm transition">
                        <span x-show="!submitting">Save</span>
                        <span x-show="submitting">Saving...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Delete Confirmation Modal --}}
    <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-4">
        <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="confirmOpen = false"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-sm overflow-hidden" @click.stop>
            <div class="px-6 py-5">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-2">Delete Supplier</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Delete <span class="font-medium text-gray-700 dark:text-gray-300" x-text="confirmName"></span>? This can't be undone.
                </p>
            </div>
            <div class="flex justify-end gap-3 px-6 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50">
                <button type="button" @click="confirmOpen = false" class="px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition">Cancel</button>
                <button type="button" @click="$wire.delete(confirmId); confirmOpen = false"
                    class="px-5 py-2.5 bg-red-600 text-white text-sm font-medium rounded-lg hover:bg-red-700 shadow-sm transition">
                    Delete
                </button>
            </div>
        </div>
    </div>

    {{-- Import Modal --}}
    <div x-show="importOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-4">
        <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="importOpen = false"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-md overflow-hidden" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Import Suppliers</h2>
                <button type="button" @click="importOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg p-1 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>
            </div>
            <div class="px-6 py-5 space-y-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Upload an .xlsx file with Name, Phone, Email, and Address columns. Rows with names that already exist will be skipped and reported.
                </p>
                <button type="button" wire:click="downloadTemplate" class="text-brand-blue hover:underline text-sm font-medium">
                    Download template
                </button>
                <div>
                    <input type="file" wire:model="importFile" accept=".xlsx,.xls" class="block w-full text-sm text-gray-600 dark:text-gray-300 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-brand-blue/10 file:text-brand-blue file:text-sm file:font-medium hover:file:bg-brand-blue/20">
                    @error('importFile') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                    <div wire:loading wire:target="importFile" class="text-xs text-gray-400 mt-1.5">Uploading...</div>
                </div>
            </div>
            <div class="flex justify-end gap-3 px-6 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50">
                <button type="button" @click="importOpen = false" class="px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition">Cancel</button>
                <button type="button" wire:click="importExcel" wire:loading.attr="disabled" wire:target="importExcel" class="px-5 py-2.5 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90 shadow-sm transition disabled:opacity-50">
                    <span wire:loading.remove wire:target="importExcel">Import</span>
                    <span wire:loading wire:target="importExcel">Importing...</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Import Results Modal --}}
    <div x-show="importResultsOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-4">
        <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="importResultsOpen = false"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Import Results</h2>
                <button type="button" @click="importResultsOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg p-1 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>
            </div>
            <div class="px-6 py-5 space-y-4 max-h-[60vh] overflow-y-auto">
                <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg px-4 py-3">
                    <p class="text-sm text-green-800 dark:text-green-300 font-medium">
                        {{ $importResults['imported'] ?? 0 }} supplier(s) imported successfully.
                    </p>
                </div>
                @if (! empty($importResults['skipped']))
                    <div>
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            {{ count($importResults['skipped']) }} row(s) skipped:
                        </p>
                        <div class="border border-gray-200 dark:border-gray-700 rounded-lg divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach ($importResults['skipped'] as $skip)
                                <div class="px-4 py-2.5 text-sm">
                                    <span class="font-medium text-gray-700 dark:text-gray-200">Row {{ $skip['row'] }}:</span>
                                    <span class="text-red-600 dark:text-red-400">{{ $skip['reason'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
            <div class="flex justify-end px-6 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50">
                <button type="button" @click="importResultsOpen = false" class="px-5 py-2.5 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90 shadow-sm transition">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>