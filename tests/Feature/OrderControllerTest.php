<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_all_orders()
    {
        // Arrange
        Order::factory()->count(3)->create();

        // Act
        $response = $this->getJson('/api/orders');

        // Assert
        $response->assertStatus(200);
        $response->assertJsonCount(3);
    }

    public function test_can_create_order()
    {
        // Arrange
        $orderData = [
            'user_id' => 1,
            'total_amount' => 99.99,
            'status' => 'pending',
            'shipping_address' => '123 Test St'
        ];

        // Act
        $response = $this->postJson('/api/orders', $orderData);

        // Assert
        $response->assertStatus(201);
        $this->assertDatabaseHas('orders', [
            'user_id' => 1
        ]);
    }

    public function test_can_show_order()
    {
        // Arrange
        $order = Order::factory()->create();

        // Act
        $response = $this->getJson("/api/orders/{$order->id}");

        // Assert
        $response->assertStatus(200);
        $response->assertJson([
            'id' => $order->id
        ]);
    }

    public function test_can_delete_order()
    {
        // Arrange
        $order = Order::factory()->create();

        // Act
        $response = $this->deleteJson("/api/orders/{$order->id}");

        // Assert
        $response->assertStatus(200);
        $this->assertDatabaseMissing('orders', [
            'id' => $order->id
        ]);
    }
}
