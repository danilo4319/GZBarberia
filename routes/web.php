<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminCorteController;
use App\Http\Controllers\ClienteTarjetaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas públicas de Cliente (SIN enlaces ni controles administrativos)
|--------------------------------------------------------------------------
*/
Route::get('/', [ClienteTarjetaController::class, 'index'])->name('cliente.index');
Route::post('/acceder', [ClienteTarjetaController::class, 'acceder'])
    ->middleware('throttle:30,1')
    ->name('cliente.acceder');
Route::post('/salir-cliente', [ClienteTarjetaController::class, 'salir'])->name('cliente.salir');
Route::get('/tarjeta/{codigo_qr}', [ClienteTarjetaController::class, 'mostrarPorQr'])
    ->whereUuid('codigo_qr')
    ->name('cliente.tarjeta.publica');

/*
|--------------------------------------------------------------------------
| Panel Administrador / Barbero (URL separada, protegida por autenticación)
|--------------------------------------------------------------------------
*/
Route::prefix('gz-panel')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.post');

    Route::middleware('gz.admin')->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/', [AdminCorteController::class, 'index'])->name('dashboard');
        Route::get('/buscar', [AdminCorteController::class, 'buscar'])->name('buscar');
        Route::get('/tarjeta/{codigo_qr}', [AdminCorteController::class, 'buscarPorQr'])->name('tarjeta.detalle');
        Route::post('/registrar-corte', [AdminCorteController::class, 'registrarCorte'])->name('cortes.registrar');
        Route::post('/canjear-gratis', [AdminCorteController::class, 'canjearGratis'])->name('cortes.canjear');
        Route::post('/clientes', [AdminCorteController::class, 'crearCliente'])->name('clientes.store');
    });
});
