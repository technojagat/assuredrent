<?php
// routes/api.php

use App\Http\Controllers\Api\InveriteWebhookController;
use App\Http\Controllers\Tenant\KycController;
use App\Http\Controllers\ChatbotController;
use Illuminate\Support\Facades\Route;


// Public webhook (no CSRF, no auth)
// Route::get('/kyc/callback', [KycController::class, 'callback'])
//     ->name('tenant.kyc.callback');
Route::post('/kyc/webhook', [KycController::class, 'webhook'])
    ->name('tenant.kyc.webhook');

// Optional: Add a test route to verify API is working
Route::get('/test', function () {
    return response()->json(['message' => 'API is working']);
});

Route::post('/inverite/webhook', InveriteWebhookController::class);

Route::post('/chatbot/message', [ChatbotController::class, 'message'])
    ->middleware([\Illuminate\Session\Middleware\StartSession::class]);
