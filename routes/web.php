<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RawMaterialController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\InventoryMovementController;
use App\Http\Controllers\MachineController;
use App\Http\Controllers\MachineMaintenanceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TypeMaterialController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\SetupController;

// SOFT JAS
// Permisos por rol: App\Models\User::PERMISSIONS (los Gates se registran en AppServiceProvider).
//   operate / register-maintenance -> todos los roles
//   manage-catalog / annul-movements -> superusuario y administrador
//   view-users -> superusuario y administrador · manage-users -> solo superusuario

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    // throttle:login -> definido en AppServiceProvider::configureRateLimiting (anti fuerza bruta)
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');

    // Primer acceso: crear el superusuario (solo existe mientras no haya usuarios)
    Route::get('setup', [SetupController::class, 'show'])->name('setup');
    Route::post('setup', [SetupController::class, 'store'])->middleware('throttle:setup');
});


Route::middleware(['auth', 'active', 'idempotent'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // ─── Mi cuenta ───
    Route::get('mi-cuenta', [UserController::class, 'profile'])->name('profile');
    Route::put('mi-cuenta/password', [UserController::class, 'updatePassword'])->name('profile.password');

    // ─── Operación diaria (todos los roles) ───
    Route::middleware('can:operate')->group(function () {
        Route::get('/materia-prima', [RawMaterialController::class, 'index'])->name('raw-materials.index');
        Route::get('raw-materials/inventory/entry', [RawMaterialController::class, 'createEntry'])->name('raw-materials.create-entry');
        Route::post('raw-materials/inventory/entry', [RawMaterialController::class, 'storeEntry'])->name('raw-materials.store-entry');
        Route::get('raw-materials/inventory/disposal', [RawMaterialController::class, 'createDisposal'])->name('raw-materials.create-disposal');
        Route::post('raw-materials/inventory/disposal', [RawMaterialController::class, 'storeDisposal'])->name('raw-materials.store-disposal');

        Route::get('products', [ProductController::class, 'index'])->name('products.index');

        Route::get('inventory/movements', [InventoryMovementController::class, 'index'])->name('inventory.movements.index');
        Route::get('inventory/movements/create', [InventoryMovementController::class, 'create'])->name('inventory.movements.create');
        Route::post('inventory/movements', [InventoryMovementController::class, 'store'])->name('inventory.movements.store');

        Route::get('machines', [MachineController::class, 'index'])->name('machines.index');
        Route::get('machines/{machine}/image', [MachineController::class, 'image'])->name('machines.image');
    });

    Route::middleware('can:register-maintenance')->group(function () {
        Route::patch('machines/{machine}/status', [MachineController::class, 'changeStatus'])->name('machines.status');
        Route::get('maintenances', [MachineMaintenanceController::class, 'index'])->name('maintenances.index');
        Route::get('maintenances/create', [MachineMaintenanceController::class, 'create'])->name('maintenances.create');
        Route::post('maintenances', [MachineMaintenanceController::class, 'store'])->name('maintenances.store');
    });

    Route::post('inventory/movements/{inventoryMovement}/annul', [InventoryMovementController::class, 'annul'])
        ->name('inventory.movements.annul')->middleware('can:annul-movements');

    // ─── Catálogo (superusuario y administrador) ───
    Route::middleware('can:manage-catalog')->group(function () {
        Route::get('raw-materials/create', [RawMaterialController::class, 'create'])->name('raw-materials.create');
        Route::post('raw-materials', [RawMaterialController::class, 'store'])->name('raw-materials.store');
        Route::get('raw-materials/{material}/edit', [RawMaterialController::class, 'edit'])->name('raw-materials.edit');
        Route::put('raw-materials/{material}', [RawMaterialController::class, 'update'])->name('raw-materials.update');
        Route::delete('raw-materials/{material}', [RawMaterialController::class, 'destroy'])->name('raw-materials.delete');

        Route::get('products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('products', [ProductController::class, 'store'])->name('products.store');

        Route::get('machines/create', [MachineController::class, 'create'])->name('machines.create');
        Route::post('machines', [MachineController::class, 'store'])->name('machines.store');
        Route::get('machines/{machine}/edit', [MachineController::class, 'edit'])->name('machines.edit');
        Route::put('machines/{machine}', [MachineController::class, 'update'])->name('machines.update');
        Route::delete('machines/{machine}', [MachineController::class, 'destroy'])->name('machines.destroy');

        // withTrashed(): ambas acciones operan sobre registros que ya están en la papelera
        Route::patch('type-materials/{typeMaterial}/restore', [TypeMaterialController::class, 'restore'])->name('type-materials.restore')->withTrashed();
        Route::delete('type-materials/{typeMaterial}/force-delete', [TypeMaterialController::class, 'forceDelete'])->name('type-materials.force-delete')->withTrashed();
        Route::resource('type-materials', TypeMaterialController::class)->except(['show']);
    });

    // ─── Administración de usuarios ───
    Route::middleware('can:view-users')->group(function () {
        Route::get('usuarios', [UserController::class, 'index'])->name('users.index');
        Route::get('roles', [UserController::class, 'roles'])->name('users.roles');
    });

    Route::middleware('can:manage-users')->group(function () {
        Route::get('usuarios/crear', [UserController::class, 'create'])->name('users.create');
        Route::post('usuarios', [UserController::class, 'store'])->name('users.store');
        Route::get('usuarios/{user}/editar', [UserController::class, 'edit'])->name('users.edit');
        Route::put('usuarios/{user}', [UserController::class, 'update'])->name('users.update');
    });
});
