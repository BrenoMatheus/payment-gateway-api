<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\GatewayController;
use App\Http\Controllers\TransactionController;

Route::post('/login', [AuthController::class, 'login']);

// Rotas protegidas
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);

    // USERS — ADMIN e MANAGER podem gerenciar
    Route::prefix('users')->middleware('role:ADMIN,MANAGER')->group(function () {
        Route::get('/', [UserController::class, 'index']);
        Route::get('/{id}', [UserController::class, 'show']);
        Route::post('/', [UserController::class, 'store']);
        Route::put('/{id}', [UserController::class, 'update']);
        Route::delete('/{id}', [UserController::class, 'destroy']);
    });

    // PRODUCTS — ADMIN, MANAGER e FINANCE podem gerenciar
    Route::prefix('products')->middleware('role:ADMIN,MANAGER,FINANCE')->group(function () {
        Route::get('/', [ProductController::class, 'index']);
        Route::get('/{id}', [ProductController::class, 'show']);
        Route::post('/', [ProductController::class, 'store']);
        Route::put('/{id}', [ProductController::class, 'update']);
        Route::delete('/{id}', [ProductController::class, 'destroy']);
    });

    // CLIENTS — todos os usuários autenticados podem acessar
    Route::prefix('clients')->group(function () {
        Route::get('/', [ClientController::class, 'index']);
        Route::get('/{id}', [ClientController::class, 'show']);
        Route::post('/', [ClientController::class, 'store']);
        Route::put('/{id}', [ClientController::class, 'update']);
        Route::delete('/{id}', [ClientController::class, 'destroy']);
    });

    // TRANSACTIONS
    Route::prefix('transactions')->group(function () {
        Route::get('/', [TransactionController::class, 'index']);
        Route::get('/{id}', [TransactionController::class, 'show']);
        Route::post('/', [TransactionController::class, 'store']);
        Route::post('/{id}/refund', [TransactionController::class, 'refund'])
            ->middleware('role:ADMIN,FINANCE');
    });

    Route::get('/clients/{clientId}/transactions', [TransactionController::class, 'getByClient']);

    // GATEWAYS — só ADMIN pode criar/editar/remover
    Route::prefix('gateways')->group(function () {
        Route::get('/', [GatewayController::class, 'index']);
        Route::get('/{id}', [GatewayController::class, 'show']);
        Route::post('/', [GatewayController::class, 'store'])->middleware('role:ADMIN');
        Route::put('/{id}', [GatewayController::class, 'update'])->middleware('role:ADMIN');
        Route::delete('/{id}', [GatewayController::class, 'destroy'])->middleware('role:ADMIN');
        Route::patch('/{id}/toggle', [GatewayController::class, 'toggle'])->middleware('role:ADMIN,MANAGER');
        Route::patch('/{id}/priority', [GatewayController::class, 'priority'])->middleware('role:ADMIN');
    });
});
