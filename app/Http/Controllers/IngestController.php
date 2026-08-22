<?php

namespace App\Http\Controllers;

use App\Http\Requests\EventRequest;
use App\Http\Requests\TraceRequest;
use App\Services\KafkaEventPublisher;
use Illuminate\Http\Response;

class IngestController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function event(EventRequest $request, string $dsn, KafkaEventPublisher $publisher)
    {
        foreach ($request->validated('events') as $event) {
            $publisher->publishEvent($dsn, $event);
        }

        return response('', Response::HTTP_ACCEPTED);
    }

    public function trace(TraceRequest $request, string $dsn, KafkaEventPublisher $publisher)
    {
        $publisher->publishTrace(
            $dsn,
            $request->validated(),
        );

        return response('', Response::HTTP_ACCEPTED);
    }
}
