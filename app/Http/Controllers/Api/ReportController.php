<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function summary(Request $request)
    {
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $orderQuery = Order::query();

        if ($startDate && $endDate) {
            $orderQuery->whereBetween('created_at', [
                $startDate . ' 00:00:00',
                $endDate . ' 23:59:59'
            ]);
        }

        $totalRevenue = (float) $orderQuery->sum('total_amount');
        $totalTransactions = $orderQuery->count();

        // 5 Produk Terlaris
        $topProducts = OrderItem::select(
                'product_id',
                DB::raw('SUM(quantity) as total_sold'),
                DB::raw('SUM(subtotal) as total_revenue')
            )
            ->with('product:id,sku,name,stock')
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->limit(5)
            ->get();

        // Peringatan Produk dengan Stok Menipis (<= 5)
        $lowStockProducts = Product::where('stock', '<=', 5)
            ->select('id', 'sku', 'name', 'stock')
            ->orderBy('stock', 'asc')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'period' => [
                    'start_date' => $startDate ?? 'all_time',
                    'end_date' => $endDate ?? 'all_time',
                ],
                'total_revenue' => $totalRevenue,
                'total_transactions' => $totalTransactions,
                'top_products' => $topProducts,
                'low_stock_alerts' => $lowStockProducts,
            ]
        ]);
    }
}
