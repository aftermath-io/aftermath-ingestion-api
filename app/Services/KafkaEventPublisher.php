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
            body: $payload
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
                'request.timeout.ms' => '60000',
                'metadata.max.age.ms' => '180000',
                'socket.keepalive.enable' => 'true',
                'compression.codec' => config('kafka.compressionCodec', 'none'),
            ]);
        }

        logger()->info('Publishing Kafka message', [
            'topic' => $topic,
            'dsn' => $dsn,
            'broker' => config('kafka.brokers'),
            'protocol' => config('kafka.securityProtocol'),
            'mechanism' => config('kafka.sasl.mechanisms'),
            'hostname' => gethostname(),
        ]);

        $success = $producer
            ->withConfigOptions($options)
            ->send();

        logger()->info('Published Kafka message', [
            'topic' => $topic,
            'dsn' => $dsn,
            'success' => $success,
            'hostname' => gethostname(),
        ]);
    }
}
