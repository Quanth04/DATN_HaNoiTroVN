<?php
use App\Http\Controllers\Api\LocationController;

Route::get('/provinces', [LocationController::class, 'provinces']);
Route::get('/districts/{province}', [LocationController::class, 'districts']);
Route::get('/wards/{district}', [LocationController::class, 'wards']);