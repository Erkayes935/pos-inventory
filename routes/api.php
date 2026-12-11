<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReportController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Rute Publik (Tanpa Token)
Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

// Rute Terproteksi (Wajib Login / Bawa Bearer Token Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('me', fn (Request $request) => $request->user());

    // Keamanan Akun: Change Password & Verifikasi Email OTP
    Route::post('change-password', [AuthController::class, 'changePassword']);
    Route::post('email/send-verification', [AuthController::class, 'sendVerificationCode']);
    Route::post('email/verify', [AuthController::class, 'verifyEmail']);

    // Kasir & Admin bisa lihat katalog dan memproses transaksi POS
    Route::get('categories', [CategoryController::class, 'index']);
    Route::get('products', [ProductController::class, 'index']);
    Route::get('products/{product}', [ProductController::class, 'show']);
    Route::apiResource('orders', OrderController::class)->only(['index', 'store', 'show']);

    // Khusus Admin (Kasir otomatis ditolak 403 Forbidden)
    Route::middleware('role:admin')->group(function () {
        Route::apiResource('categories', CategoryController::class)->except(['index']);
        Route::apiResource('products', ProductController::class)->except(['index', 'show']);
        Route::post('products/{product}/restock', [ProductController::class, 'addStock']);

        // Laporan, Export Excel/CSV & Log Mutasi Stok
        Route::get('reports/summary', [ReportController::class, 'summary']);
        Route::get('reports/export', [ReportController::class, 'export']);
        Route::get('reports/stock-movements', [ReportController::class, 'stockMovements']);
    });
});

Route::post('/midtrans/webhook', [OrderController::class, 'midtransWebhook']);
