<!DOCTYPE html>
<html lang="en" class="{{ auth()->user()->theme_preference === 'dark' ? 'dark' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $companySettings->business_name ?? config('app.name') }}</title>
    <x-pwa-head />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
</head>
<body class="overflow-hidden bg-gray-50 dark:bg-gray-900 text-gray-900 dark:text-gray-100">
    <div class="fixed inset-0 flex overflow-hidden print:static" x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false">
        {{-- Backdrop behind the mobile drawer --}}
        <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-gray-900/50 lg:hidden" style="display: none;"></div>

        {{-- Off-canvas drawer below lg, fixed column from lg up --}}
        <aside id="sidebar"
            class="fixed inset-y-0 left-0 z-40 w-64 -translate-x-full invisible transition-[translate,visibility] duration-200 lg:static lg:translate-x-0 lg:visible bg-white dark:bg-gray-800 border-r border-gray-200 dark:border-gray-700 flex-shrink-0 overflow-y-auto"
            :class="{ '-translate-x-full invisible': !sidebarOpen, 'translate-x-0 visible': sidebarOpen }">
            <div class="flex items-center gap-2 px-4 py-4 border-b border-gray-200 dark:border-gray-700">
                <img src="{{ $companySettings?->logo_path ? Storage::url($companySettings->logo_path) : asset('images/logo.jpeg') }}" alt="{{ $companySettings->business_name ?? 'PS Auto Care' }}" class="h-8 w-auto rounded">
                <span class="font-semibold text-brand-blue dark:text-white text-sm">{{ $companySettings->business_name ?? 'PS Auto Care' }}</span>
                <button type="button" @click="sidebarOpen = false" class="ml-auto p-1 rounded text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 lg:hidden" aria-label="Close menu">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav class="p-3 space-y-1 text-sm">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('dashboard') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">
                    <img src="/images/dashboard-icon.png?v=1" alt="" class="h-5 w-5 shrink-0">
                    Dashboard
                </a>

                @canany(['view items', 'create items', 'edit items', 'adjust stock', 'view stock history', 'manage categories', 'manage units', 'view low stock alerts'])
                    <div class="pt-1" x-data="{ open: {{ request()->routeIs('inventory.*') ? 'true' : 'false' }} }">
                        <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 text-xs uppercase text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                            <span>Inventory</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open" x-collapse>
                            @can('view items')<a href="{{ route('inventory.items') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('inventory.items') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Items</a>@endcan
                            @can('manage categories')<a href="{{ route('inventory.categories') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('inventory.categories') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Categories</a>@endcan
                            @can('manage units')<a href="{{ route('inventory.units') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('inventory.units') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Units</a>@endcan
                            @can('view low stock alerts')<a href="{{ route('inventory.low-stock') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('inventory.low-stock') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Low Stock</a>@endcan
                        </div>
                    </div>
                @endcanany

                @canany(['view suppliers', 'create suppliers', 'edit suppliers', 'view grn', 'create grn'])
                    <div class="pt-1" x-data="{ open: {{ request()->routeIs('suppliers.*') || request()->routeIs('purchasing.*') ? 'true' : 'false' }} }">
                        <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 text-xs uppercase text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                            <span>Suppliers</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open" x-collapse>
                            @can('view suppliers')<a href="{{ route('suppliers.index') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('suppliers.*') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Suppliers</a>@endcan
                            @can('view grn')<a href="{{ route('purchasing.grn.index') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('purchasing.grn.*') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Goods Received</a>@endcan
                        </div>
                    </div>
                @endcanany

                @canany(['view customers', 'create customers', 'edit customers'])
                    <div class="pt-1" x-data="{ open: {{ request()->routeIs('customers.*') ? 'true' : 'false' }} }">
                        <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 text-xs uppercase text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                            <span>Customers</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open" x-collapse>
                            @can('view customers')<a href="{{ route('customers.index') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('customers.*') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Customers</a>@endcan
                        </div>
                    </div>
                @endcanany

                @canany(['access pos', 'view sales', 'approve returns', 'perform day-end'])
                    <div class="pt-1" x-data="{ open: {{ request()->routeIs('pos.*') ? 'true' : 'false' }} }">
                        <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 text-xs uppercase text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                            <span>Cashier / POS</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open" x-collapse>
                            @can('access pos')<a href="{{ route('pos.screen') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('pos.screen') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">New Sale</a>@endcan
                            @can('view sales')<a href="{{ route('pos.sales.index') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('pos.sales.*') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Sales History</a>@endcan
                            @can('approve returns')
                                <a href="{{ route('pos.returns.index') }}" class="flex items-center justify-between px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('pos.returns.index') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">
                                    <span>Returns Approval</span>
                                    @if ($pendingReturnsCount > 0)
                                        <span class="bg-red-500 text-white text-xs font-semibold px-1.5 py-0.5 rounded-full min-w-[1.25rem] text-center">{{ $pendingReturnsCount }}</span>
                                    @endif
                                </a>
                            @endcan
                            @can('approve returns')<a href="{{ route('pos.returns.history') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('pos.returns.history') || request()->routeIs('pos.returns.show') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Return History</a>@endcan
                            @can('perform day-end')<a href="{{ route('pos.dayend.form') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('pos.dayend.form') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Day-End</a>@endcan
                            @can('view day-end history')<a href="{{ route('pos.dayend.history') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('pos.dayend.history') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Day-End History</a>@endcan
                        </div>
                    </div>
                @endcanany

                @canany(['view accounts', 'settle accounts', 'view expenses'])
                    <div class="pt-1" x-data="{ open: {{ request()->routeIs('accounts.*') || request()->routeIs('expenses.*') ? 'true' : 'false' }} }">
                        <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 text-xs uppercase text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                            <span>Accounts</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open" x-collapse>
                            @can('view accounts')<a href="{{ route('accounts.index') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('accounts.index') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Overview</a>@endcan
                            @can('settle accounts')<a href="{{ route('accounts.settle') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('accounts.settle') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Settlements</a>@endcan
                            @can('view settlement history')<a href="{{ route('accounts.settlements.index') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('accounts.settlements.index') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Settlement History</a>@endcan
                            @can('view expenses')<a href="{{ route('expenses.index') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('expenses.index') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Expenses</a>@endcan
                            @can('manage expense categories')<a href="{{ route('expenses.categories') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700">Expense Categories</a>@endcan
                        </div>
                    </div>
                @endcanany

                @canany(['view sales report', 'view stock report', 'view profit summary', 'view supplier dues report', 'view customer dues report', 'view day book report'])
                    <div class="pt-1" x-data="{ open: {{ request()->routeIs('reports.*') ? 'true' : 'false' }} }">
                        <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 text-xs uppercase text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                            <span>Reports</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open" x-collapse>
                            @can('view day book report')<a href="{{ route('reports.daybook') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('reports.daybook') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Day Book</a>@endcan
                            @can('view supplier dues report')<a href="{{ route('reports.supplier-dues') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('reports.supplier-dues') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Supplier Dues</a>@endcan
                            @can('view customer dues report')<a href="{{ route('reports.customer-dues') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('reports.customer-dues') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Customer Dues</a>@endcan
                            @can('view sales report')<a href="{{ route('reports.sales') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('reports.sales') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Sales</a>@endcan
                            @can('view stock report')<a href="{{ route('reports.stock') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('reports.stock') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Stock</a>@endcan
                            @can('view profit summary')<a href="{{ route('reports.profit-summary') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('reports.profit-summary') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Profit Summary</a>@endcan
                        </div>
                    </div>
                @endcanany

                @canany(['manage company settings', 'manage users', 'manage roles'])
                    <div class="pt-1" x-data="{ open: {{ request()->routeIs('settings.*') ? 'true' : 'false' }} }">
                        <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 text-xs uppercase text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                            <span>Settings</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open" x-collapse>
                            @can('manage company settings')<a href="{{ route('settings.company') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('settings.company') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Company Settings</a>@endcan
                            @can('manage users')<a href="{{ route('settings.users.index') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('settings.users.*') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Users</a>@endcan
                            @can('manage roles')<a href="{{ route('settings.roles.index') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('settings.roles.*') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Roles</a>@endcan
                            @can('view audit trail')<a href="{{ route('settings.audit-trail') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('settings.audit-trail') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Audit Trail</a>@endcan
                            @can('manage dashboard widgets')<a href="{{ route('settings.dashboard-widgets') }}" class="block px-3 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 {{ request()->routeIs('settings.dashboard-widgets') ? 'bg-brand-blue/10 text-brand-blue font-medium' : '' }}">Dashboard Layout</a>@endcan
                        </div>
                    </div>
                @endcanany
            </nav>
        </aside>

        <div class="flex-1 min-w-0 flex flex-col overflow-hidden">
            <header class="bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 px-4 lg:px-6 py-3 flex items-center justify-between gap-3 flex-shrink-0">
                <div>
                    <button type="button" @click="sidebarOpen = true" class="-ml-2 p-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700 lg:hidden" aria-label="Open menu" aria-controls="sidebar" :aria-expanded="sidebarOpen">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <livewire:theme-toggle />
                    <span class="text-sm truncate">
                        {{ auth()->user()->name }}
                        @if ($role = auth()->user()->roles->first())
                            <span class="hidden sm:inline text-xs text-gray-400 dark:text-gray-500">({{ $role->name }})</span>
                        @endif
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-sm text-brand-orange hover:underline">Logout</button>
                    </form>
                </div>
            </header>

            <main class="flex-1 overflow-y-auto overscroll-contain p-4 sm:p-6">
                {{ $slot }}
            </main>
        </div>
    </div>

    <div
        x-data="{ show: false, message: '' }"
        @toast.window="message = $event.detail.message; show = true; setTimeout(() => show = false, 3000)"
        x-show="show"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-x-4"
        x-transition:enter-end="opacity-100 translate-x-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-x-0"
        x-transition:leave-end="opacity-0 translate-x-4"
        class="fixed top-6 right-6 z-50 flex items-center gap-2 bg-gray-900 text-white text-sm px-4 py-3 rounded-lg shadow-lg dark:bg-gray-100 dark:text-gray-900"
        style="display: none;"
    >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-green-400 dark:text-green-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span x-text="message"></span>
    </div>
</body>
</html>