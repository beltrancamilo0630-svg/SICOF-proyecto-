<?php

use App\Http\Controllers\Api\ProductoApiController;
use Illuminate\Support\Facades\Route;

Route::get('/productos', [ProductoApiController::class, 'index']);
Route::post('/productos', [ProductoApiController::class, 'store']);
Route::put('/productos/{id}', [ProductoApiController::class, 'update']);
Route::delete('/productos/{id}', [ProductoApiController::class, 'destroy']);
Route::get('/pedidos', [ProductoApiController::class, 'pedidos']);
Route::post('/pedidos', [ProductoApiController::class, 'crearPedido']);