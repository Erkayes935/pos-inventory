<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockMovement;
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

        public function export(Request $request)
    {
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $format = $request->query('format', 'xls'); // default: xls (Excel)

        $query = Order::with(['user', 'items.product'])->latest();

        if ($startDate && $endDate) {
            $query->whereBetween('created_at', [
                $startDate . ' 00:00:00',
                $endDate . ' 23:59:59'
            ]);
        }

        $orders = $query->get();
        $dateSuffix = now()->format('Ymd-His');

        // Jika user memilih format Excel (.xls)
        if ($format === 'xls') {
            $filename = "laporan-penjualan-{$dateSuffix}.xls";

            $html = '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
            $html .= '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head>';
            $html .= '<body><table border="1">';
            $html .= '<thead><tr style="background-color:#4f46e5;color:#ffffff;font-weight:bold;">
                        <th>No. Invoice</th>
                        <th>Tanggal Transaksi</th>
                        <th>Kasir</th>
                        <th>Metode Pembayaran</th>
                        <th>Total Belanja (Rp)</th>
                        <th>Uang Bayar (Rp)</th>
                        <th>Kembalian (Rp)</th>
                        <th>Detail Item</th>
                      </tr></thead><tbody>';

            foreach ($orders as $order) {
                $itemsSummary = $order->items->map(function ($item) {
                    $name = $item->product ? $item->product->name : 'Produk';
                    return "{$name} ({$item->quantity}x)";
                })->implode(', ');

                $html .= '<tr>';
                $html .= '<td>' . e($order->invoice_number) . '</td>';
                $html .= '<td>' . e($order->created_at->format('Y-m-d H:i:s')) . '</td>';
                $html .= '<td>' . e($order->user ? $order->user->name : '-') . '</td>';
                $html .= '<td>' . e(strtoupper($order->payment_method)) . '</td>';
                $html .= '<td>' . (float) $order->total_amount . '</td>';
                $html .= '<td>' . (float) $order->paid_amount . '</td>';
                $html .= '<td>' . (float) $order->change_amount . '</td>';
                $html .= '<td>' . e($itemsSummary) . '</td>';
                $html .= '</tr>';
            }

            $html .= '</tbody></table></body></html>';

            return response($html, 200, [
                'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"$filename\"",
            ]);
        }

        // Jika user memilih format CSV (.csv)
        $filename = "laporan-penjualan-{$dateSuffix}.csv";
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($orders) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($file, [
                'No. Invoice', 'Tanggal Transaksi', 'Kasir',
                'Metode Pembayaran', 'Total Belanja', 'Uang Bayar',
                'Kembalian', 'Detail Item'
            ]);

            foreach ($orders as $order) {
                $itemsSummary = $order->items->map(function ($item) {
                    $name = $item->product ? $item->product->name : 'Produk';
                    return "{$name} ({$item->quantity}x)";
                })->implode(', ');

                fputcsv($file, [
                    $order->invoice_number,
                    $order->created_at->format('Y-m-d H:i:s'),
                    $order->user ? $order->user->name : '-',
                    strtoupper($order->payment_method),
                    $order->total_amount,
                    $order->paid_amount,
                    $order->change_amount,
                    $itemsSummary,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }


    public function stockMovements(Request $request)
    {
        $type = $request->query('type');

        $query = StockMovement::with('product:id,sku,name')->latest();

        if (in_array($type, ['in', 'out'])) {
            $query->where('type', $type);
        }

        return response()->json([
            'status' => 'success',
            'data' => $query->paginate(10)
        ]);
    }
}
