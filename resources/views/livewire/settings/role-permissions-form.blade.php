<div>
    <a href="{{ route('settings.roles.index') }}" class="text-sm text-brand-blue hover:underline mb-1 inline-block">← Back to Roles</a>

    <div class="mb-6">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Edit Permissions — {{ $role->name }}</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Toggle what this role can access, grouped by module.</p>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 max-w-3xl space-y-6">
        @foreach ($moduleGroups as $module => $permissions)
            <div class="pb-6 border-b border-gray-100 dark:border-gray-700 last:border-b-0 last:pb-0">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $module }}</h2>
                    <button type="button" wire:click="toggleModule('{{ $module }}')" class="text-xs text-brand-blue hover:underline">
                        Select all / none
                    </button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach ($permissions as $permission)
                        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                            <input type="checkbox" wire:model="selected.{{ $permission }}"
                                class="rounded border-gray-300 dark:border-gray-600 text-brand-blue focus:ring-brand-blue">
                            {{ ucfirst($permission) }}
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach

        <div class="flex justify-end pt-2">
            <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save"
                class="px-5 py-2.5 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90 shadow-sm transition disabled:opacity-50">
                <span wire:loading.remove wire:target="save">Save Permissions</span>
                <span wire:loading wire:target="save">Saving...</span>
            </button>
        </div>
    </div>
</div>