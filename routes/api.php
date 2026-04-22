<?php

use App\Http\Controllers\ProductoController;
use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AlbaranLineaController;
use App\Http\Controllers\AlbaranController;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

// Rutas protegidas
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function(Request $request){
        return $request->user();
    }); 

    Route::apiResource('products', ProductoController::class);
    Route::apiResource('empresas', EmpresaController::class);
    Route::apiResource('users', UserController::class);
    Route::apiResource('albaran-lineas', AlbaranLineaController::class);
    Route::apiResource('albaranes', AlbaranController::class);
}); 

// Ruta para obtener token
/* Route::post('/login', function (Request $request) {
    $request->validate([
        'email' => 'required|email',
        'password' => 'required',
    ]);

    $user = User::where('email', $request->email)->first();

    if (! $user || ! Hash::check($request->password, $user->password)) {
        return response()->json(['message' => 'Credenciales incorrectas'], 401);
    }

    $token = $user->createToken('api-token');

    return response()->json([
        'token' => $token->plainTextToken
    ]);
}); */

// Ruta para obtener token
Route::post('/login', function (Request $request) {
    $credentials = $request->only('email', 'password');

    if (!Auth::attempt($credentials)) {
        return response()->json(['message' => 'Credenciales incorrectas'], 401);
    }

    $user = Auth::user();
    $token = $user->createToken('api-token')->plainTextToken;

    return response()->json(['token' => $token]);
});

// Revocar los tokens
/* Route::post('/logout', function (Request $request) {
    $request->user()->currentAccessToken()->delete();

    return response()->json(['message' => 'Logout correcto']);
})->middleware('auth:sanctum'); */