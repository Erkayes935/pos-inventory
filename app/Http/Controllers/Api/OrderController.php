<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');

        $query = Order::with(['items.product', 'user'])->latest();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'ILIKE', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'ILIKE', "%{$search}%"));
            });
        }

        return response()->json([
            'status' => 'success',
            'data' => $query->paginate(10),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'payment_method' => 'required|string|in:cash,qris,debit,transfer,midtrans',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'paid_amount' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
        ]);

        try {
            $order = DB::transaction(function () use ($validated, $request) {
                $subtotalAmount = 0;
                $orderItemsData = [];

                foreach ($validated['items'] as $item) {
                    $product = Product::lockForUpdate()->findOrFail($item['product_id']);

                    if ($product->stock < $item['quantity']) {
                        throw new \Exception("Stok produk '{$product->name}' tidak mencukupi (Sisa: {$product->stock}).");
                    }

                    $subtotal = $product->price * $item['quantity'];
                    $subtotalAmount += $subtotal;

                    $orderItemsData[] = [
                        'product' => $product,
                        'quantity' => $item['quantity'],
                        'unit_price' => $product->price,
                        'subtotal' => $subtotal,
                    ];
                }

                $discountAmount = min((float) ($validated['discount_amount'] ?? 0), $subtotalAmount);
                $totalAmount = max(0, $subtotalAmount - $discountAmount);
                $isMidtrans = $validated['payment_method'] === 'midtrans';

                if ($isMidtrans && $totalAmount < 1) {
                    throw new \Exception('Nominal pembayaran Midtrans minimal Rp 1.');
                }

                if ($isMidtrans) {
                    $paidAmount = 0;
                    $changeAmount = 0;
                    $paymentStatus = 'pending';
                } else {
                    $paidAmount = $validated['payment_method'] === 'cash'
                        ? (float) ($validated['paid_amount'] ?? $totalAmount)
                        : $totalAmount;

                    if ($paidAmount < $totalAmount) {
                        throw new \Exception('Jumlah uang bayar kurang dari total belanja.');
                    }

                    $changeAmount = $paidAmount - $totalAmount;
                    $paymentStatus = 'paid';
                }

                $order = Order::create([
                    'user_id' => $request->user()?->id,
                    'invoice_number' => 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
                    'total_amount' => $totalAmount,
                    'discount_amount' => $discountAmount,
                    'paid_amount' => $paidAmount,
                    'change_amount' => $changeAmount,
                    'payment_method' => $validated['payment_method'],
                    'payment_status' => $paymentStatus,
                ]);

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

                return $order;
            });

            if ($order->payment_method === 'midtrans') {
                $snapUrl = config('services.midtrans.is_production')
                    ? 'https://app.midtrans.com/snap/v1/transactions'
                    : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

                $response = Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
                    ->acceptJson()
                    ->connectTimeout(20)
                    ->timeout(35)
                    ->post($snapUrl, [
                        'transaction_details' => [
                            'order_id' => $order->invoice_number,
                            'gross_amount' => (int) round($order->total_amount),
                        ],
                    ]);

                if ($response->failed() || ! $response->json('token')) {
                    $order->update(['payment_status' => 'failed']);

                    return response()->json([
                        'status' => 'error',
                        'message' => 'Gagal membuat transaksi Midtrans.',
                        'detail' => $response->json(),
                    ], 502);
                }

                $order->update([
                    'snap_token' => $response->json('token'),
                ]);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Transaksi berhasil diproses',
                'data' => $order->fresh(['items.product', 'user']),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function midtransWebhook(Request $request)
    {
        $orderId = (string) $request->input('order_id');
        $statusCode = (string) $request->input('status_code');
        $grossAmount = (string) $request->input('gross_amount');
        $signature = (string) $request->input('signature_key');

        $serverKey = (string) config('services.midtrans.server_key');
        $secretKey = (string) config('services.midtrans.signature_secret_key');

        $valid = hash_equals(hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey), $signature)
            || ($secretKey !== '' && hash_equals(hash('sha512', $orderId . $statusCode . $grossAmount . $secretKey), $signature));

        if (! $valid) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid signature',
            ], 403);
        }

        $order = Order::where('invoice_number', $orderId)->first();
        if (! $order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Order not found',
            ], 404);
        }

        if ($order->payment_status === 'paid') {
            return response()->json([
                'status' => 'success',
                'message' => 'Already paid',
            ]);
        }

        $txStatus = $request->input('transaction_status');
        $fraudStatus = $request->input('fraud_status');

        $newStatus = match (true) {
            $txStatus === 'settlement' => 'paid',
            $txStatus === 'capture' && $fraudStatus === 'accept' => 'paid',
            $txStatus === 'pending' => 'pending',
            $txStatus === 'expire' => 'expired',
            in_array($txStatus, ['cancel', 'deny'], true) => 'failed',
            default => $order->payment_status,
        };

        $order->update([
            'payment_status' => $newStatus,
            'paid_amount' => $newStatus === 'paid' ? $order->total_amount : $order->paid_amount,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Webhook diproses',
        ]);
    }

    public function show(Order $order)
    {
        return response()->json([
            'status' => 'success',
            'data' => $order->load(['items.product', 'user']),
        ]);
    }
}
