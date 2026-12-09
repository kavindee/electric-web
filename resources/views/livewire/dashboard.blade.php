<div>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Welcome, {{ auth()->user()->name }}</h1>
        <p class="text-gray-500 dark:text-gray-400 mt-1 text-sm">Here's what's happening at the shop today.</p>
    </div>

    {{-- Stat Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">

        @if ($this->todaysSales !== null)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <div class="flex flex-col items-start gap-2 sm:flex-row sm:items-center sm:gap-3">
                <div class="h-10 w-10 rounded-lg bg-brand-blue/10 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-brand-blue" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Today's Sales</p>
                    <p class="text-base sm:text-lg font-semibold text-gray-900 dark:text-gray-100 break-words sm:truncate">
                        {{ $companySettings->currency_symbol ?? 'Rs.' }} {{ number_format($this->todaysSales['total'], 2) }}
                    </p>
                    <p class="text-xs text-gray-400">{{ $this->todaysSales['count'] }} sale(s)</p>
                </div>
            </div>
        </div>
        @endif

        @if ($this->monthRevenue !== null)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <div class="flex flex-col items-start gap-2 sm:flex-row sm:items-center sm:gap-3">
                <div class="h-10 w-10 rounded-lg bg-brand-blue/10 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-brand-blue" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-gray-500 dark:text-gray-400">This Month's Revenue</p>
                    <p class="text-base sm:text-lg font-semibold text-gray-900 dark:text-gray-100 break-words sm:truncate">
                        {{ $companySettings->currency_symbol ?? 'Rs.' }} {{ number_format($this->monthRevenue, 2) }}
                    </p>
                </div>
            </div>
        </div>
        @endif

        @if ($this->lowStockCount !== null)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <div class="flex flex-col items-start gap-2 sm:flex-row sm:items-center sm:gap-3">
                <div class="h-10 w-10 rounded-lg {{ $this->lowStockCount > 0 ? 'bg-red-50 dark:bg-red-900/20' : 'bg-gray-100 dark:bg-gray-700' }} flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 {{ $this->lowStockCount > 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Low Stock Items</p>
                    <p class="text-lg font-semibold {{ $this->lowStockCount > 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-gray-100' }}">
                        {{ $this->lowStockCount }}
                    </p>
                </div>
            </div>
        </div>
        @endif

        @if ($this->pendingReturnsCount !== null)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <div class="flex flex-col items-start gap-2 sm:flex-row sm:items-center sm:gap-3">
                <div class="h-10 w-10 rounded-lg {{ $this->pendingReturnsCount > 0 ? 'bg-amber-50 dark:bg-amber-900/20' : 'bg-gray-100 dark:bg-gray-700' }} flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 {{ $this->pendingReturnsCount > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Pending Returns</p>
                    <p class="text-lg font-semibold {{ $this->pendingReturnsCount > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-900 dark:text-gray-100' }}">
                        {{ $this->pendingReturnsCount }}
                    </p>
                </div>
            </div>
        </div>
        @endif

        @if ($this->customerDuesTotal !== null)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <div class="flex flex-col items-start gap-2 sm:flex-row sm:items-center sm:gap-3">
                <div class="h-10 w-10 rounded-lg bg-brand-orange/10 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-brand-orange" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Customer Dues</p>
                    <p class="text-base sm:text-lg font-semibold text-gray-900 dark:text-gray-100 break-words sm:truncate">
                        {{ $companySettings->currency_symbol ?? 'Rs.' }} {{ number_format($this->customerDuesTotal, 2) }}
                    </p>
                </div>
            </div>
        </div>
        @endif

        @if ($this->supplierDuesTotal !== null)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <div class="flex flex-col items-start gap-2 sm:flex-row sm:items-center sm:gap-3">
                <div class="h-10 w-10 rounded-lg bg-brand-orange/10 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-brand-orange" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 01-.825-.242m9.345-8.334a2.126 2.126 0 00-.476-.095 48.64 48.64 0 00-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0011.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Supplier Dues</p>
                    <p class="text-base sm:text-lg font-semibold text-gray-900 dark:text-gray-100 break-words sm:truncate">
                        {{ $companySettings->currency_symbol ?? 'Rs.' }} {{ number_format($this->supplierDuesTotal, 2) }}
                    </p>
                </div>
            </div>
        </div>
        @endif

        @if ($this->cashInDrawer !== null)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <div class="flex flex-col items-start gap-2 sm:flex-row sm:items-center sm:gap-3">
                <div class="h-10 w-10 rounded-lg bg-green-50 dark:bg-green-900/20 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-green-600 dark:text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Cash in Drawer (Today)</p>
                    <p class="text-base sm:text-lg font-semibold text-gray-900 dark:text-gray-100 break-words sm:truncate">
                        {{ $companySettings->currency_symbol ?? 'Rs.' }} {{ number_format($this->cashInDrawer, 2) }}
                    </p>
                </div>
            </div>
        </div>
        @endif

        @if ($this->unsettledCardKoko !== null)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <div class="flex flex-col items-start gap-2 sm:flex-row sm:items-center sm:gap-3">
                <div class="h-10 w-10 rounded-lg bg-brand-blue/10 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-brand-blue" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Unsettled Card/Koko</p>
                    <p class="text-base sm:text-lg font-semibold text-gray-900 dark:text-gray-100 break-words sm:truncate">
                        {{ $companySettings->currency_symbol ?? 'Rs.' }} {{ number_format($this->unsettledCardKoko, 2) }}
                    </p>
                </div>
            </div>
        </div>
        @endif

    </div>

    {{-- Sales Trend + Low Stock --}}
    @if ($this->salesTrend !== null || $this->lowStockItems !== null)
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">

        @if ($this->salesTrend !== null)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Sales — Last 7 Days</h2>
            <div class="h-56" wire:ignore.self>
                <canvas
                    x-data="{
                        init() {
                            new Chart($refs.canvas, {
                                type: 'line',
                                data: {
                                    labels: @js($this->salesTrend->pluck('label')),
                                    datasets: [{
                                        label: 'Sales',
                                        data: @js($this->salesTrend->pluck('total')),
                                        borderColor: '#1E5FD9',
                                        backgroundColor: 'rgba(30,95,217,0.08)',
                                        fill: true,
                                        tension: 0.3,
                                    }]
                                },
                                options: {
                                    maintainAspectRatio: false,
                                    plugins: { legend: { display: false } },
                                    scales: { y: { beginAtZero: true } }
                                }
                            });
                        }
                    }"
                    x-ref="canvas"
                ></canvas>
            </div>
        </div>
        @endif

        @if ($this->lowStockItems !== null)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300">Low Stock Items</h2>
                <a href="{{ route('inventory.low-stock') }}" class="text-xs text-brand-blue hover:underline">View all →</a>
            </div>
            @forelse ($this->lowStockItems as $item)
                <div class="flex items-center justify-between py-2 border-b border-gray-100 dark:border-gray-700 last:border-0">
                    <div class="min-w-0">
                        <p class="text-sm text-gray-900 dark:text-gray-100 truncate">{{ $item->name }}</p>
                        <p class="text-xs text-gray-400">{{ $item->current_stock }} left · reorder at {{ $item->reorder_level }}</p>
                    </div>
                    <span class="text-xs font-medium flex-shrink-0 ml-3 {{ $item->shortfall > 0 ? 'text-red-600 dark:text-red-400' : 'text-amber-600 dark:text-amber-400' }}">
                        {{ $item->shortfall }}
                    </span>
                </div>
            @empty
                <p class="text-sm text-gray-400 text-center py-6">No low stock items — all good.</p>
            @endforelse
        </div>
        @endif

    </div>
    @endif

    {{-- Pending Returns + Recent Activity --}}
    @if ($this->pendingReturnsList !== null || $this->recentActivity !== null)
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">

        @if ($this->pendingReturnsList !== null)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300">Pending Returns</h2>
                <a href="{{ route('pos.returns.index') }}" class="text-xs text-brand-blue hover:underline">Review →</a>
            </div>
            @forelse ($this->pendingReturnsList as $return)
                <div class="flex items-center justify-between py-2 border-b border-gray-100 dark:border-gray-700 last:border-0">
                    <div class="min-w-0">
                        <p class="text-sm text-gray-900 dark:text-gray-100 truncate">{{ $return->return_no }}</p>
                        <p class="text-xs text-gray-400">Sale {{ $return->sale->invoice_no ?? '—' }} · {{ $return->created_at->diffForHumans() }}</p>
                    </div>
                    <span class="text-xs font-medium text-amber-600 dark:text-amber-400 flex-shrink-0 ml-3">
                        {{ $companySettings->currency_symbol ?? 'Rs.' }} {{ number_format($return->total_refund_amount, 2) }}
                    </span>
                </div>
            @empty
                <p class="text-sm text-gray-400 text-center py-6">No pending returns.</p>
            @endforelse
        </div>
        @endif

        @if ($this->recentActivity !== null)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300">Recent Activity</h2>
                <a href="{{ route('settings.audit-trail') }}" class="text-xs text-brand-blue hover:underline">View all →</a>
            </div>
            @forelse ($this->recentActivity as $log)
                <div class="flex items-start gap-2 py-2 border-b border-gray-100 dark:border-gray-700 last:border-0">
                    <div class="h-1.5 w-1.5 rounded-full bg-brand-blue mt-1.5 flex-shrink-0"></div>
                    <div class="min-w-0">
                        <p class="text-sm text-gray-700 dark:text-gray-300 truncate">
                            <span class="font-medium text-gray-900 dark:text-gray-100">{{ $log->user->name ?? 'System' }}</span>
                            {{ $log->description }}
                        </p>
                        <p class="text-xs text-gray-400">{{ $log->created_at->diffForHumans() }}</p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-400 text-center py-6">No recent activity.</p>
            @endforelse
        </div>
        @endif

    </div>
    @endif

    {{-- Quick Links --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
        <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Quick Links</h2>
        <div class="flex flex-wrap gap-2">
            @can('access pos')
                <a href="{{ route('pos.screen') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                    New Sale
                </a>
            @endcan
            @can('create items')
                <a href="{{ route('inventory.items') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                    Add Item
                </a>
            @endcan
            @can('create grn')
                <a href="{{ route('purchasing.grn.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                    New GRN
                </a>
            @endcan
            @can('view customers')
                <a href="{{ route('customers.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                    Customers
                </a>
            @endcan
            @can('perform day-end')
                <a href="{{ route('pos.dayend.form') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    Day-End
                </a>
            @endcan
        </div>
    </div>

</div>