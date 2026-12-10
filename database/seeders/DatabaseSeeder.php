<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Demo Admin & Kasir
        User::create([
            'name' => 'Admin Utama',
            'email' => 'admin@toko.com',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        User::create([
            'name' => 'Kasir Shift 1',
            'email' => 'kasir@toko.com',
            'password' => 'password123',
            'role' => 'cashier',
        ]);

        // 2. Kategori Produk
        $minuman = Category::create([
            'name' => 'Minuman',
            'description' => 'Kopi, teh, dan minuman segar kemasan',
        ]);

        $makanan = Category::create([
            'name' => 'Makanan & Snack',
            'description' => 'Roti, kue, dan makanan ringan',
        ]);

        // 3. Produk & Log Stok Masuk Awal
        $items = [
            ['category_id' => $minuman->id, 'sku' => 'MNM-001', 'name' => 'Es Kopi Susu Gula Aren', 'price' => 18000, 'stock' => 25],
            ['category_id' => $minuman->id, 'sku' => 'MNM-002', 'name' => 'Matcha Latte Dingin', 'price' => 22000, 'stock' => 15],
            ['category_id' => $minuman->id, 'sku' => 'MNM-003', 'name' => 'Lemon Tea Segar', 'price' => 12000, 'stock' => 4],
            ['category_id' => $makanan->id, 'sku' => 'MKN-001', 'name' => 'Croissant Butter', 'price' => 20000, 'stock' => 12],
            ['category_id' => $makanan->id, 'sku' => 'MKN-002', 'name' => 'Kentang Goreng Crispy', 'price' => 15000, 'stock' => 3],
        ];

        $createdProducts = [];
        foreach ($items as $item) {
            $product = Product::create($item);
            $createdProducts[$item['sku']] = $product;

            StockMovement::create([
                'product_id' => $product->id,
                'type' => 'in',
                'quantity' => $product->stock,
                'note' => 'Stok awal (Seeder)',
            ]);
        }

        // 4. Contoh 1 Transaksi Penjualan Awal
        $kopi = $createdProducts['MNM-001'];
        $croissant = $createdProducts['MKN-001'];

        $order = Order::create([
            'invoice_number' => 'INV-' . now()->format('Ymd') . '-DEMO1',
            'total_amount' => ($kopi->price * 2) + ($croissant->price * 1),
            'payment_method' => 'qris',
        ]);

        $order->items()->create([
            'product_id' => $kopi->id,
            'quantity' => 2,
            'unit_price' => $kopi->price,
            'subtotal' => $kopi->price * 2,
        ]);
        $kopi->decrement('stock', 2);
        StockMovement::create([
            'product_id' => $kopi->id,
            'type' => 'out',
            'quantity' => 2,
            'note' => "Penjualan ({$order->invoice_number})",
        ]);

        $order->items()->create([
            'product_id' => $croissant->id,
            'quantity' => 1,
            'unit_price' => $croissant->price,
            'subtotal' => $croissant->price * 1,
        ]);
        $croissant->decrement('stock', 1);
        StockMovement::create([
            'product_id' => $croissant->id,
            'type' => 'out',
            'quantity' => 1,
            'note' => "Penjualan ({$order->invoice_number})",
        ]);
    }
}
