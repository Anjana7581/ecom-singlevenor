<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $range = (int) $request->query('range', 30);
        $range = in_array($range, [7, 30, 90], true) ? $range : 30;

        $start = now()->subDays($range - 1)->startOfDay();
        $end = now()->endOfDay();
        $prevStart = $start->copy()->subDays($range);
        $prevEnd = $start->copy()->subSecond();

        $cur = $this->periodStats($start, $end);
        $prev = $this->periodStats($prevStart, $prevEnd);

        $customersNow = $this->newCustomers($start, $end);
        $customersPrev = $this->newCustomers($prevStart, $prevEnd);

        $kpis = [
            'revenue' => ['value' => $cur['revenue'], 'change' => $this->change($cur['revenue'], $prev['revenue'])],
            'orders' => ['value' => $cur['orders'], 'change' => $this->change($cur['orders'], $prev['orders'])],
            'aov' => ['value' => $cur['aov'], 'change' => $this->change($cur['aov'], $prev['aov'])],
            'customers' => ['value' => $customersNow, 'change' => $this->change($customersNow, $customersPrev)],
        ];

        // ----- daily series (revenue + orders) -----
        $daily = Order::whereBetween('created_at', [$start, $end])
            ->selectRaw(
                'DATE(created_at) as d, COUNT(*) as orders, COALESCE(SUM(CASE WHEN status != ? THEN total ELSE 0 END), 0) as revenue',
                ['cancelled']
            )
            ->groupBy('d')
            ->toBase()->get()->keyBy('d');

        $labels = [];
        $revenue = [];
        $orders = [];

        for ($i = 0; $i < $range; $i++) {
            $day = $start->copy()->addDays($i);
            $row = $daily->get($day->toDateString());

            $labels[] = $day->format('d M');
            $revenue[] = $row ? round((float) $row->revenue, 2) : 0;
            $orders[] = $row ? (int) $row->orders : 0;
        }

        // ----- orders by status -----
        $statusCounts = Order::whereBetween('created_at', [$start, $end])
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->toBase()->get()->pluck('c', 'status');

        $palette = [
            'pending' => '#F79009',
            'processing' => '#0BA5EC',
            'confirmed' => '#0BA5EC',
            'packed' => '#7A5AF8',
            'shipped' => '#465FFF',
            'out_for_delivery' => '#36BFFA',
            'delivered' => '#12B76A',
            'completed' => '#12B76A',
            'cancelled' => '#F04438',
            'refunded' => '#98A2B3',
        ];
        $fallback = ['#EE46BC', '#7A5AF8', '#36BFFA', '#667085'];

        $statusLabels = [];
        $statusSeries = [];
        $statusColors = [];

        foreach ($statusCounts as $status => $count) {
            $key = strtolower((string) $status);
            $statusLabels[] = ucwords(str_replace('_', ' ', $key));
            $statusSeries[] = (int) $count;
            $statusColors[] = $palette[$key] ?? $fallback[count($statusColors) % count($fallback)];
        }

        // ----- products per category -----
        $categories = Category::withCount('products')
            ->orderByDesc('products_count')
            ->take(6)->get()
            ->filter(fn ($c) => $c->products_count > 0)
            ->values();

        $lowStockQuery = Product::where('stock', '<=', 5);

        return view('pages.admin.dashboard', [
            'title' => 'Dashboard',
            'range' => $range,
            'kpis' => $kpis,
            'stats' => [
                'pending' => Order::where('status', 'pending')->count(),
                'products' => Product::count(),
                'active_products' => Product::where('is_active', true)->count(),
                'low_stock' => (clone $lowStockQuery)->count(),
                'customers' => User::where('is_admin', false)->count(),
            ],
            'recent' => Order::latest()->take(6)->get(),
            'lowStock' => (clone $lowStockQuery)->orderBy('stock')->take(6)->get(),
            'chart' => [
                'labels' => $labels,
                'revenue' => $revenue,
                'orders' => $orders,
                'statusLabels' => $statusLabels,
                'statusSeries' => $statusSeries,
                'statusColors' => $statusColors,
                'statusTotal' => array_sum($statusSeries),
                'catLabels' => $categories->pluck('name')->all(),
                'catSeries' => $categories->pluck('products_count')->map(fn ($n) => (int) $n)->all(),
            ],
        ]);
    }

    private function periodStats($from, $to): array
    {
        $row = Order::whereBetween('created_at', [$from, $to])
            ->selectRaw(
                'COUNT(*) as orders,
                 COALESCE(SUM(CASE WHEN status != ? THEN total ELSE 0 END), 0) as revenue,
                 COALESCE(SUM(CASE WHEN status != ? THEN 1 ELSE 0 END), 0) as valid_orders',
                ['cancelled', 'cancelled']
            )
            ->first();

        $valid = (int) $row->valid_orders;
        $revenue = (float) $row->revenue;

        return [
            'orders' => (int) $row->orders,
            'revenue' => $revenue,
            'aov' => $valid > 0 ? $revenue / $valid : 0.0,
        ];
    }

    private function newCustomers($from, $to): int
    {
        return User::where('is_admin', false)->whereBetween('created_at', [$from, $to])->count();
    }

    private function change(float|int $current, float|int $previous): ?float
    {
        if ($previous <= 0) {
            return null;
        }

        return round(($current - $previous) / $previous * 100, 1);
    }
}