<?php

namespace Tests\Feature;

use App\Http\Requests\EventRequest;
use Tests\TestCase;

class EventRequestTest extends TestCase
{
    public function test_it_accepts_multiple_events(): void
    {
        $validated = $this->validatedEvents([
            [
                'event_id' => '9c2a8d2e-b5af-4fce-8d2e-6c02d77b707e',
                'type' => 'log',
                'timestamp' => '2026-08-17T12:00:00Z',
                'environment' => 'production',
                'payload' => [
                    'log' => ['message' => 'First event'],
                ],
            ],
            [
                'event_id' => '6cfcbf2c-9dce-41e9-b9d2-c1383d6b4dfb',
                'type' => 'log',
                'timestamp' => '2026-08-17T12:01:00Z',
                'environment' => 'production',
                'payload' => [
                    'log' => ['message' => 'Second event'],
                ],
            ],
        ]);

        $this->assertCount(2, $validated['events']);
        $this->assertSame('First event', $validated['events'][0]['payload']['log']['message']);
        $this->assertSame('Second event', $validated['events'][1]['payload']['log']['message']);
    }

    public function test_it_normalizes_sentry_exception_payloads(): void
    {
        $validated = $this->validatedEvents([[
            'event_id' => '9c2a8d2e-b5af-4fce-8d2e-6c02d77b707e',
            'type' => 'exception',
            'timestamp' => '2026-08-17T12:00:00Z',
            'environment' => 'production',
            'payload' => [
                'level' => 'fatal',
                'exception' => [
                    'values' => [[
                        'type' => 'RuntimeException',
                        'value' => 'Unable to connect',
                        'mechanism' => ['handled' => false, 'type' => 'generic'],
                        'stacktrace' => [
                            'frames' => [[
                                'filename' => '/app/Worker.php',
                                'function' => 'handle',
                                'lineno' => 42,
                                'colno' => 9,
                                'in_app' => true,
                                'vars' => ['job_id' => '123'],
                            ]],
                        ],
                    ]],
                ],
                'tags' => ['service' => 'worker'],
            ],
        ]]);

        $event = $validated['events'][0];

        $this->assertSame('fatal', $event['payload']['level']);
        $this->assertSame('RuntimeException', $event['payload']['exception']['values'][0]['type']);
        $this->assertSame('Unable to connect', $event['payload']['exception']['values'][0]['message']);
        $this->assertFalse($event['payload']['exception']['values'][0]['handled']);
        $this->assertSame('/app/Worker.php', $event['payload']['exception']['values'][0]['stacktrace'][0]['file']);
        $this->assertSame(42, $event['payload']['exception']['values'][0]['stacktrace'][0]['line']);
        $this->assertSame(['service' => 'worker'], $event['payload']['metadata']['tags']);
    }

    public function test_it_normalizes_log_payloads(): void
    {
        $validated = $this->validatedEvents([[
            'event_id' => '6cfcbf2c-9dce-41e9-b9d2-c1383d6b4dfb',
            'type' => 'log',
            'timestamp' => '2026-08-17T12:00:00Z',
            'environment' => 'production',
            'payload' => [
                'severity' => 'warning',
                'logentry' => [
                    'message' => 'Could not process order %s',
                    'formatted' => 'Could not process order 42',
                    'params' => [42],
                    'logger' => 'orders',
                ],
                'contexts' => ['runtime' => ['name' => 'PHP']],
            ],
        ]]);

        $event = $validated['events'][0];

        $this->assertSame('warning', $event['payload']['level']);
        $this->assertSame('Could not process order %s', $event['payload']['log']['message']);
        $this->assertSame('Could not process order 42', $event['payload']['log']['formatted_message']);
        $this->assertSame([42], $event['payload']['log']['parameters']);
        $this->assertSame('orders', $event['payload']['log']['logger']);
        $this->assertSame(['runtime' => ['name' => 'PHP']], $event['payload']['metadata']['contexts']);
    }

    /**
     * @param  list<array<string, mixed>>  $events
     * @return array<string, mixed>
     */
    private function validatedEvents(array $events): array
    {
        $request = EventRequest::create('/api/ingest/test-dsn', 'POST', ['events' => $events]);
        $request->setContainer($this->app);
        $request->setRedirector($this->app->make('redirect'));
        $request->validateResolved();

        return $request->validated();
    }
}
