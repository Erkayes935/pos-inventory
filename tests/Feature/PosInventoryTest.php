<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PosInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_cannot_access_admin_product_creation(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        $category = Category::create(['name' => 'Minuman', 'description' => 'Aneka minuman']);

        Sanctum::actingAs($cashier);

        $response = $this->postJson('/api/products', [
            'category_id' => $category->id,
            'sku' => 'MIN-001',
            'name' => 'Es Teh Manis',
            'price' => 5000,
            'stock' => 20,
        ]);

        $response->assertStatus(403);
    }

    public function test_checkout_deducts_stock_and_records_stock_movement(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        $category = Category::create(['name' => 'Makanan']);
        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'MAK-001',
            'name' => 'Nasi Goreng',
            'price' => 15000,
            'stock' => 10,
        ]);

        Sanctum::actingAs($cashier);

        $response = $this->postJson('/api/orders', [
            'payment_method' => 'cash',
            'paid_amount' => 50000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3],
            ],
        ]);

        $response->assertStatus(201)
                 ->assertJsonPath('data.total_amount', 45000)
                 ->assertJsonPath('data.change_amount', 5000);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 7,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => 3,
        ]);
    }

    public function test_checkout_fails_when_stock_is_insufficient(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        $category = Category::create(['name' => 'Snack']);
        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'SNK-001',
            'name' => 'Keripik',
            'price' => 10000,
            'stock' => 2,
        ]);

        Sanctum::actingAs($cashier);

        $response = $this->postJson('/api/orders', [
            'payment_method' => 'cash',
            'paid_amount' => 50000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 5],
            ],
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 2]);
    }
}
