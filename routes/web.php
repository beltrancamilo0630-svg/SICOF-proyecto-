<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TiendaController;
use Illuminate\Support\Facades\Route;

Route::get('/acceso', [AuthController::class, 'showAcceso'])->name('acceso');
Route::post('/api/login', [AuthController::class, 'login']);
Route::post('/api/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/gracias', function () {
    return view('gracias');
})->name('gracias');

Route::get('/', [TiendaController::class, 'index'])->name('tienda');
Route::get('/api/tienda', [TiendaController::class, 'estado']);
Route::post('/api/recargar', [TiendaController::class, 'recargar']);
Route::post('/api/pagar', [TiendaController::class, 'pagar']);
Route::post('/api/resenas', [TiendaController::class, 'crearResena']);

Route::get('/admin', [AdminController::class, 'index'])->name('admin');
Route::get('/api/admin', [AdminController::class, 'panel']);
Route::post('/api/admin/productos', [AdminController::class, 'guardarProducto']);
Route::delete('/api/admin/productos/{id}', [AdminController::class, 'eliminarProducto']);
Route::post('/api/admin/validar-qr', [AdminController::class, 'validarQr']);
Route::post('/api/admin/notificaciones/leer', [AdminController::class, 'leerNotificaciones']);
Route::delete('/api/admin/usuarios/{id}', [AdminController::class, 'eliminarUsuario']);