<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use App\Http\Requests\EventRequest;
use App\Http\Requests\TraceRequest;
use App\Services\KafkaEventPublisher;

class IngestController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function event(EventRequest $request, string $dsn, KafkaEventPublisher $publisher)
    {
        $publisher->publishEvent(
            $dsn,
            $request->validated(),
        );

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
