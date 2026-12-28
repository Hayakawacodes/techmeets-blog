<?php

use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\StripeWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// ★外部向けの API（バージョン1）。URL は /api/v1/posts になる
// name('api.v1.') は、Blade の画面のルート名（posts.index など）と重ならないようにするため
Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::apiResource('posts', PostController::class)
        ->only(['index', 'show', 'store'])
        ->whereNumber('post'); // 番号は数字だけ（/posts/abc は 404 にする）
});

// ★Stripe からのお知らせ（Webhook）を受け取る。URL は /api/webhook/stripe になる
// Stripe の転送先なので、v1 には入れず、URL を変えない
Route::post('/webhook/stripe', [StripeWebhookController::class, 'handle']);