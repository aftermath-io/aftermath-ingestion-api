<?php

use Illuminate\Support\Facades\Route;

Route::post('/ingest/{dsn}/trace', [\App\Http\Controllers\IngestController::class, 'trace']);
Route::post('/ingest/{dsn}', [\App\Http\Controllers\IngestController::class, 'event']);
