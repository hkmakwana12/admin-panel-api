<?php
// app/Http/Controllers/Api/DashboardController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Product;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function stats()
    {
        $userStats = User::selectRaw('
            COUNT(*) as total,
            SUM(CASE WHEN status = "active" THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN status = "inactive" THEN 1 ELSE 0 END) as inactive,
            SUM(CASE WHEN status = "suspended" THEN 1 ELSE 0 END) as suspended
        ')->first();

        $productStats = Product::selectRaw('
            COUNT(*) as total,
            SUM(CASE WHEN status = "published" THEN 1 ELSE 0 END) as published,
            SUM(CASE WHEN status = "draft" THEN 1 ELSE 0 END) as draft,
            SUM(CASE WHEN status = "archived" THEN 1 ELSE 0 END) as archived,
            SUM(stock) as total_stock
        ')->first();

        $orderStats = Order::selectRaw('
            COUNT(*) as total,
            SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = "processing" THEN 1 ELSE 0 END) as processing,
            SUM(CASE WHEN status = "shipped" THEN 1 ELSE 0 END) as shipped,
            SUM(CASE WHEN status = "delivered" THEN 1 ELSE 0 END) as delivered,
            SUM(CASE WHEN status = "cancelled" THEN 1 ELSE 0 END) as cancelled,
            SUM(total_amount) as total_revenue
        ')->first();

        // Revenue chart data (last 6 months)
        $revenueData = Order::where('created_at', '>=', now()->subMonths(6))
            ->where('payment_status', 'paid')
            ->selectRaw('
                YEAR(created_at) as year,
                MONTH(created_at) as month,
                SUM(total_amount) as revenue,
                COUNT(*) as orders
            ')
            ->groupBy('year', 'month')
            ->orderBy('year', 'asc')
            ->orderBy('month', 'asc')
            ->get()
            ->map(function ($item) {
                return [
                    'month' => date('M Y', mktime(0, 0, 0, $item->month, 1, $item->year)),
                    'revenue' => (float) $item->revenue,
                    'orders' => $item->orders,
                ];
            });

        // Recent activities
        $recentActivities = [
            'recent_users' => User::latest()->take(5)->get(),
            'recent_orders' => Order::with('user')->latest()->take(5)->get(),
            'low_stock_products' => Product::where('stock', '<', 10)->latest()->take(5)->get(),
        ];

        return response()->json([
            'user_stats' => $userStats,
            'product_stats' => $productStats,
            'order_stats' => $orderStats,
            'revenue_data' => $revenueData,
            'recent_activities' => $recentActivities,
        ]);
    }
}
