<?php

use App\Http\Controllers\DeliveryRequestController;
use App\Http\Controllers\EstimateController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::redirect('/transport', '/')->name('transport.entry');
Route::get('/estimate', EstimateController::class)->middleware('throttle:30,1')->name('estimate');
Route::get('/request', [DeliveryRequestController::class, 'create'])->name('requests.create');
Route::post('/request', [DeliveryRequestController::class, 'store'])->middleware('throttle:10,1')->name('requests.store');
Route::get('/request/{deliveryRequest:tracking_code}/confirmation', [DeliveryRequestController::class, 'confirmation'])
    ->name('requests.confirmation');
Route::get('/track/{deliveryRequest:tracking_code}', [TrackingController::class, 'show'])->name('tracking.show');
