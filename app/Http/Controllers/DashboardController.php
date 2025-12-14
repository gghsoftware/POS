<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $tz = 'Asia/Manila';

        // ---------------------------------------------------------------------
        // FILTERS FROM REQUEST
        // ---------------------------------------------------------------------
        $storeId  = $request->integer('store_id');              // 0 = all stores
        $days     = max(7, min(60, $request->integer('days', 7)));
        $viewMode = $request->input('view_mode', 'date');       // 'date' or 'batch'
        $batchId  = $request->input('batch_no');                // UI label batch_no, DB column batch_id

        // Date filter (for date mode)
        $filterDateInput = $request->input('date');
        if ($filterDateInput) {
            $filterDate = Carbon::parse($filterDateInput, $tz)->startOfDay();
        } else {
            $filterDate = Carbon::now($tz)->startOfDay();
        }
        $filterDateEnd = (clone $filterDate)->copy()->addDay();

        // Today / month ranges (for KPIs)
        $today      = Carbon::now($tz)->startOfDay();
        $tomorrow   = (clone $today)->copy()->addDay();
        $monthStart = Carbon::now($tz)->startOfMonth();
        $now        = Carbon::now($tz);

        // Check if orders table has total_cost (for markup)
        $hasTotalCost = Schema::hasColumn('orders', 'total_cost');

        // ---------------------------------------------------------------------
        // BASE QUERY (STORE FILTER ONLY)
        // ---------------------------------------------------------------------
        $base = Order::query();
        if ($storeId) {
            $base->where('store_id', $storeId);
        }

        // ---------------------------------------------------------------------
        // TOP-LINE KPIs (ALWAYS TODAY / THIS MONTH, NOT AFFECTED BY date/batch FILTERS)
        // ---------------------------------------------------------------------
        $todaySales = (clone $base)
            ->whereBetween('order_date', [$today, $tomorrow])
            ->sum('total_grand');

        $monthSales = (clone $base)
            ->whereBetween('order_date', [$monthStart, $now])
            ->sum('total_grand');

        $ordersToday = (clone $base)
            ->whereBetween('order_date', [$today, $tomorrow])
            ->count();

        $ordersThisMonth = (clone $base)
            ->whereBetween('order_date', [$monthStart, $now])
            ->count();

        $aovThisMonth = $ordersThisMonth > 0 ? round($monthSales / $ordersThisMonth, 2) : 0.00;

        // ---------------------------------------------------------------------
        // STATUS COUNTS (ALL-TIME, STORE-FILTERED)
        // ---------------------------------------------------------------------
        $statusCounts = (clone $base)
            ->select('status', DB::raw('COUNT(*) as cnt'))
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->all();

        // ---------------------------------------------------------------------
        // REVENUE TREND (LAST N DAYS, STORE-FILTERED)
        // ---------------------------------------------------------------------
        $from = Carbon::now($tz)->startOfDay()->subDays($days - 1);
        $trend = (clone $base)
            ->selectRaw(
                'DATE(CONVERT_TZ(order_date, "+00:00", "' . $this->toTzOffset($tz) . '")) as d, ' .
                'SUM(total_grand) as revenue'
            )
            ->where('order_date', '>=', $from->copy()->subHours(16))
            ->groupBy('d')
            ->orderBy('d')
            ->get()
            ->keyBy('d');

        $labels  = [];
        $revenue = [];
        for ($d = $from->copy(); $d->lte($now); $d->addDay()) {
            $key       = $d->toDateString();
            $labels[]  = $key;
            $revenue[] = (float)($trend[$key]->revenue ?? 0);
        }

        // =====================================================================
        // SALES REPORTING — USE A FILTERED SCOPE (viewScope)
        // =====================================================================

        // Panel 1: Overall sales (store filter only)
        $overall = $this->aggregateSales((clone $base), $hasTotalCost);

        // Panel 1: Date / Batch viewScope
        $viewScope = (clone $base);

        if ($viewMode === 'batch' && $batchId) {
            // IMPORTANT: orders table uses batch_id
            $viewScope->where('batch_id', $batchId);
        } else {
            // Date view
            $viewScope->whereBetween('order_date', [$filterDate, $filterDateEnd]);
        }

        // For debugging/visibility: count orders in current view
        $viewOrdersCount = (clone $viewScope)->count();

        // Aggregated totals for this view
        $viewStats = $this->aggregateSales($viewScope, $hasTotalCost);

        // Panel 2: Seller totals for current view
        if ($hasTotalCost) {
            $sellerStatsRaw = (clone $viewScope)
                ->whereNotNull('seller_id')
                ->select(
                    'seller_id',
                    DB::raw('SUM(total_grand) as total_sales'),
                    DB::raw('COALESCE(SUM(total_cost),0) as total_cost')
                )
                ->groupBy('seller_id')
                ->get();
        } else {
            $sellerStatsRaw = (clone $viewScope)
                ->whereNotNull('seller_id')
                ->select(
                    'seller_id',
                    DB::raw('SUM(total_grand) as total_sales')
                )
                ->groupBy('seller_id')
                ->get();
        }

        // Your users table uses user_id as PK
        $userNames = User::whereIn('user_id', $sellerStatsRaw->pluck('seller_id'))
            ->get()
            ->keyBy('user_id');

        $sellerStats = $sellerStatsRaw->map(function ($row) use ($userNames, $hasTotalCost) {
            $totalSales = (float)$row->total_sales;
            $totalCost  = $hasTotalCost ? (float)($row->total_cost ?? 0) : 0.0;

            if ($hasTotalCost) {
                $markupAmount  = max(0, $totalSales - $totalCost);
                $markupPercent = $totalCost > 0 ? round($markupAmount / $totalCost * 100, 2) : 0.0;
            } else {
                $markupAmount  = 0.0;
                $markupPercent = 0.0;
            }

            $user = $userNames->get($row->seller_id);

            return [
                'seller_id'      => $row->seller_id,
                'name'           => $user->full_name ?? $user->name ?? ('User #' . $row->seller_id),
                'total_sales'    => $totalSales,
                'total_cost'     => $totalCost,
                'markup_amount'  => $markupAmount,
                'markup_percent' => $markupPercent,
            ];
        });

        // Bar chart: top 5 sellers based on current view
        $topSellersForChart = $sellerStats->sortByDesc('total_sales')->take(5)->values();
        $sellerLabels       = $topSellersForChart->pluck('name')->toArray();
        $sellerRevenue      = $topSellersForChart->pluck('total_sales')->toArray();

        // Pie chart: order status (overall)
        $orderStatusLabels = array_keys($statusCounts);
        $orderStatusCounts = array_values($statusCounts);

        return view('dashboard', [
            // KPIs
            'todaySales'        => number_format($todaySales, 2),
            'monthSales'        => number_format($monthSales, 2),
            'ordersToday'       => $ordersToday,
            'ordersThisMonth'   => $ordersThisMonth,
            'aovThisMonth'      => number_format($aovThisMonth, 2),

            // Status + trend
            'statusCounts'      => $statusCounts,
            'labels'            => $labels,
            'revenue'           => $revenue,

            // Filters
            'storeId'           => $storeId,
            'days'              => $days,
            'filterDate'        => $filterDate->toDateString(),
            'batchNo'           => $batchId,
            'viewMode'          => $viewMode,

            // View scope metadata
            'viewOrdersCount'   => $viewOrdersCount,

            // Seller + panels
            'sellerLabels'      => $sellerLabels,
            'sellerRevenue'     => $sellerRevenue,
            'orderStatusLabels' => $orderStatusLabels,
            'orderStatusCounts' => $orderStatusCounts,
            'overall'           => $overall,
            'viewStats'         => $viewStats,
            'sellerStats'       => $sellerStats,
            'hasTotalCost'      => $hasTotalCost,
        ]);
    }

    /**
     * Aggregate totals + markup for a query.
     */
    private function aggregateSales($query, bool $hasTotalCost): array
    {
        if ($hasTotalCost) {
            $row = $query
                ->selectRaw(
                    'COALESCE(SUM(total_grand),0) as total_sales, ' .
                    'COALESCE(SUM(total_cost),0) as total_cost'
                )
                ->first();

            $totalSales = (float)$row->total_sales;
            $totalCost  = (float)$row->total_cost;

            $markupAmount  = max(0, $totalSales - $totalCost);
            $markupPercent = $totalCost > 0 ? round($markupAmount / $totalCost * 100, 2) : 0.0;
        } else {
            $row = $query
                ->selectRaw('COALESCE(SUM(total_grand),0) as total_sales')
                ->first();

            $totalSales    = (float)$row->total_sales;
            $totalCost     = 0.0;
            $markupAmount  = 0.0;
            $markupPercent = 0.0;
        }

        return [
            'total_sales'    => $totalSales,
            'total_cost'     => $totalCost,
            'markup_amount'  => $markupAmount,
            'markup_percent' => $markupPercent,
        ];
    }

    /**
     * Convert IANA TZ to MySQL offset string.
     */
    private function toTzOffset(string $tz): string
    {
        return match ($tz) {
            'Asia/Manila' => '+08:00',
            default       => '+00:00',
        };
    }
}
