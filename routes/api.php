<?php

use Illuminate\Support\Facades\Route;

Route::post('/ingest/{dsn}', \App\Http\Controllers\IngestController::class);
