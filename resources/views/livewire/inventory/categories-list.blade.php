<div
    x-data="{
        open: false,
        editingId: null,
        name: '',
        description: '',
        submitting: false,
        confirmDeleteId: null,
        confirmDeleteName: '',
        deleting: false,
        importOpen: false,
        importResultsOpen: false,
        openCreate() {
            $wire.clearErrors();
            this.editingId = null;
            this.name = '';
            this.description = '';
            this.open = true;
            this.submitting = false;
        },
        openEdit(id, name, description) {
            $wire.clearErrors();
            this.editingId = id;
            this.name = name;
            this.description = description ?? '';
            this.open = true;
            this.submitting = false;
        },
        close() {
            $wire.clearErrors();
            this.open = false;
            this.submitting = false;
        },
        submit() {
            if (this.submitting) return;
            this.submitting = true;
            $wire.save(this.name, this.description, this.editingId).finally(() => {
                this.submitting = false;
            });
        },
        openDeleteConfirm(id, name) {
            this.confirmDeleteId = id;
            this.confirmDeleteName = name;
            this.deleting = false;
        },
        closeDeleteConfirm() {
            this.confirmDeleteId = null;
            this.deleting = false;
        },
        confirmDelete() {
            if (this.deleting) return;
            this.deleting = true;
            $wire.delete(this.confirmDeleteId);
        }
    }"
    @category-saved.window="close(); closeDeleteConfirm()"
    @import-finished.window="importOpen = false; importResultsOpen = true"
>
    <div class="flex-wrap gap-3 flex items-center justify-between mb-6">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Item Categories</h1>
        <div class="flex items-center gap-2 flex-wrap">
            @can('import categories')
                <button type="button" @click="importOpen = true" class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                    Import
                </button>
            @endcan
            <button type="button" wire:click="exportExcel" class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                Export
            </button>
            @can('manage categories')
                <button
                    type="button"
                    @click="openCreate()"
                    class="inline-flex items-center px-4 py-2 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90 focus:outline-none focus:ring-2 focus:ring-brand-blue focus:ring-offset-2"
                >
                    + Add Category
                </button>
            @endcan
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto">
        <table class="max-sm:whitespace-nowrap w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">
                        <button type="button" wire:click="applySort('name')" class="flex items-center gap-1 hover:text-gray-700 dark:hover:text-gray-200">
                            Name
                            @if ($sortBy === 'name')
                                <span class="text-xs">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th class="px-4 py-3 font-medium">Description</th>
                    <th class="px-4 py-3 font-medium w-24">Status</th>
                    <th class="px-4 py-3 font-medium w-32">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($categories as $category)
                    <tr wire:key="category-{{ $category->id }}">
                        <td class="px-4 py-3 text-gray-900 dark:text-gray-100">{{ $category->name }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $category->description ?: '—' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                @can('manage categories')
                                    <button
                                        type="button"
                                        wire:click="toggleActive({{ $category->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="toggleActive({{ $category->id }})"
                                        class="relative inline-flex h-5 w-9 flex-shrink-0 items-center rounded-full transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-brand-blue focus:ring-offset-1
                                            {{ $category->is_active ? 'bg-green-500' : 'bg-gray-300 dark:bg-gray-600' }}"
                                        role="switch"
                                        aria-checked="{{ $category->is_active ? 'true' : 'false' }}"
                                    >
                                        <span class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow transition-transform duration-200 ease-in-out {{ $category->is_active ? 'translate-x-[18px]' : 'translate-x-1' }}"></span>
                                    </button>
                                @endcan
                                <span class="text-xs font-medium {{ $category->is_active ? 'text-green-700 dark:text-green-400' : 'text-gray-500 dark:text-gray-400' }}">
                                    {{ $category->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-3 space-x-3">
                            @can('manage categories')
                                <button type="button" @click="openEdit({{ $category->id }}, @js($category->name), @js($category->description))" class="text-brand-blue hover:underline text-sm font-medium">
                                    Edit
                                </button>
                            @endcan
                            @can('delete categories')
                                <button type="button" @click="openDeleteConfirm({{ $category->id }}, @js($category->name))" class="text-red-600 hover:underline text-sm font-medium">
                                    Delete
                                </button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-gray-400">No categories yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Add/Edit Modal --}}
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-4">
        <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="close()"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-md overflow-hidden" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100" x-text="editingId ? 'Edit Category' : 'Add Category'"></h2>
                <button type="button" @click="close()" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg p-1 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>
            </div>
            <form @submit.prevent="submit()" class="px-6 py-5 space-y-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Name</label>
                    <input type="text" x-model="name" autofocus class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition" placeholder="e.g. Engine Oils">
                    @error('name') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Description <span class="text-gray-400 font-normal">(optional)</span></label>
                    <textarea x-model="description" rows="3" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition resize-none" placeholder="Short note about what belongs in this category"></textarea>
                    @error('description') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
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
    <div x-show="confirmDeleteId !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-4">
        <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="closeDeleteConfirm()"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-sm overflow-hidden p-6" @click.stop>
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-2">Delete Category</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">
                Are you sure you want to delete <span class="font-medium text-gray-700 dark:text-gray-200" x-text="confirmDeleteName"></span>? This cannot be undone.
            </p>
            <div class="flex justify-end gap-3">
                <button type="button" @click="closeDeleteConfirm()" class="px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition">Cancel</button>
                <button type="button" @click="confirmDelete()" :disabled="deleting" :class="deleting ? 'opacity-50 cursor-not-allowed' : ''" class="px-5 py-2.5 bg-red-600 text-white text-sm font-medium rounded-lg hover:bg-red-700 shadow-sm transition">
                    <span x-show="!deleting">Delete</span>
                    <span x-show="deleting">Deleting...</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Import Modal --}}
    <div x-show="importOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-4">
        <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="importOpen = false"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-md overflow-hidden" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Import Categories</h2>
                <button type="button" @click="importOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg p-1 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>
            </div>
            <div class="px-6 py-5 space-y-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Upload an .xlsx file with Name and Description columns. Rows with names that already exist will be skipped and reported.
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
                        {{ $importResults['imported'] ?? 0 }} categor{{ ($importResults['imported'] ?? 0) === 1 ? 'y' : 'ies' }} imported successfully.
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