<?php

use App\Http\Controllers\ProductoController;
use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AlbaranLineaController;
use App\Http\Controllers\AlbaranController;


Route::apiResource('products', ProductoController::class);
Route::apiResource('empresas', EmpresaController::class);
Route::apiResource('users', UserController::class);
Route::apiResource('albaran-lineas', AlbaranLineaController::class);
Route::apiResource('albaranes', AlbaranController::class);