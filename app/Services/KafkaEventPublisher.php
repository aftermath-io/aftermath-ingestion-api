<?php

namespace App\Services;

use Junges\Kafka\Facades\Kafka;
use Junges\Kafka\Message\Message;

final class KafkaEventPublisher
{
    public function publish(string $projectId, array $payload)
    {
        $message = new Message(
            key: $projectId,
            body: json_encode($payload),
        );

        Kafka::publish(config('kafka.brokers'))
            ->onTopic(config('kafka.topic_events'))
            ->withMessage($message)
            ->send();
    }
}
