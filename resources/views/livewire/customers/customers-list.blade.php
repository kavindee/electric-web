<div x-data="{ confirmOpen: false, confirmId: null, confirmName: '' }">
    <div class="flex-wrap gap-3 flex items-center justify-between mb-6">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Customers</h1>
        @can('create customers')
            <button type="button" wire:click="$dispatch('open-customer-form')" class="inline-flex items-center px-4 py-2 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90">
                + Add Customer
            </button>
        @endcan
    </div>

    <div class="mb-4">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search by name or phone..."
            class="w-full max-w-sm rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto">
        <table class="max-sm:whitespace-nowrap w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Name</th>
                    <th class="px-4 py-3 font-medium">Phone</th>
                    <th class="px-4 py-3 font-medium">Address</th>
                    <th class="px-4 py-3 font-medium text-right">Dues Balance</th>
                    <th class="px-4 py-3 font-medium w-24">Status</th>
                    <th class="px-4 py-3 font-medium w-16">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($customers as $customer)
                    <tr wire:key="customer-{{ $customer->id }}">
                        <td class="px-4 py-3">
                            <a href="{{ route('customers.show', $customer->id) }}" class="text-brand-blue hover:underline font-medium">{{ $customer->name }}</a>
                        </td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $customer->phone ?: '—' }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400 max-w-[220px] truncate" title="{{ $customer->address }}">
                            {{ $customer->address ?: '—' }}
                        </td>
                        <td class="px-4 py-3 text-right {{ $customer->dues_balance > 0 ? 'text-red-600 dark:text-red-400 font-medium' : 'text-gray-500 dark:text-gray-400' }}">
                            {{ number_format($customer->dues_balance, 2) }}
                        </td>
                        <td class="px-4 py-3">
                            @can('edit customers')
                                <button type="button" wire:click="toggleActive({{ $customer->id }})" wire:loading.attr="disabled" wire:target="toggleActive({{ $customer->id }})"
                                    class="relative inline-flex h-5 w-9 flex-shrink-0 items-center rounded-full transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-brand-blue focus:ring-offset-1 {{ $customer->is_active ? 'bg-green-500' : 'bg-gray-300 dark:bg-gray-600' }}"
                                    role="switch" aria-checked="{{ $customer->is_active ? 'true' : 'false' }}">
                                    <span class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow transition-transform duration-200 ease-in-out {{ $customer->is_active ? 'translate-x-[18px]' : 'translate-x-1' }}"></span>
                                </button>
                            @endcan
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            @can('edit customers')
                                <button type="button" wire:click="$dispatch('open-customer-form', { customerId: {{ $customer->id }} })" title="Edit Customer"
                                    class="inline-flex items-center justify-center h-8 w-8 rounded-lg text-gray-400 hover:text-brand-blue hover:bg-brand-blue/10 dark:text-gray-500 dark:hover:text-brand-blue transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </button>
                            @endcan
                            @can('delete customers')
                                <button type="button" @click="confirmId = {{ $customer->id }}; confirmName = '{{ addslashes($customer->name) }}'; confirmOpen = true" title="Delete Customer"
                                    class="inline-flex items-center justify-center h-8 w-8 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 dark:text-gray-500 dark:hover:text-red-400 transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">No customers yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $customers->links() }}</div>

    <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-4">
        <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="confirmOpen = false"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-sm overflow-hidden" @click.stop>
            <div class="px-6 py-5">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-2">Delete Customer</h2>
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

    <livewire:customers.customer-form />
</div>