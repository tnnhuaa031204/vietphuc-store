<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SePayWebhookController;

// URL thực tế: POST /api/sepay/webhook
Route::post('/sepay/webhook', [SePayWebhookController::class, 'handle']);
