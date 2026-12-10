<div>
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Roles & Permissions</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">View and configure what each role can access.</p>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto mb-6">
        <table class="max-sm:whitespace-nowrap w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Role</th>
                    <th class="px-4 py-3 font-medium">Permissions</th>
                    <th class="px-4 py-3 font-medium w-24"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @foreach ($roles as $role)
                    <tr wire:key="role-{{ $role->id }}">
                        <td class="px-4 py-3 text-gray-900 dark:text-gray-100 font-medium">{{ $role->name }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">
                            @if ($role->name === 'Super Admin')
                                <span class="text-xs italic">Full access — not configurable</span>
                            @else
                                {{ $role->permissions_count }} permissions
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            @unless ($role->name === 'Super Admin')
                                <a href="{{ route('settings.roles.edit', $role) }}" class="text-brand-blue hover:underline text-sm">Edit →</a>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>