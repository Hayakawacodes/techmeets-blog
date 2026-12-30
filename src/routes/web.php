<?php

use App\Http\Controllers\CommentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\LikeController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ブログ：ログインが必要（作成・保存・編集・更新・削除）
Route::middleware('auth')->group(function () {
    Route::resource('posts', PostController::class)->except(['index', 'show']);

     // ★コメントの保存と削除（ログインが必要）
    Route::post('posts/{post}/comments', [CommentController::class, 'store'])->name('comments.store');
    Route::delete('comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');

    // ★いいねと取り消しの切り替え（ログインが必要）
    Route::post('posts/{post}/like', [LikeController::class, 'toggle'])->name('likes.toggle');

    // ★応援（投げ銭）：決済ページへ移動・決済後の完了ページ
    Route::post('/posts/{post}/support', [SupportController::class, 'create'])->name('supports.create');
    Route::get('/supports/success', [SupportController::class, 'success'])->name('supports.success');
});

// ★ タスク管理：すべてログインが必要（詳細ページはなし）
Route::middleware('auth')->group(function () {
    Route::resource('tasks', TaskController::class)->except(['show']);
    Route::patch('tasks/{task}/toggle', [TaskController::class, 'toggle'])->name('tasks.toggle');
});

// ブログ：誰でも見られる（一覧・詳細）
Route::resource('posts', PostController::class)->only(['index', 'show']);

// ★ 商品管理
Route::resource('products', ProductController::class);

// ★ イベント（一覧と詳細だけ）
Route::resource('events', EventController::class)->only(['index', 'show']);

// ★ 予約（ログインが必要）
Route::middleware('auth')->group(function () {
    Route::get('reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::post('events/{event}/reservations', [ReservationController::class, 'store'])->name('reservations.store');
    Route::delete('reservations/{reservation}', [ReservationController::class, 'destroy'])->name('reservations.destroy');
});

require __DIR__.'/auth.php';