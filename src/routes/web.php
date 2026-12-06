<?php

use App\Http\Controllers\EventController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReservationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// ブログ
Route::resource('posts', PostController::class);

// 商品管理
Route::resource('products', ProductController::class);

// イベント（一覧と詳細だけ）
Route::resource('events', EventController::class)->only(['index', 'show']);

// 予約
Route::get('reservations', [ReservationController::class, 'index'])->name('reservations.index');
Route::post('events/{event}/reservations', [ReservationController::class, 'store'])->name('reservations.store');
Route::delete('reservations/{reservation}', [ReservationController::class, 'destroy'])->name('reservations.destroy');