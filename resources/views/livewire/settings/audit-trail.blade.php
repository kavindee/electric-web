<div>
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Audit Trail</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Every recorded action across the system for the selected period.</p>
    </div>

    <div class="flex flex-wrap gap-3 mb-4">
        <input type="date" wire:model.live="fromDate"
            class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm px-3 py-2 focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
        <input type="date" wire:model.live="toDate"
            class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm px-3 py-2 focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
        <select wire:model.live="userId"
            class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm px-3 py-2 focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
            <option value="">All Users</option>
            @foreach ($users as $user)
                <option value="{{ $user->id }}">{{ $user->name }}</option>
            @endforeach
        </select>
        <select wire:model.live="actionFilter"
            class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm px-3 py-2 focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
            <option value="">All Actions</option>
            @foreach ($this->availableActions as $action)
                <option value="{{ $action }}">{{ $action }}</option>
            @endforeach
        </select>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden mb-6">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Timestamp</th>
                    <th class="px-4 py-3 font-medium">User</th>
                    <th class="px-4 py-3 font-medium">Action</th>
                    <th class="px-4 py-3 font-medium">Details</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($events as $event)
                    <tr>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($event['timestamp'])->format('d M Y, h:i A') }}</td>
                        <td class="px-4 py-3 text-gray-900 dark:text-gray-100">{{ $event['user'] }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center text-xs font-medium px-2 py-1 rounded-full bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                {{ $event['action'] }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">
                            {{ $event['description'] }}
                            @if (!empty($event['changes']))
                                <details class="mt-1">
                                    <summary class="text-xs text-brand-blue cursor-pointer hover:underline">View changes</summary>
                                    <div class="mt-1.5 text-xs bg-gray-50 dark:bg-gray-900/50 rounded-lg p-2.5 space-y-1">
                                        @if (isset($event['changes']['before']) && is_array($event['changes']['before']))
                                            @php
                                                $before = $event['changes']['before'];
                                                $after = $event['changes']['after'] ?? [];
                                            @endphp
                                            @if (array_is_list($before))
                                                <div><span class="text-gray-400">Before:</span> {{ implode(', ', $before) ?: '—' }}</div>
                                                <div><span class="text-gray-400">After:</span> {{ implode(', ', $after) ?: '—' }}</div>
                                            @else
                                                @foreach ($after as $field => $newValue)
                                                    @php $oldValue = $before[$field] ?? null; @endphp
                                                    @if ((string) $oldValue !== (string) $newValue)
                                                        <div><span class="text-gray-400">{{ ucfirst(str_replace('_', ' ', $field)) }}:</span> {{ $oldValue ?? '—' }} → {{ $newValue }}</div>
                                                    @endif
                                                @endforeach
                                            @endif
                                        @endif
                                    </div>
                                </details>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">No activity in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $events->links() }}
</div>