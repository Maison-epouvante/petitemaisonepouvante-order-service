<?php

namespace App\Services;

use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class RabbitMQService
{
    protected $connection;
    protected $channel;

    public function __construct()
    {
        if (env('RABBITMQ_ENABLED', 'true') === 'false') {
            return;
        }
        try {
            $this->connection = new AMQPStreamConnection(
                env('RABBITMQ_HOST', 'rabbitmq'),
                env('RABBITMQ_PORT', 5672),
                env('RABBITMQ_USER', 'admin'),
                env('RABBITMQ_PASSWORD', 'admin'),
                env('RABBITMQ_VHOST', '/')
            );
            $this->channel = $this->connection->channel();
        } catch (\Exception $e) {
            $this->connection = null;
            $this->channel = null;
        }
    }

    /**
     * Publier un message dans une queue
     */
    public function publish($queue, $message)
    {
        if (!$this->channel) {
            return;
        }
        // Déclarer la queue (crée si n'existe pas)
        $this->channel->queue_declare(
            $queue,      // nom de la queue
            false,       // passive
            true,        // durable (survit au redémarrage)
            false,       // exclusive
            false        // auto_delete
        );

        // Créer le message
        $msg = new AMQPMessage(
            json_encode($message),
            ['delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT]
        );

        // Publier le message
        $this->channel->basic_publish($msg, '', $queue);

        \Log::info("Message publié dans la queue {$queue}", $message);
    }

    /**
     * Fermer la connexion
     */
    public function close()
    {
        $this->channel->close();
        $this->connection->close();
    }

    public function __destruct()
    {
        if ($this->channel && $this->connection) {
            $this->close();
        }
    }
}
