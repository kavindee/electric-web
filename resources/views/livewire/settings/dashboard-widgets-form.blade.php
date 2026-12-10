<div>
    <div class="flex-wrap gap-3 flex items-center justify-between mb-6">
        <div>
            <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Dashboard Layout</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                Choose which dashboard widgets each role sees. A widget only ever shows if the role also has the underlying permission for it — these toggles can hide a widget, never reveal one a role isn't otherwise allowed to see.
            </p>
        </div>
        <button
            type="button"
            wire:click="save"
            wire:loading.attr="disabled"
            wire:target="save"
            class="inline-flex items-center px-4 py-2 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90 focus:outline-none focus:ring-2 focus:ring-brand-blue focus:ring-offset-2 disabled:opacity-50"
        >
            <span wire:loading.remove wire:target="save">Save Changes</span>
            <span wire:loading wire:target="save">Saving...</span>
        </button>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto">
        <table class="max-sm:whitespace-nowrap w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium sticky left-0 bg-gray-50 dark:bg-gray-900/50">Widget</th>
                    @foreach ($this->roles as $role)
                        <th class="px-4 py-3 font-medium text-center whitespace-nowrap">{{ $role->name }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @foreach ($this->widgets as $widgetKey => $widgetMeta)
                    <tr wire:key="widget-{{ $widgetKey }}">
                        <td class="px-4 py-3 text-gray-900 dark:text-gray-100 sticky left-0 bg-white dark:bg-gray-800">
                            {{ $widgetMeta['label'] }}
                        </td>
                        @foreach ($this->roles as $role)
                            <td class="px-4 py-3 text-center">
                                <input
                                    type="checkbox"
                                    wire:model="grid.{{ $widgetKey }}.{{ $role->id }}"
                                    class="rounded border-gray-300 dark:border-gray-600 text-brand-blue focus:ring-brand-blue h-4 w-4"
                                >
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <p class="text-xs text-gray-400 mt-3">
        Super Admin always sees every widget and isn't shown here.
    </p>
</div>