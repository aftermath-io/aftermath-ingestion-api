<?php

namespace App\Services;

use Junges\Kafka\Facades\Kafka;
use Junges\Kafka\Message\Message;

final class KafkaEventPublisher
{
    public function publishEvent(string $dsn, array $payload)
    {
        $message = new Message(
            key: $dsn,
            body: json_encode($payload),
        );

        Kafka::publish(config('kafka.brokers'))
            ->onTopic(config('kafka.topic_events'))
            ->withMessage($message)
            ->send();

        logger()->debug('Published message via ' . config('kafka.topic_events'), [
            'message' => $message,
        ]);
    }

    public function publishTrace(string $dsn, array $payload)
    {
        $message = new Message(
            key: $dsn,
            body: json_encode($payload),
        );

        Kafka::publish(config('kafka.brokers'))
            ->onTopic(config('kafka.topic_traces'))
            ->withMessage($message)
            ->send();

        logger()->debug('Published message via ' . config('kafka.topic_traces'), [
            'message' => $message,
        ]);
    }
}
