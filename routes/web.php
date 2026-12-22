<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\Product\ProductProposalController;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'index'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::prefix('settings/users')->name('settings.users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');
        Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('settings/access')->name('settings.access.')->group(function () {
        Route::get('/', [RolePermissionController::class, 'index'])->name('index');

        Route::post('/roles', [RolePermissionController::class, 'storeRole'])->name('roles.store');
        Route::put('/roles/{role}', [RolePermissionController::class, 'updateRole'])->name('roles.update');
        Route::delete('/roles/{role}', [RolePermissionController::class, 'destroyRole'])->name('roles.destroy');
        Route::put('/roles/{role}/permissions', [RolePermissionController::class, 'syncPermissions'])->name('roles.permissions');

        Route::post('/permissions', [RolePermissionController::class, 'storePermission'])->name('permissions.store');
        Route::delete('/permissions/{permission}', [RolePermissionController::class, 'destroyPermission'])->name('permissions.destroy');
    });

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('master')->name('master.')->group(function () {
        $masterTypes = [
            'airlines' => 'airlines',
            'countries' => 'countries',
            'cities' => 'cities',
            'departures' => 'departures',
            'destinations' => 'destinations',
            'hotels' => 'hotels',
            'package-types' => 'package-types',
        ];

        foreach ($masterTypes as $slug => $type) {
            Route::get("{$slug}", [MasterDataController::class, 'index'])
                ->defaults('type', $type)
                ->name("{$slug}.index");
        }

        Route::post('{type}', [MasterDataController::class, 'store'])
            ->whereIn('type', array_values($masterTypes))
            ->name('store');

        Route::put('{type}/{id}', [MasterDataController::class, 'update'])->name('update');
        Route::patch('{type}/{id}/toggle', [MasterDataController::class, 'toggle'])->name('toggle');

        Route::delete('{type}/{id}', [MasterDataController::class, 'destroy'])
            ->whereIn('type', array_values($masterTypes))
            ->name('destroy');
    });

    Route::prefix('products')->name('products.')->group(function () {
        Route::prefix('proposals')->name('proposals.')->controller(ProductProposalController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{id}/edit', 'edit')->name('edit');
            Route::put('/{id}', 'update')->name('update');
            Route::patch('/{id}/submit', 'submit')->name('submit');
            Route::post('/{id}/duplicate', 'duplicate')->name('duplicate');
            Route::delete('/{id}', 'destroy')->name('destroy');
        });
    });
});

