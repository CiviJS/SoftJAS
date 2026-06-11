<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RawMaterialController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\InventoryMovementController;
use App\Http\Controllers\MachineController;
use App\Http\Controllers\MachineMaintenanceController;
use App\Http\Controllers\DashboardController;

// Vista de bienvenida / Dashboard principal de la planta
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/dashboard', [DashboardController::class, 'index']);
// ==========================================
// CONTROL DE MATERIA PRIMA (Resinas, Pigmentos, Pinturas)
// ==========================================
Route::get('raw-materials/inventory/entry', [RawMaterialController::class, 'createEntry'])->name('raw-materials.create-entry');
Route::post('raw-materials/inventory/entry', [RawMaterialController::class, 'storeEntry'])->name('raw-materials.store-entry');

Route::get('/materia-prima', [RawMaterialController::class, 'index'])->name('raw-materials.index');

Route::resource('raw-materials', RawMaterialController::class);

// CATÁLOGO DE PRODUCTOS TERMINADOS (Fundas, Polytubos)

Route::get('products', [ProductController::class, 'index'])->name('products.index');
Route::get('products/create', [ProductController::class, 'create'])->name('products.create');
Route::post('products', [ProductController::class, 'store'])->name('products.store');



// ==========================================
// MOVIMIENTOS DE INVENTARIO (Entradas/Salidas/Despachos)
Route::get('inventory/movements', [InventoryMovementController::class, 'index'])->name('inventory.movements.index');
Route::get('inventory/movements/create', [InventoryMovementController::class, 'create'])->name('inventory.movements.create');
Route::post('inventory/movements', [InventoryMovementController::class, 'store'])->name('inventory.movements.store');
Route::post('inventory/movements/{id}/annul', [InventoryMovementController::class, 'annul'])->name('inventory.movements.annul');

// ==========================================
// MAQUINARIA Y MANTENIMIENTOS (Extrusoras, Selladoras)
// ==========================================

// MAQUINARIA
Route::get('machines', [MachineController::class, 'index'])->name('machines.index');
Route::get('machines/create', [MachineController::class, 'create'])->name('machines.create');
Route::post('machines', [MachineController::class, 'store'])->name('machines.store');
Route::patch('machines/{id}/status', [MachineController::class, 'changeStatus'])->name('machines.status');

// NUEVAS RUTAS DE EDICIÓN Y ELIMINACIÓN
Route::get('machines/{id}/edit', [MachineController::class, 'edit'])->name('machines.edit');
Route::put('machines/{id}', [MachineController::class, 'update'])->name('machines.update');
Route::delete('machines/{id}', [MachineController::class, 'destroy'])->name('machines.destroy');


// MANTENIMIENTOS

Route::get('maintenances', [MachineMaintenanceController::class, 'index'])->name('maintenances.index');
Route::get('maintenances/create', [MachineMaintenanceController::class, 'create'])->name('maintenances.create');
Route::post('maintenances', [MachineMaintenanceController::class, 'store'])->name('maintenances.store');