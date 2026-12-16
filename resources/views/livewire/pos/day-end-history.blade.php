<div>
    <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100 mb-6">Day-End History</h1>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto">
        <table class="max-sm:whitespace-nowrap w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Date</th>
                    <th class="px-4 py-3 font-medium">Cashier</th>
                    <th class="px-4 py-3 font-medium text-right">Opening</th>
                    <th class="px-4 py-3 font-medium text-right">Expected</th>
                    <th class="px-4 py-3 font-medium text-right">Actual</th>
                    <th class="px-4 py-3 font-medium text-right">Variance</th>
                    <th class="px-4 py-3 font-medium">Note</th>
                    <th class="px-4 py-3 font-medium text-right">Slip</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($records as $record)
                    <tr wire:key="dayend-{{ $record->id }}">
                        <td class="px-4 py-3 text-gray-900 dark:text-gray-100">{{ $record->business_date->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $record->cashier->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-right text-gray-500 dark:text-gray-400">{{ number_format($record->opening_float, 2) }}</td>
                        <td class="px-4 py-3 text-right text-gray-500 dark:text-gray-400">{{ number_format($record->expected_cash, 2) }}</td>
                        <td class="px-4 py-3 text-right text-gray-900 dark:text-gray-100">{{ number_format($record->actual_counted_cash, 2) }}</td>
                        <td class="px-4 py-3 text-right font-medium {{ $record->variance != 0 ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400' }}">
                            {{ $record->variance > 0 ? '+' : '' }}{{ number_format($record->variance, 2) }}
                        </td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $record->note ?: '—' }}</td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('pos.dayend.slip', $record) }}" target="_blank" class="text-brand-blue hover:underline font-medium">Print</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-gray-400">No day-end records yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $records->links() }}</div>
</div>