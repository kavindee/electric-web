@props(['title', 'noun'])

{{-- Uses the parent's Alpine state: confirmDeleteId, confirmDeleteName, usage, deleting. --}}
<div x-show="confirmDeleteId !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-4">
    <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="closeDeleteConfirm()"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-sm overflow-hidden p-6" @click.stop>
        <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-2">{{ $title }}</h2>

        <p x-show="usage === null" class="text-sm text-gray-500 dark:text-gray-400 mb-6">
            Checking where <span class="font-medium text-gray-700 dark:text-gray-200" x-text="confirmDeleteName"></span> is used...
        </p>

        <p x-show="usage !== null && usage.total === 0" class="text-sm text-gray-500 dark:text-gray-400 mb-6">
            Are you sure you want to delete <span class="font-medium text-gray-700 dark:text-gray-200" x-text="confirmDeleteName"></span>? This cannot be undone.
        </p>

        <div x-show="usage !== null && usage.total > 0" class="mb-6">
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">
                <span class="font-medium text-gray-700 dark:text-gray-200" x-text="confirmDeleteName"></span>
                can't be deleted. It is used by <span x-text="usage?.total"></span> item(s):
            </p>

            <ul class="max-h-60 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-700 border border-gray-200 dark:border-gray-700 rounded-lg">
                <template x-for="item in usage?.items ?? []" :key="item.id">
                    <li class="flex items-center justify-between gap-3 px-3 py-2">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-800 dark:text-gray-200 break-words" x-text="item.name"></p>
                            <p x-show="item.barcode" class="text-xs text-gray-400" x-text="item.barcode"></p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="text-xs px-2 py-0.5 rounded-full"
                                  :class="{
                                      'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300': item.status === 'Active',
                                      'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300': item.status === 'Inactive',
                                      'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300': item.status === 'Deleted'
                                  }"
                                  x-text="item.status"></span>
                            <template x-if="item.url">
                                <a :href="item.url" class="text-sm font-medium text-blue-600 dark:text-blue-400 hover:underline">View</a>
                            </template>
                        </div>
                    </li>
                </template>
            </ul>

            <p x-show="usage && usage.total > usage.items.length" class="text-xs text-gray-400 mt-2">
                Showing the first <span x-text="usage?.items.length"></span>.
            </p>
            <p x-show="usage?.items.some(i => i.status !== 'Deleted')" class="text-xs text-gray-500 dark:text-gray-400 mt-3">
                To delete this {{ $noun }}, first edit these items and choose a different {{ $noun }}.
            </p>
            <p x-show="usage?.items.some(i => i.status === 'Deleted')" class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                Deleted items are kept for past sales and purchase records, so they still count. You can rename this {{ $noun }} instead.
            </p>
        </div>

        <div class="flex justify-end gap-3">
            <button type="button" @click="closeDeleteConfirm()" class="px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition" x-text="usage && usage.total > 0 ? 'Close' : 'Cancel'"></button>
            <button type="button" x-show="usage !== null && usage.total === 0" @click="confirmDelete()" :disabled="deleting" :class="deleting ? 'opacity-50 cursor-not-allowed' : ''" class="px-5 py-2.5 bg-red-600 text-white text-sm font-medium rounded-lg hover:bg-red-700 shadow-sm transition">
                <span x-show="!deleting">Delete</span>
                <span x-show="deleting">Deleting...</span>
            </button>
        </div>
    </div>
</div>
