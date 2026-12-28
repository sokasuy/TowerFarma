<?php

namespace App\Http\Controllers;

use App\Actions\Employees\CreateEmployee;
use App\Http\Requests\EmployeeRequest;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\General;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $employees = Employee::query()
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.Str::lower($search).'%';

                $query->where(fn ($query) => $query
                    ->whereRaw('lower(idk) like ?', [$term])
                    ->orWhereRaw('lower(nama) like ?', [$term])
                    ->orWhereRaw('lower(nik) like ?', [$term]));
            })
            ->orderBy('nama')
            ->orderBy('idk')
            ->paginate(15)
            ->withQueryString();

        return view('employees.index', ['employees' => $employees, 'search' => $search]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(EmployeeRequest $request, CreateEmployee $createEmployee): RedirectResponse
    {
        $data = $request->employeeData();

        $genderCode = General::query()
            ->where('kategori', General::GENDER)
            ->where('keterangan', $data['jeniskelamin'])
            ->value('kode');

        $employee = $createEmployee->handle($data, Str::upper((string) $genderCode));

        return to_route('employees.index')->with('success', "Karyawan ditambahkan dengan IDK {$employee->idk}.");
    }

    public function edit(Employee $employee): View
    {
        return $this->form($employee);
    }

    public function update(EmployeeRequest $request, Employee $employee): RedirectResponse
    {
        // IDK tidak diubah: sudah menjadi identitas karyawan, juga di aplikasi desktop.
        $employee->fill([...$request->employeeData(), 'updated_at' => DB::raw('CURRENT_TIMESTAMP')])->save();

        return to_route('employees.index')->with('success', "Data karyawan {$employee->idk} diperbarui.");
    }

    private function form(?Employee $employee): View
    {
        return view('employees.form', [
            'employee' => $employee,
            'genders' => General::options(General::GENDER),
            'maritalStatuses' => General::options(General::MARITAL_STATUS),
            'religions' => General::options(General::RELIGION),
            'bloodTypes' => General::options(General::BLOOD_TYPE),
            'branches' => Branch::query()->orderBy('kodecabang')->pluck('namacabang', 'kodecabang'),
        ]);
    }
}
