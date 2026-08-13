<?php

namespace App\Console\Commands;

use Junges\Kafka\Facades\Kafka;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('test:check-kafka-publish')]
#[Description('Command description')]
class CheckKafkaPublish extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $consumer = Kafka::consumer([config('kafka.topic_events')], brokers: config('kafka.brokers'))
            ->withHandler(function ($message) {
                $this->info('Received message: ' . $message->getBody());
            })
            ->build();

        $this->info('Listening for messages on topic: ' . config('kafka.topic_events'));

        $consumer->consume();
    }
}
