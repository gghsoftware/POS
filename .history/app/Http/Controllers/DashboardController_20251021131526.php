<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // Optional filters (safe defaults)
        $storeId = $request->integer('store_id');
        $days    = max(7, min(60, $request->integer('days', 7))); // 7..60

        $tz = 'Asia/Manila';
        $today     = Carbon::now($tz)->startOfDay();
        $tomorrow  = (clone $today)->copy()->addDay();
        $monthStart= Carbon::now($tz)->startOfMonth();
        $now       = Carbon::now($tz);

        // Base query with optional store filter
        $base = Order::query();
        if ($storeId) {
            $base->where('store_id', $storeId);
        }

        // Top-line KPIs
        $todaySales = (clone $base)
            ->where('order_date', '>=', $today)
            ->where('order_date', '<', $tomorrow)
            ->sum('total_grand');

        $monthSales = (clone $base)
            ->where('order_date', '>=', $monthStart)
            ->where('order_date', '<', $now)
            ->sum('total_grand');

        $ordersToday = (clone $base)
            ->whereBetween('order_date', [$today, $tomorrow])
            ->count();

        $ordersThisMonth = (clone $base)
            ->whereBetween('order_date', [$monthStart, $now])
            ->count();

        $aovThisMonth = $ordersThisMonth > 0 ? round($monthSales / $ordersThisMonth, 2) : 0.00;

        // Orders by status (all-time, filterable by store)
        $statusCounts = (clone $base)
            ->select('status', DB::raw('COUNT(*) as cnt'))
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->all();

        // Revenue trend (last N days)
        $from = Carbon::now($tz)->startOfDay()->subDays($days - 1);
        $trend = (clone $base)
            ->selectRaw('DATE(CONVERT_TZ(order_date, "+00:00", "' . $this->toTzOffset($tz) . '")) as d, SUM(total_grand) as revenue')
            ->where('order_date', '>=', $from->copy()->subHours(16)) // guard for TZ drift
            ->groupBy('d')
            ->orderBy('d')
            ->get()
            ->keyBy('d');

        $labels = [];
        $revenue = [];
        for ($d = $from->copy(); $d->lte($now); $d->addDay()) {
            $key = $d->toDateString();
            $labels[] = $key;
            $revenue[] = (float)($trend[$key]->revenue ?? 0);
        }

        // Top sellers (by revenue this month)
        $topSellers = (clone $base)
            ->select('seller_id', DB::raw('COUNT(*) as orders'), DB::raw('SUM(total_grand) as revenue'))
            ->whereBetween('order_date', [$monthStart, $now])
            ->whereNotNull('seller_id')
            ->groupBy('seller_id')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get()
            ->map(function ($row) {
                $user = User::find($row->seller_id);
                return [
                    'seller_id' => $row->seller_id,
                    'name'      => $user->full_name ?? ('User #' . $row->seller_id),
                    'orders'    => (int)$row->orders,
                    'revenue'   => (float)$row->revenue,
                ];
            });

        // Data for graphs (Revenue by Seller and Order Status Distribution)
        $sellerRevenueData = $topSellers->mapWithKeys(function ($seller) {
            return [$seller['name'] => $seller['revenue']];
        });
        $sellerLabels = $topSellers->pluck('name')->toArray();
        $sellerRevenue = $sellerRevenueData->toArray();

        // Pie chart data for Order Status Distribution
        $orderStatusLabels = array_keys($statusCounts);
        $orderStatusCounts = array_values($statusCounts);

        return view('dashboard', [
            'todaySales'      => number_format($todaySales, 2),
            'monthSales'      => number_format($monthSales, 2),
            'ordersToday'     => $ordersToday,
            'ordersThisMonth' => $ordersThisMonth,
            'aovThisMonth'    => number_format($aovThisMonth, 2),
            'statusCounts'    => $statusCounts,
            'labels'          => $labels,
            'revenue'         => $revenue,
            'topSellers'      => $topSellers,
            'storeId'         => $storeId,
            'days'            => $days,
            'sellerLabels'    => $sellerLabels,
            'sellerRevenue'   => $sellerRevenue,
            'orderStatusLabels' => $orderStatusLabels,
            'orderStatusCounts' => $orderStatusCounts,
        ]);
    }

    /**
     * Convert IANA TZ to MySQL offset string (rough helper for common fixed zones).
     * Asia/Manila is UTC+8.
     */
    private function toTzOffset(string $tz): string
    {
        return match ($tz) {
            'Asia/Manila' => '+08:00',
            default => '+00:00',
        };
    }
}
