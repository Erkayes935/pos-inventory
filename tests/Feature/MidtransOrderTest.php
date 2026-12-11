<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_midtrans_order_applies_discount_and_saves_snap_token(): void
    {
        config()->set('services.midtrans.server_key', 'test-server-key');
        config()->set('services.midtrans.is_production', false);

        Http::fake([
            '*/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-123',
            ], 201),
        ]);

        $user = User::factory()->create(['role' => 'cashier']);
        $category = Category::create(['name' => 'Makanan']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Kepiting Alaska',
            'sku' => 'MKN-003',
            'price' => 2500000,
            'stock' => 10,
        ]);

        $res = $this->actingAs($user, 'sanctum')->postJson('/api/orders', [
            'payment_method' => 'midtrans',
            'discount_amount' => 400000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 4],
            ],
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.total_amount', 9600000)
            ->assertJsonPath('data.discount_amount', 400000)
            ->assertJsonPath('data.payment_status', 'pending')
            ->assertJsonPath('data.snap_token', 'snap-token-123');

        Http::assertSent(fn ($req) => $req['transaction_details']['gross_amount'] === 9600000);
    }

    public function test_webhook_marks_order_paid_and_ignores_duplicate(): void
    {
        config()->set('services.midtrans.server_key', 'test-server-key');

        $user = User::factory()->create(['role' => 'cashier']);
        $order = Order::create([
            'user_id' => $user->id,
            'invoice_number' => 'INV-TEST-001',
            'total_amount' => 500000,
            'discount_amount' => 0,
            'paid_amount' => 0,
            'change_amount' => 0,
            'payment_method' => 'midtrans',
            'payment_status' => 'pending',
        ]);

        $sig = hash('sha512', 'INV-TEST-001' . '200' . '500000.00' . 'test-server-key');

        $payload = [
            'order_id' => 'INV-TEST-001',
            'status_code' => '200',
            'gross_amount' => '500000.00',
            'transaction_status' => 'settlement',
            'signature_key' => $sig,
        ];

        $this->postJson('/api/midtrans/webhook', $payload)->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertEquals(500000, $order->fresh()->paid_amount);

        // Webhook dobel tidak boleh mengembalikan status ke pending
        $this->postJson('/api/midtrans/webhook', array_merge($payload, [
            'transaction_status' => 'pending',
        ]))->assertOk();

        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_webhook_rejects_invalid_signature(): void
    {
        config()->set('services.midtrans.server_key', 'test-server-key');

        $this->postJson('/api/midtrans/webhook', [
            'order_id' => 'INV-TEST-001',
            'status_code' => '200',
            'gross_amount' => '500000.00',
            'transaction_status' => 'settlement',
            'signature_key' => 'salah',
        ])->assertStatus(403);
    }
}
