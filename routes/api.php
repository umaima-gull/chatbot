<?php

use App\Http\Controllers\Api\Admin\AdminBusinessController;
use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChatbotController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\KnowledgeController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\PresenceController;
use App\Http\Controllers\Api\SalesRequestController;
use App\Http\Controllers\Api\StoreController;
use App\Http\Controllers\Api\TeamController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\Api\WidgetController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PluginController;
use App\Http\Controllers\Api\PasswordResetController;
// ---------- Public ----------
Route::prefix('plugin')->middleware('throttle:60,1')->group(function () {
    Route::post('/connect', [PluginController::class, 'connect'])->middleware('throttle:10,1');
    Route::get('/ping', [PluginController::class, 'ping']);
    Route::post('/orders', [PluginController::class, 'orders']);
});
Route::post('/forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:5,1');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1');

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/invitations/accept', [TeamController::class, 'accept'])->middleware('throttle:10,1');

Route::get('/plans', [PlanController::class, 'index']);
Route::post('/contact-sales', [SalesRequestController::class, 'store'])->middleware('throttle:10,1');

Route::prefix('widget')->middleware('throttle:60,1')->group(function () {
    Route::get('/config', [WidgetController::class, 'settings']);
    Route::post('/start', [WidgetController::class, 'start']);
    Route::get('/messages', [WidgetController::class, 'messages']);
    Route::post('/messages', [WidgetController::class, 'send']);
    Route::post('/human', [WidgetController::class, 'requestHuman']);
    Route::post('/ticket', [WidgetController::class, 'createTicket']);


    });

// ---------- Login ke baad ----------
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Super Admin
    Route::middleware('role:super_admin')->prefix('admin')->group(function () {
        Route::get('/stats', [AdminBusinessController::class, 'stats']);
        Route::get('/businesses', [AdminBusinessController::class, 'index']);
        Route::get('/businesses/{id}', [AdminBusinessController::class, 'show']);
        Route::patch('/businesses/{id}', [AdminBusinessController::class, 'update']);
        Route::post('/businesses/{id}/extend-trial', [AdminBusinessController::class, 'extendTrial']);

        Route::get('/plans', [PlanController::class, 'adminIndex']);
        Route::post('/plans', [PlanController::class, 'store']);
        Route::patch('/plans/{id}', [PlanController::class, 'update']);

        Route::get('/sales-requests', [SalesRequestController::class, 'index']);
        Route::patch('/sales-requests/{id}', [SalesRequestController::class, 'update']);
    });

    // Business staff: trial/subscription khatam ho to ye sab band (402)
    Route::middleware('business.active')->group(function () {

        Route::middleware('role:owner|manager|agent')->group(function () {
            Route::post('/presence', [PresenceController::class, 'update']);
            Route::post('/presence/heartbeat', [PresenceController::class, 'heartbeat']);

            Route::get('/conversations', [ConversationController::class, 'index']);
            Route::get('/conversations/{id}/messages', [ConversationController::class, 'messages']);
            Route::post('/conversations/{id}/reply', [ConversationController::class, 'reply']);
            Route::post('/conversations/{id}/close', [ConversationController::class, 'close']);

            Route::get('/tickets', [TicketController::class, 'index']);
            Route::get('/tickets/{id}', [TicketController::class, 'show']);
            Route::post('/tickets/{id}/reply', [TicketController::class, 'reply']);
            Route::patch('/tickets/{id}/status', [TicketController::class, 'updateStatus']);
        });

        Route::middleware('role:owner|manager')->group(function () {
            Route::get('/team', [TeamController::class, 'index']);
            Route::post('/team/invite', [TeamController::class, 'invite']);
            Route::patch('/team/{id}/toggle', [TeamController::class, 'toggleActive']);

            Route::get('/chatbots', [ChatbotController::class, 'index']);
            Route::post('/chatbots', [ChatbotController::class, 'store']);
            Route::patch('/chatbots/{id}', [ChatbotController::class, 'update']);

            Route::get('/knowledge', [KnowledgeController::class, 'index']);
            Route::post('/knowledge/manual', [KnowledgeController::class, 'storeManual']);
            Route::post('/knowledge/file', [KnowledgeController::class, 'storeFile']);
            Route::post('/knowledge/search', [KnowledgeController::class, 'search']);
            Route::delete('/knowledge/{id}', [KnowledgeController::class, 'destroy']);

            Route::post('/conversations/{id}/assign', [ConversationController::class, 'assign']);
            Route::post('/tickets/{id}/assign', [TicketController::class, 'assign']);

            Route::get('/analytics/overview', [AnalyticsController::class, 'overview']);
            Route::get('/analytics/agents', [AnalyticsController::class, 'agents']);
            Route::get('/usage', [AnalyticsController::class, 'usage']);
                        Route::get('/orders', [OrderController::class, 'index']);
            Route::post('/orders/sync', [OrderController::class, 'sync'])->middleware('throttle:6,1');
        });

        // Sirf owner: store credentials hassas hain
        Route::middleware('role:owner')->group(function () {
            Route::get('/stores', [StoreController::class, 'index']);
            Route::post('/stores', [StoreController::class, 'store']);
            Route::patch('/stores/{id}', [StoreController::class, 'update']);
            Route::delete('/stores/{id}', [StoreController::class, 'destroy']);
                        Route::post('/stores/{id}/test', [StoreController::class, 'test'])->middleware('throttle:20,1');
            Route::post('/stores/{id}/lookup-order', [StoreController::class, 'lookupOrder'])->middleware('throttle:30,1');
            Route::post('/stores/{id}/reset-connection', [StoreController::class, 'resetConnection'])->middleware('throttle:10,1');

        });
    });
});