<?php

use Illuminate\Support\Facades\Route;

Route::post('/ingest/{projectId}', \App\Http\Controllers\IngestController::class);
