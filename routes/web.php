<?php

use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\RoleRightController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\FormListController;
use App\Http\Controllers\GeneralController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
});

// Form baru: bungkus dengan middleware form:NamaForm (lihat CLAUDE.md).
Route::middleware(['auth'])->group(function () {
    Route::middleware('form:FormMasterUser')->group(function () {
        Route::resource('users', UserController::class)->only(['index', 'create', 'store', 'edit', 'update']);
        Route::put('users/{user}/password', [UserController::class, 'updatePassword'])->name('users.password');
        Route::patch('users/{user}/status', [UserController::class, 'updateStatus'])->name('users.status');
    });

    Route::middleware('form:FormMasterRole')->group(function () {
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
    });

    Route::resource('employees', EmployeeController::class)
        ->except(['show', 'destroy'])
        ->middleware('form:FormMasterKaryawan');

    $masters = [
        // url => [controller, nama route, parameter, form]
        'master-general' => [GeneralController::class, 'generals', 'general', 'FormMasterGeneral'],
        'master-cabang' => [BranchController::class, 'branches', 'branch', 'FormMasterCabang'],
        'master-role-right' => [RoleRightController::class, 'role-rights', 'roleRight', 'FormMasterRoleRight'],
        'master-form-list' => [FormListController::class, 'form-lists', 'formList', 'FormMasterFormList'],
    ];

    foreach ($masters as $url => [$controller, $name, $parameter, $form]) {
        Route::resource($url, $controller)
            ->parameters([$url => $parameter])
            ->names($name)
            ->except(['show', 'destroy'])
            ->middleware("form:{$form}");
    }
});
require __DIR__.'/settings.php';
