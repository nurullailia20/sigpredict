<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\ForecastController;

Route::get('/', [ForecastController::class, 'index']);
Route::get('/api/provinces', [ForecastController::class,'provinces']);
Route::get('/api/forecast', [ForecastController::class,'forecast']);
Route::get('/api/choropleth', [ForecastController::class,'choropleth']);
