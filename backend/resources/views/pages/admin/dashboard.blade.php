@extends('layouts.app')

@section('content')
    @php
        $card = 'rounded-xl border border-gray-200 bg-white dark:border-white/5 dark:bg-white/3';
        $th = 'px-5 py-3 text-start text-xs font-medium text-gray-500 sm:px-6 dark:text-gray-400';
        $td = 'px-5 py-3.5 text-start text-sm text-gray-500 sm:px-6 dark:text-gray-400';

        $kpiCards = [
            [
                'label' => 'Revenue',
                'value' => '₹' . number_format($kpis['revenue']['value']),
                'change' => $kpis['revenue']['change'],
                'tone' => 'bg-brand-50 text-brand-500 dark:bg-brand-500/15',
                'icon' => 'M15 8.25H9m6 3H9m3 6-3-3h1.5a3 3 0 1 0 0-6M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
            ],
            [
                'label' => 'Orders',
                'value' => number_format($kpis['orders']['value']),
                'change' => $kpis['orders']['change'],
                'tone' => 'bg-sky-50 text-sky-500 dark:bg-sky-500/15',
                'icon' => 'M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007ZM8.625 10.5a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm7.5 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z',
            ],
            [
                'label' => 'Average order value',
                'value' => '₹' . number_format($kpis['aov']['value']),
                'change' => $kpis['aov']['change'],
                'tone' => 'bg-green-50 text-green-600 dark:bg-green-500/15',
                'icon' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z',
            ],
            [
                'label' => 'New customers',
                'value' => number_format($kpis['customers']['value']),
                'change' => $kpis['customers']['change'],
                'tone' => 'bg-amber-50 text-amber-500 dark:bg-amber-500/15',
                'icon' => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z',
            ],
        ];

        $miniCards = [
            [
                'label' => 'Pending orders',
                'value' => $stats['pending'],
                'hint' => 'Waiting for confirmation',
                'tone' => 'bg-amber-50 text-amber-500 dark:bg-amber-500/15',
                'icon' => 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
                'href' => route('admin.orders.index'),
            ],
            [
                'label' => 'Products',
                'value' => $stats['products'],
                'hint' => $stats['active_products'] . ' active on the website',
                'tone' => 'bg-brand-50 text-brand-500 dark:bg-brand-500/15',
                'icon' => 'm21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9',
                'href' => route('admin.products.index'),
            ],
            [
                'label' => 'Low stock',
                'value' => $stats['low_stock'],
                'hint' => '5 units or fewer',
                'tone' => 'bg-red-50 text-red-500 dark:bg-red-500/15',
                'icon' => 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z',
                'href' => route('admin.products.index'),
            ],
        ];
    @endphp

    <x-common.page-breadcrumb pageTitle="Dashboard" />
    <x-admin.flash />

    {{-- Welcome + range --}}
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Welcome back, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400">Here is how your store performed in the last {{ $range }} days.</p>
        </div>

        <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1 dark:border-white/10 dark:bg-white/3">
            @foreach ([7 => '7 days', 30 => '30 days', 90 => '90 days'] as $days => $text)
                <a href="{{ request()->fullUrlWithQuery(['range' => $days]) }}"
                    class="rounded-md px-3.5 py-1.5 text-sm font-medium transition {{ $range === $days ? 'bg-brand-500 text-white' : 'text-gray-600 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-white/5' }}">
                    {{ $text }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- KPI cards --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($kpiCards as $kpi)
            <div class="{{ $card }} p-5">
                <div class="flex items-center justify-between">
                    <span class="flex size-11 items-center justify-center rounded-xl {{ $kpi['tone'] }}">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $kpi['icon'] }}" />
                        </svg>
                    </span>

                    @if ($kpi['change'] === null)
                        <span class="text-xs text-gray-400">No earlier data</span>
                    @elseif ($kpi['change'] >= 0)
                        <span class="inline-flex items-center gap-1 rounded-full bg-green-50 px-2 py-0.5 text-xs font-medium text-green-600 dark:bg-green-500/15 dark:text-green-400">↑ {{ abs($kpi['change']) }}%</span>
                    @else
                        <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2 py-0.5 text-xs font-medium text-red-600 dark:bg-red-500/15 dark:text-red-400">↓ {{ abs($kpi['change']) }}%</span>
                    @endif
                </div>

                <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">{{ $kpi['label'] }}</p>
                <p class="mt-1 text-2xl font-semibold text-gray-800 dark:text-white/90">{{ $kpi['value'] }}</p>
                <p class="mt-1 text-xs text-gray-400">vs previous {{ $range }} days</p>
            </div>
        @endforeach
    </div>

    {{-- Mini stats --}}
    <div class="mt-4 grid gap-4 sm:grid-cols-3">
        @foreach ($miniCards as $mini)
            <a href="{{ $mini['href'] }}" class="{{ $card }} flex items-center gap-4 p-4 transition hover:border-gray-300 dark:hover:border-white/10">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-lg {{ $mini['tone'] }}">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $mini['icon'] }}" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $mini['label'] }}</p>
                    <p class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $mini['value'] }}</p>
                </div>
                <span class="ms-auto truncate text-xs text-gray-400">{{ $mini['hint'] }}</span>
            </a>
        @endforeach
    </div>

    {{-- Revenue + status --}}
    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="{{ $card }} p-5 sm:p-6 xl:col-span-2">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Revenue overview</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Daily revenue, cancelled orders excluded</p>
                </div>
                <p class="text-xl font-semibold text-gray-800 dark:text-white/90">₹{{ number_format($kpis['revenue']['value']) }}</p>
            </div>
            <div id="chart-revenue" class="-ms-2"></div>
        </div>

        <div class="{{ $card }} p-5 sm:p-6">
            <div class="mb-4">
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Orders by status</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">Last {{ $range }} days</p>
            </div>

            @if ($chart['statusTotal'] > 0)
                <div id="chart-status"></div>
            @else
                <div class="flex h-64 items-center justify-center text-sm text-gray-400">No orders in this period.</div>
            @endif
        </div>
    </div>

    {{-- Orders per day + products by category --}}
    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="{{ $card }} p-5 sm:p-6 xl:col-span-2">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Orders per day</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">All orders placed</p>
                </div>
                <p class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ number_format($kpis['orders']['value']) }}</p>
            </div>
            <div id="chart-orders" class="-ms-2"></div>
        </div>

        <div class="{{ $card }} p-5 sm:p-6">
            <div class="mb-4">
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Products by category</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">Top categories in your catalogue</p>
            </div>

            @if (count($chart['catSeries']) > 0)
                <div id="chart-categories"></div>
            @else
                <div class="flex h-64 items-center justify-center text-sm text-gray-400">No products yet.</div>
            @endif
        </div>
    </div>

    {{-- Recent orders + low stock --}}
    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="{{ $card }} xl:col-span-2">
            <div class="flex items-center justify-between px-5 py-4 sm:px-6">
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Recent orders</h3>
                <a href="{{ route('admin.orders.index') }}" class="text-sm font-medium text-brand-500 hover:text-brand-600">View all</a>
            </div>
            <div class="max-w-full overflow-x-auto border-t border-gray-100 dark:border-white/5">
                <table class="w-full min-w-[560px]">
                    <thead class="border-b border-gray-100 dark:border-white/5">
                        <tr>
                            <th class="{{ $th }}">Order</th>
                            <th class="{{ $th }}">Customer</th>
                            <th class="{{ $th }}">Date</th>
                            <th class="{{ $th }}">Total</th>
                            <th class="{{ $th }}">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @forelse ($recent as $order)
                            <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2">
                                <td class="{{ $td }}"><a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-brand-500 hover:text-brand-600">{{ $order->order_number }}</a></td>
                                <td class="{{ $td }}"><span class="font-medium text-gray-800 dark:text-white/90">{{ $order->name }}</span></td>
                                <td class="{{ $td }}">{{ $order->created_at?->format('d M, h:i A') }}</td>
                                <td class="{{ $td }}">₹{{ number_format($order->total, 2) }}</td>
                                <td class="{{ $td }}"><x-admin.order-status :status="$order->status" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-gray-500">No orders yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="{{ $card }}">
            <div class="flex items-center justify-between px-5 py-4 sm:px-6">
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Low stock</h3>
                <a href="{{ route('admin.products.index') }}" class="text-sm font-medium text-brand-500 hover:text-brand-600">Products</a>
            </div>
            <ul class="divide-y divide-gray-100 border-t border-gray-100 dark:divide-white/5 dark:border-white/5">
                @forelse ($lowStock as $product)
                    @php $left = (int) $product->stock; @endphp
                    <li class="flex items-center justify-between gap-3 px-5 py-3.5 sm:px-6">
                        <a href="{{ route('admin.products.edit', $product) }}" class="truncate text-sm text-gray-700 hover:text-brand-500 dark:text-gray-300">{{ $product->name }}</a>
                        @if ($left === 0)
                            <span class="shrink-0 rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-medium text-red-600 dark:bg-red-500/15 dark:text-red-400">Out of stock</span>
                        @else
                            <span class="shrink-0 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-600 dark:bg-amber-500/15 dark:text-amber-400">{{ $left }} left</span>
                        @endif
                    </li>
                @empty
                    <li class="px-6 py-10 text-center text-sm text-gray-500">All products are well stocked.</li>
                @endforelse
            </ul>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.ApexCharts) return;

    const data = @json($chart);
    const isDark = () => document.documentElement.classList.contains('dark');
    const muted = (d) => (d ? '#98A2B3' : '#667085');
    const money = (v) => '₹' + Number(v).toLocaleString('en-IN', { maximumFractionDigits: 0 });
    const compact = (v) => {
        if (v >= 100000) return (v / 100000).toFixed(1).replace(/\.0$/, '') + 'L';
        if (v >= 1000) return (v / 1000).toFixed(1).replace(/\.0$/, '') + 'k';
        return Math.round(v);
    };

    // small deep-merge so each chart only states what is different
    const merge = (a, b) => {
        const out = Object.assign({}, a);
        Object.keys(b).forEach((k) => {
            const isObj = b[k] && typeof b[k] === 'object' && !Array.isArray(b[k]);
            out[k] = isObj && a[k] && typeof a[k] === 'object' ? merge(a[k], b[k]) : b[k];
        });
        return out;
    };

    const base = (d) => ({
        chart: { fontFamily: 'Outfit, sans-serif', toolbar: { show: false }, zoom: { enabled: false }, background: 'transparent' },
        theme: { mode: d ? 'dark' : 'light' },
        grid: {
            borderColor: d ? '#1D2939' : '#EEF0F4',
            strokeDashArray: 4,
            xaxis: { lines: { show: false } },
            yaxis: { lines: { show: true } },
        },
        dataLabels: { enabled: false },
        xaxis: {
            axisBorder: { show: false },
            axisTicks: { show: false },
            labels: { hideOverlappingLabels: true, rotate: 0, style: { colors: muted(d), fontSize: '12px' } },
        },
        yaxis: { labels: { style: { colors: muted(d), fontSize: '12px' } } },
        legend: { labels: { colors: muted(d) } },
        tooltip: { theme: d ? 'dark' : 'light' },
    });

    const mount = (id, build) => {
        const el = document.getElementById(id);
        if (!el) return;
        const chart = new ApexCharts(el, build(isDark()));
        chart.render();
        new MutationObserver(() => chart.updateOptions(build(isDark())))
            .observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    };

    // 1) Revenue area chart
    mount('chart-revenue', (d) => merge(base(d), {
        chart: { type: 'area', height: 320 },
        series: [{ name: 'Revenue', data: data.revenue }],
        colors: ['#465FFF'],
        stroke: { curve: 'smooth', width: 2.5 },
        fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.02, stops: [0, 100] } },
        markers: { size: 0, hover: { size: 5 } },
        xaxis: { categories: data.labels, tooltip: { enabled: false } },
        yaxis: { labels: { formatter: (v) => '₹' + compact(v) } },
        tooltip: { y: { formatter: (v) => money(v) } },
    }));

    // 2) Orders by status donut
    mount('chart-status', (d) => ({
        chart: { type: 'donut', height: 300, fontFamily: 'Outfit, sans-serif', background: 'transparent' },
        theme: { mode: d ? 'dark' : 'light' },
        series: data.statusSeries,
        labels: data.statusLabels,
        colors: data.statusColors,
        stroke: { width: 2, colors: [d ? '#101828' : '#ffffff'] },
        dataLabels: { enabled: false },
        legend: { position: 'bottom', fontSize: '13px', labels: { colors: muted(d) }, markers: { size: 6 } },
        tooltip: { theme: d ? 'dark' : 'light' },
        plotOptions: {
            pie: {
                donut: {
                    size: '72%',
                    labels: {
                        show: true,
                        name: { color: muted(d), fontSize: '13px' },
                        value: { color: d ? '#F2F4F7' : '#101828', fontSize: '26px', fontWeight: 600 },
                        total: {
                            show: true,
                            label: 'Orders',
                            color: muted(d),
                            formatter: (w) => w.globals.seriesTotals.reduce((a, b) => a + b, 0),
                        },
                    },
                },
            },
        },
    }));

    // 3) Orders per day columns
    mount('chart-orders', (d) => merge(base(d), {
        chart: { type: 'bar', height: 300 },
        series: [{ name: 'Orders', data: data.orders }],
        colors: ['#0BA5EC'],
        plotOptions: { bar: { columnWidth: '55%', borderRadius: 4, borderRadiusApplication: 'end' } },
        xaxis: { categories: data.labels, tooltip: { enabled: false } },
        yaxis: { forceNiceScale: true, labels: { formatter: (v) => Math.round(v) } },
        tooltip: { y: { formatter: (v) => v + (v === 1 ? ' order' : ' orders') } },
    }));

    // 4) Products by category (horizontal bars)
    mount('chart-categories', (d) => merge(base(d), {
        chart: { type: 'bar', height: 300 },
        series: [{ name: 'Products', data: data.catSeries }],
        colors: ['#465FFF'],
        plotOptions: { bar: { horizontal: true, barHeight: '48%', borderRadius: 4 } },
        dataLabels: { enabled: true, style: { fontSize: '12px' } },
        xaxis: { categories: data.catLabels, labels: { formatter: (v) => Math.round(v) } },
        grid: { xaxis: { lines: { show: true } }, yaxis: { lines: { show: false } } },
        tooltip: { y: { formatter: (v) => v + (v === 1 ? ' product' : ' products') } },
    }));
});
</script>
@endpush