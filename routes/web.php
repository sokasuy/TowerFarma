<?php

use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\RoleRightController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CoaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\FormListController;
use App\Http\Controllers\GeneralController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ManufacturerController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\WarehouseController;
use App\Models\Attachment;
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
        'master-item' => [ItemController::class, 'items', 'item', 'FormMasterItem'],
        'master-gudang' => [WarehouseController::class, 'warehouses', 'warehouse', 'FormMasterGudang'],
        'master-supplier' => [SupplierController::class, 'suppliers', 'supplier', 'FormMasterSupplier'],
        'master-pabrik' => [ManufacturerController::class, 'manufacturers', 'manufacturer', 'FormMasterPabrik'],
        'master-coa' => [CoaController::class, 'coa', 'coa', 'FormMasterCOA'],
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

    // Lampiran (lihat Attachment::OWNERS): unggah dan ganti nama = memperbaharui, hapus = menghapus, lihat dan unduh = melihat.
    foreach (Attachment::OWNERS as $parameter => [, $url, $name, $form]) {
        Route::middleware("form:{$form}")->group(function () use ($parameter, $url, $name) {
            $base = "{$url}/{{$parameter}}/attachments";

            Route::get($base, [AttachmentController::class, 'index'])->name("{$name}.attachments.index");
            Route::post($base, [AttachmentController::class, 'upload'])->name("{$name}.attachments.upload");
            Route::get("{$base}/{attachment}", [AttachmentController::class, 'show'])->whereNumber('attachment')->name("{$name}.attachments.show");
            Route::put("{$base}/{attachment}", [AttachmentController::class, 'update'])->whereNumber('attachment')->name("{$name}.attachments.update");
            Route::delete("{$base}/{attachment}", [AttachmentController::class, 'destroy'])->whereNumber('attachment')->name("{$name}.attachments.destroy");
        });
    }

    // Nama route menentukan haknya: .create = menambah, .show = melihat.
    Route::middleware('form:FormMasterItem')->group(function () {
        Route::get('master-item-code', [ItemController::class, 'code'])->name('items.code.create');
        Route::get('master-item/{item}', [ItemController::class, 'show'])->name('items.show');
    });
});
require __DIR__.'/settings.php';
