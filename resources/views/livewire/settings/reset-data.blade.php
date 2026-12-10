<div>
    @role('Super Admin')
        <div class="mt-8 bg-white dark:bg-gray-800 border border-red-300 dark:border-red-800 rounded-xl p-6">
            <h2 class="text-sm font-semibold text-red-600 dark:text-red-400 mb-1">Reset data</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
                Permanently deletes sales, purchases, stock, items, customers, suppliers and all money records, and sets account balances to zero.
                Company settings, users and roles are kept. <strong>This cannot be undone</strong>, so back up the database first.
            </p>

            @if (! $open)
                <button type="button" wire:click="show" class="px-4 py-2 text-sm font-medium text-red-600 border border-red-300 dark:border-red-800 rounded-lg hover:bg-red-50 dark:hover:bg-red-900/20">
                    Reset all data...
                </button>
            @else
                <form wire:submit="resetData" class="space-y-4 max-w-sm">
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Your password</label>
                        <input type="password" wire:model="password" autocomplete="current-password"
                            class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3.5 py-2.5 text-sm focus:border-red-500 focus:ring-1 focus:ring-red-500 outline-none">
                        @error('password') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1.5">Type RESET to confirm</label>
                        <input type="text" wire:model="confirmation" autocomplete="off"
                            class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3.5 py-2.5 text-sm focus:border-red-500 focus:ring-1 focus:ring-red-500 outline-none">
                        @error('confirmation') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <button type="submit" wire:loading.attr="disabled" wire:target="resetData" class="px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-lg hover:bg-red-700 disabled:opacity-50">
                            <span wire:loading.remove wire:target="resetData">Permanently reset data</span>
                            <span wire:loading wire:target="resetData">Resetting...</span>
                        </button>
                        <button type="button" wire:click="cancel" class="px-4 py-2 text-sm font-medium text-gray-600 dark:text-gray-300 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">
                            Cancel
                        </button>
                    </div>
                </form>
            @endif
        </div>
    @endrole
</div>
