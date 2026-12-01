<?php

use App\Http\Controllers\AdvisoryController;
use App\Http\Controllers\Api\AdvisoryController as ApiAdvisoryController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AdvisoryController::class, 'index'])->name('home');
Route::get('/provinces/{code}/municipalities', [AdvisoryController::class, 'municipalities'])->name('municipalities');

Route::post('/locations', [LocationController::class, 'store'])->name('locations.store');
Route::delete('/locations/{location}', [LocationController::class, 'destroy'])->name('locations.destroy');

Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
Route::post('/notifications/read', [NotificationController::class, 'read'])->name('notifications.read');

Route::get('/api/advisory', [ApiAdvisoryController::class, 'show'])->name('api.advisory');
