<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\Product\ProductProposalController;
use App\Http\Controllers\Product\ProductHppController;
use App\Http\Controllers\Product\ProductApprovalController;
use App\Http\Controllers\Product\ProductCatalogController;
use App\Http\Controllers\Product\ProductDepartureController;
use App\Http\Controllers\Customer\BookingController;
use App\Http\Controllers\Customer\JamaahController;
use App\Http\Controllers\Finance\PaymentController;
use App\Http\Controllers\Finance\VerificationController;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'index'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::prefix('settings')->name('settings.')->group(function () {
        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('index');
            Route::post('/', [UserController::class, 'store'])->name('store');
            Route::put('/{user}', [UserController::class, 'update'])->name('update');
            Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
        });
        Route::prefix('access')->name('access.')->group(function () {
            Route::get('/', [RolePermissionController::class, 'index'])->name('index');

            Route::prefix('roles')->name('roles.')->group(function () {
                Route::post('/', [RolePermissionController::class, 'storeRole'])->name('store');
                Route::put('/{role}', [RolePermissionController::class, 'updateRole'])->name('update');
                Route::delete('/{role}', [RolePermissionController::class, 'destroyRole'])->name('destroy');
                Route::put('/{role}/permissions', [RolePermissionController::class, 'syncPermissions'])->name('permissions');
            });

            Route::prefix('permissions')->name('permissions.')->group(function () {
                Route::post('/', [RolePermissionController::class, 'storePermission'])->name('store');
                Route::delete('/{permission}', [RolePermissionController::class, 'destroyPermission'])->name('destroy');
            });
        });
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
            'hpps' => 'hpps',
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

        Route::prefix('hpp')->name('hpp.')->controller(ProductHppController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{proposal}', 'edit')->name('edit');
            Route::post('/{proposal}', 'update')->name('store');
        });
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

        Route::prefix('hpp')->name('hpp.')->controller(ProductHppController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{proposal}', 'edit')->name('edit');
            Route::post('/{proposal}', 'update')->name('store');
            Route::get('/{proposal}/templates', [ProductHppController::class, 'templates'])->name('templates');
            Route::get('/{proposal}/templates/{hppId}', [ProductHppController::class, 'loadTemplate'])
                ->name('template');
        });

        Route::prefix('approvals')->name('approvals.')->controller(ProductApprovalController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{product}', 'show')->name('show');
            Route::post('/{product}/approve', 'approve')->name('approve');
            Route::post('/{product}/revision', 'revision')->name('revision');
            Route::post('/{product}/reject', 'reject')->name('reject');
        });

        Route::prefix('catalog')->name('catalog.')->controller(ProductCatalogController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{product}', 'show')->name('show');
        });

        Route::prefix('departures')->name('departures.')->controller(ProductDepartureController::class)->group(function () {
            Route::get('/', 'index')->name('index');
        });

    });

    Route::prefix('customers')->name('customers.')->group(function () {
        Route::prefix('bookings')->name('bookings.')->controller(BookingController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{booking}', 'show')->name('show');
        });
        Route::prefix('jamaahs')->name('jamaahs.')->controller(JamaahController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{booking}', 'show')->name('show');

            Route::post('/documents/ocr', [JamaahController::class, 'ocr'])->name('ocr');
            Route::get('/{jamaah}/documents', [JamaahController::class, 'editDocuments'])->name('documents.edit');
            Route::put('/{jamaah}/documents', [JamaahController::class, 'updateDocuments'])->name('documents.update');
            Route::post('/documents/debug-ocr', function (\Illuminate\Http\Request $request) {
                dd(json_decode($request->input('ocr_result'), true));
            })->name('debug-ocr');
        });
    });

    Route::prefix('finances')->name('finances.')->group(function () {
        Route::prefix('payments')->name('payments.')->controller(PaymentController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create/{type}', 'create')->name('create');
            Route::get('/create/{type}/{bookingJamaah}', 'createForm')->name('create.form');
            Route::post('/', 'store')->name('store');
            Route::get('/{payment}', 'show')->name('show');
            Route::patch('/{payment}/verify', 'verify')->name('verify');
            Route::patch('/{payment}/reject', 'reject')->name('reject');
            Route::get('/verification', 'verification')->name('verification');
        });
        Route::prefix('verification')->name('verification.')->controller(VerificationController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{payment}', 'show')->name('show');
            Route::patch('/{payment}/verify', 'verify')->name('verify');
            Route::patch('/{payment}/reject', 'reject')->name('reject');
        });
    });


});

