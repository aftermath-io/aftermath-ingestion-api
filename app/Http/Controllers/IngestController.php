<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use App\Http\Requests\EventRequest;
use App\Services\KafkaEventPublisher;

class IngestController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(EventRequest $request, string $dsn, KafkaEventPublisher $publisher)
    {
        $publisher->publish(
            $dsn,
            $request->validated(),
        );

        return response('', Response::HTTP_ACCEPTED);
    }
}
