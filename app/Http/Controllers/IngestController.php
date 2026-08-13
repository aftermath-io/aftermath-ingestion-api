<?php

namespace App\Http\Controllers;

use App\Http\Requests\EventRequest;
use App\Services\KafkaEventPublisher;

class IngestController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(EventRequest $request, string $projectId, KafkaEventPublisher $publisher)
    {
        $publisher->publish(
            $projectId,
            $request->validated(),
        );
    }
}
