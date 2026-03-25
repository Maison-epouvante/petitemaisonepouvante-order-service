<?php

namespace App\Jobs;

use App\Services\RabbitMQService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class OrderCreatedJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $order;

    /**
     * Create a new job instance.
     */
    public function __construct($order)
    {
        $this->order = $order;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        try {
            $rabbitMQ = new RabbitMQService();
            
            // Publier l'événement de création de commande
            $rabbitMQ->publish('order.created', [
                'order_id' => $this->order->id,
                'user_id' => $this->order->user_id,
                'total' => $this->order->total,
                'status' => $this->order->status,
                'shipping_address' => $this->order->shipping_address,
                'created_at' => $this->order->created_at->toIso8601String(),
                'items' => $this->order->items->map(function($item) {
                    return [
                        'product_id' => $item->product_id,
                        'name'       => $item->name,
                        'quantity'   => $item->quantity,
                        'price'      => $item->price,
                    ];
                })->toArray()
            ]);

            \Log::info("Événement order.created publié pour la commande {$this->order->id}");
        } catch (\Exception $e) {
            \Log::error("Erreur lors de la publication de l'événement order.created: " . $e->getMessage());
            throw $e;
        }
    }
}
