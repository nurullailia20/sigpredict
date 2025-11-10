<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\ForecastController;
use App\Http\Controllers\KunjunganController;

Route::get('/', [DashboardController::class, 'index']);
// Route::get('/kunjungan-grafik', [KunjunganController::class, 'grafik'])->name('grafik.kunjungan');
// Route::get('/grafik-prediksi', [ForecastController::class, 'pred'])->name('grafik.prediksi');
Route::get('/prediksi', [ForecastController::class, 'index'])->name('perbandingan.prediksi');



// Route::get('/', [ForecastController::class, 'index']);
Route::get('/api/provinces', [ForecastController::class,'provinces']);
Route::get('/api/forecast', [ForecastController::class,'forecast']);
Route::get('/api/choropleth', [ForecastController::class,'choropleth']);
Route::get('/api/kunjungan-data', [KunjunganController::class, 'getData'])->name('api.kunjungan.data');