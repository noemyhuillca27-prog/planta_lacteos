<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProduccionController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\RecepcionController;
use App\Http\Controllers\VentaController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Catálogo de productos: todos lo ven, solo admin y producción lo modifican
    Route::middleware('role:admin,produccion')->group(function () {
        Route::resource('productos', ProductoController::class)->only(['index', 'edit', 'update']);
        Route::get('/producciones/nueva', [ProduccionController::class, 'create'])->name('producciones.create');
        Route::post('/producciones', [ProduccionController::class, 'store'])->name('producciones.store');
        Route::get('/producciones/{produccion}/editar', [ProduccionController::class, 'edit'])->name('producciones.edit');
        Route::put('/producciones/{produccion}', [ProduccionController::class, 'update'])->name('producciones.update');
        Route::delete('/producciones/{produccion}', [ProduccionController::class, 'destroy'])->name('producciones.destroy');
    });
    Route::get('/producciones', [ProduccionController::class, 'index'])->middleware('role:admin,produccion')->name('producciones.index');

    // Acopio de leche
    Route::middleware('role:admin,recepcion')->group(function () {
        Route::resource('proveedores', ProveedorController::class)->parameters(['proveedores' => 'proveedor'])->except(['show']);
        Route::get('/recepciones/nueva', [RecepcionController::class, 'create'])->name('recepciones.create');
        Route::get('/recepciones', [RecepcionController::class, 'index'])->name('recepciones.index');
        Route::post('/recepciones/dia', [RecepcionController::class, 'guardarDia'])->name('recepciones.dia');
        Route::post('/recepciones', [RecepcionController::class, 'store'])->name('recepciones.store');
        Route::get('/recepciones/{recepcion}/editar', [RecepcionController::class, 'edit'])->name('recepciones.edit');
        Route::put('/recepciones/{recepcion}', [RecepcionController::class, 'update'])->name('recepciones.update');
        Route::delete('/recepciones/{recepcion}', [RecepcionController::class, 'destroy'])->name('recepciones.destroy');
    });

    // Comercialización
    Route::middleware('role:admin,ventas')->group(function () {
        Route::resource('clientes', ClienteController::class)->except(['show']);
        Route::get('/ventas/nueva', [VentaController::class, 'create'])->name('ventas.create');
        Route::get('/ventas', [VentaController::class, 'index'])->name('ventas.index');
        Route::post('/ventas', [VentaController::class, 'store'])->name('ventas.store');
        Route::get('/ventas/{venta}/editar', [VentaController::class, 'edit'])->name('ventas.edit');
        Route::put('/ventas/{venta}', [VentaController::class, 'update'])->name('ventas.update');
        Route::get('/ventas/{venta}', [VentaController::class, 'show'])->name('ventas.show');
    });

    // Solo administrador
    Route::middleware('role:admin')->group(function () {
        Route::post('/ventas/{venta}/anular', [VentaController::class, 'anular'])->name('ventas.anular');
    });
});
