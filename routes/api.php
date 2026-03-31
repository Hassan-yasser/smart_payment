<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\OTPController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ShipmentController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('rate.limit:5,60');
    Route::post('login', [AuthController::class, 'login'])->middleware('rate.limit:5,60');
    Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('rate.limit:3,60');
    Route::post('reset-password', [AuthController::class, 'resetPassword'])->middleware('rate.limit:5,60');
    Route::post('refresh', [AuthController::class, 'refresh'])->middleware('rate.limit:5,60');
});

Route::prefix('otp')->middleware('rate.limit:3,60')->group(function () {
    Route::post('verify', [OTPController::class, 'verify']);
    Route::post('resend', [OTPController::class, 'resend']);
});

Route::middleware('jwt')->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('profile', [ProfileController::class, 'show']);
    Route::post('profile', [ProfileController::class, 'update']);
    Route::get('payments', [PaymentController::class, 'index']);
    Route::get('payments/{id}', [PaymentController::class, 'show']);
    Route::get('payments/{id}/invoice', [PaymentController::class, 'invoice']);
    Route::post('payments', [PaymentController::class, 'store']);
    Route::post('payments/{id}/refund-request', [PaymentController::class, 'requestRefund']);
    Route::delete('payments', [PaymentController::class, 'destroy']);
    Route::get('shipments', [ShipmentController::class, 'index']);
    Route::get('shipments/{id}', [ShipmentController::class, 'show']);
    Route::post('shipments', [ShipmentController::class, 'store']);
    Route::put('shipments/{id}', [ShipmentController::class, 'update']);
    Route::delete('shipments', [ShipmentController::class, 'destroy']);
    Route::middleware('role:admin,staff')->group(function () {
        Route::post('payments/{id}/refund-review', [PaymentController::class, 'reviewRefund']);
        Route::get('reports/admin', [ReportController::class, 'index']);
        Route::get('reports/alerts', [ReportController::class, 'alerts']);
        Route::get('admin/overview', [AdminController::class, 'overview']);
        Route::get('admin/users', [AdminController::class, 'users']);
        Route::get('admin/users/{id}', [AdminController::class, 'userDetails']);
        Route::patch('admin/users/{id}/status', [AdminController::class, 'toggleUserStatus']);
        Route::patch('admin/users/{id}/role', [AdminController::class, 'updateUserRole']);
        Route::get('admin/refund-queue', [AdminController::class, 'refundQueue']);
    });
});
