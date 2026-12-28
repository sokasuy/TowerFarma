<?php

use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
});

Route::middleware(['auth', 'can:manage-users'])->group(function () {
    Route::resource('users', UserController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::put('users/{user}/password', [UserController::class, 'updatePassword'])->name('users.password');
    Route::patch('users/{user}/status', [UserController::class, 'updateStatus'])->name('users.status');

    Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
    Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
});

Route::middleware(['auth', 'can:manage-employees'])->group(function () {
    Route::resource('employees', EmployeeController::class)->except(['show', 'destroy']);
});

require __DIR__.'/settings.php';
