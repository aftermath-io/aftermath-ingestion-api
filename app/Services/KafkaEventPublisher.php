<?php

namespace App\Services;

use Junges\Kafka\Facades\Kafka;
use Junges\Kafka\Message\Message;

final class KafkaEventPublisher
{
    public function publishEvent(string $dsn, array $payload): void
    {
        $this->publish(
            topic: config('kafka.topic_events'),
            dsn: $dsn,
            payload: $payload,
        );
    }

    public function publishTrace(string $dsn, array $payload): void
    {
        $this->publish(
            topic: config('kafka.topic_traces'),
            dsn: $dsn,
            payload: $payload,
        );
    }

    private function publish(string $topic, string $dsn, array $payload): void
    {
        $message = new Message(
            key: $dsn,
            body: json_encode($payload),
        );

        $producer = Kafka::publish(config('kafka.brokers'))
            ->onTopic($topic)
            ->withMessage($message);

        $options = [
            'security.protocol' => config('kafka.securityProtocol', 'PLAINTEXT'),
        ];

        if (config('kafka.securityProtocol') === 'SASL_SSL') {
            $options = array_merge($options, [
                'sasl.mechanisms' => config('kafka.sasl.mechanisms'),
                'sasl.username' => config('kafka.sasl.username'),
                'sasl.password' => config('kafka.sasl.password'),
                'ssl.ca.location' => config(
                    'kafka.ssl_ca_location',
                    '/etc/ssl/certs/ca-certificates.crt'
                ),
            ]);
        }

        $producer
            ->withConfigOptions($options)
            ->send();

        logger()->debug('Published Kafka message', [
            'topic' => $topic,
            'dsn' => $dsn,
        ]);
    }
}
