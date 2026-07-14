<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RawMaterialController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\InventoryMovementController;
use App\Http\Controllers\MachineController;
use App\Http\Controllers\MachineMaintenanceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TypeMaterialController;
use App\Http\Controllers\Auth\AuthController;

// SOFT JAS OJO
//lineas de mejoras futuras:
//route bending model 
//migrar el el movimiento de inventario a patron de eventos
//cambiar los blueprint de destroy por delete en todas las vistas

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login']);
});


Route::middleware(['auth', 'idempotent'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index']);

    
    Route::get('raw-materials/inventory/entry', [RawMaterialController::class, 'createEntry'])->name('raw-materials.create-entry');
    Route::post('raw-materials/inventory/entry', [RawMaterialController::class, 'storeEntry'])->name('raw-materials.store-entry');
    Route::get('/materia-prima', [RawMaterialController::class, 'index'])->name('raw-materials.index');
    Route::get('raw-materials/create', [RawMaterialController::class, 'create'])->name('raw-materials.create');
    Route::post('raw-materials', [RawMaterialController::class, 'store'])->name('raw-materials.store');
    Route::get('raw-materials/{material}/edit', [RawMaterialController::class, 'edit'])->name('raw-materials.edit');
    Route::put('raw-materials/{material}', [RawMaterialController::class, 'update'])->name('raw-materials.update');
    Route::delete('raw-materials/{material}', [RawMaterialController::class, 'destroy'])->name('raw-materials.delete'); //reemplazar todos por delete fase 2 


    Route::get('products', [ProductController::class, 'index'])->name('products.index');
    Route::get('products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('products', [ProductController::class, 'store'])->name('products.store');

    Route::get('inventory/movements', [InventoryMovementController::class, 'index'])->name('inventory.movements.index');
    Route::get('inventory/movements/create', [InventoryMovementController::class, 'create'])->name('inventory.movements.create');
    Route::post('inventory/movements', [InventoryMovementController::class, 'store'])->name('inventory.movements.store');
    Route::post('inventory/movements/{inventoryMovement}/annul', [InventoryMovementController::class, 'annul'])->name('inventory.movements.annul');


    Route::get('machines', [MachineController::class, 'index'])->name('machines.index');
    Route::get('machines/create', [MachineController::class, 'create'])->name('machines.create');
    Route::post('machines', [MachineController::class, 'store'])->name('machines.store');
    Route::patch('machines/{machine}/status', [MachineController::class, 'changeStatus'])->name('machines.status');
    Route::get('machines/{machine}/edit', [MachineController::class, 'edit'])->name('machines.edit');
    Route::put('machines/{machine}', [MachineController::class, 'update'])->name('machines.update');
    Route::delete('machines/{machine}', [MachineController::class, 'destroy'])->name('machines.destroy');


    Route::get('maintenances', [MachineMaintenanceController::class, 'index'])->name('maintenances.index');
    Route::get('maintenances/create', [MachineMaintenanceController::class, 'create'])->name('maintenances.create');
    Route::post('maintenances', [MachineMaintenanceController::class, 'store'])->name('maintenances.store');

    Route::patch('type-materials/{typeMaterial}/restore', [TypeMaterialController::class, 'restore'])->name('type-materials.restore')->withTrashed();
    Route::delete('type-materials/{typeMaterial}/force-delete', [TypeMaterialController::class, 'forceDelete'])->name('type-materials.force-delete');


    Route::resource('type-materials', TypeMaterialController::class)->except(['show']);
});