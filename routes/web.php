<?php

use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\RoleRightController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CoaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\FormListController;
use App\Http\Controllers\GeneralController;
use App\Http\Controllers\HppController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\ManufacturerController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PeriodStatusController;
use App\Http\Controllers\PurchasingController;
use App\Http\Controllers\StockController;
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
        'master-bank' => [BankController::class, 'banks', 'bank', 'FormMasterBank'],
        'pembelian' => [PurchasingController::class, 'purchasings', 'purchasing', 'FormPembelian'],
        'pembayaran' => [PaymentController::class, 'payments', 'payment', 'FormPembayaran'],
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

    // Baris periode hanya dibuat oleh transaksi, jadi tidak ada tambah.
    Route::resource('period-status', PeriodStatusController::class)
        ->parameters(['period-status' => 'period'])
        ->names('periods')
        ->only(['index', 'edit', 'update'])
        ->middleware('form:FormPeriodStatus');

    Route::get('stok', [StockController::class, 'index'])->middleware('form:FormStok')->name('stock.index');

    // Jurnal hanya dibaca; dibuat oleh transaksi. No transaksi lewat query karena bisa memuat "/".
    Route::middleware('form:FormJurnal')->group(function () {
        Route::get('jurnal', [JournalController::class, 'index'])->name('journals.index');
        Route::get('jurnal/transaksi', [JournalController::class, 'show'])->name('journals.show');
    });

    // HPP hanya dibaca; dihitung oleh transaksi.
    Route::middleware('form:FormHpp')->group(function () {
        Route::get('hpp', [HppController::class, 'index'])->name('hpp.index');
        Route::get('hpp/{hpp}', [HppController::class, 'show'])->whereNumber('hpp')->name('hpp.show');
    });

    // Batalkan pembelian: nama .destroy berarti butuh hak menghapus.
    Route::delete('pembelian/{purchasing}', [PurchasingController::class, 'destroy'])->middleware('form:FormPembelian')->name('purchasings.destroy');

    // Kunci edit satu user per transaksi: butuh hak melihat, ditambah memperbaharui atau menghapus (diperiksa controller).
    Route::post('pembelian/{purchasing}/kunci', [PurchasingController::class, 'lock'])->middleware('form:FormPembelian')->name('purchasings.lock');
    Route::post('pembayaran/{payment}/kunci', [PaymentController::class, 'lock'])->middleware('form:FormPembayaran')->name('payments.lock');

    // Batalkan potongan satu faktur: nama .destroy berarti butuh hak menghapus.
    Route::delete('pembayaran/{payment}/faktur/{detail}', [PaymentController::class, 'cancelLine'])->whereNumber('detail')->middleware('form:FormPembayaran')->name('payments.lines.destroy');

    // Potong sisa dan kerugian: butuh hak memperbaharui.
    Route::middleware('form:FormPembayaran')->group(function () {
        Route::post('pembayaran/{payment}/alokasi', [PaymentController::class, 'allocate'])->name('payments.allocate');
        Route::post('pembayaran/{payment}/kerugian', [PaymentController::class, 'writeOff'])->name('payments.writeoff');
    });

    Route::delete('pembayaran/{payment}', [PaymentController::class, 'destroy'])->middleware('form:FormPembayaran')->name('payments.destroy');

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
