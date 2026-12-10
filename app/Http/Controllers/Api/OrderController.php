<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::with('items.product')->latest()->get();

        return response()->json([
            'status' => 'success',
            'data' => $orders
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'payment_method' => 'required|string|in:cash,qris,debit,transfer',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        try {
            $order = DB::transaction(function () use ($validated) {
                $totalAmount = 0;
                $orderItemsData = [];

                foreach ($validated['items'] as $item) {
                    // Kunci baris produk di PostgreSQL selama transaksi berlangsung (anti race condition)
                    $product = Product::lockForUpdate()->findOrFail($item['product_id']);

                    if ($product->stock < $item['quantity']) {
                        throw new \Exception("Stok produk '{$product->name}' tidak mencukupi (Sisa: {$product->stock}).");
                    }

                    $subtotal = $product->price * $item['quantity'];
                    $totalAmount += $subtotal;

                    $orderItemsData[] = [
                        'product' => $product,
                        'quantity' => $item['quantity'],
                        'unit_price' => $product->price,
                        'subtotal' => $subtotal,
                    ];
                }

                // 1. Buat header transaksi (Order)
                $order = Order::create([
                    'invoice_number' => 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
                    'total_amount' => $totalAmount,
                    'payment_method' => $validated['payment_method'],
                ]);

                // 2. Simpan detail item, potong stok, dan catat mutasi stok keluar
                foreach ($orderItemsData as $data) {
                    $order->items()->create([
                        'product_id' => $data['product']->id,
                        'quantity' => $data['quantity'],
                        'unit_price' => $data['unit_price'],
                        'subtotal' => $data['subtotal'],
                    ]);

                    $data['product']->decrement('stock', $data['quantity']);

                    StockMovement::create([
                        'product_id' => $data['product']->id,
                        'type' => 'out',
                        'quantity' => $data['quantity'],
                        'note' => "Penjualan ({$order->invoice_number})",
                    ]);
                }

                return $order->load('items.product');
            });

            return response()->json([
                'status' => 'success',
                'message' => 'Transaksi berhasil diproses',
                'data' => $order
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 422);
        }
    }

    public function show(Order $order)
    {
        return response()->json([
            'status' => 'success',
            'data' => $order->load('items.product')
        ]);
    }
}
