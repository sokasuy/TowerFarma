@php
    $readonly = $employee && ! auth()->user()->can('FormMasterKaryawan', 'memperbaharui');
@endphp
@extends('layouts.app', ['title' => $readonly ? 'Lihat karyawan' : ($employee ? 'Ubah karyawan' : 'Tambah karyawan')])

@php
    $date = fn (string $field) => $employee?->{$field}?->format('Y-m-d');
    $programs = old('_token') !== null
        ? (array) old('bpjstk', [])
        : explode(',', (string) $employee?->bpjstk);
    $hasBpjsHealth = (bool) old('bpjskesehatan', $employee?->bpjskesehatan);
@endphp

@section('body')
    @if ($errors->any())
        <div class="alert alert-danger">Ada isian yang belum benar. Periksa kolom bertanda merah.</div>
    @endif

    <form action="{{ $employee ? route('employees.update', $employee) : route('employees.store') }}" method="post" id="employee-form">
        @csrf
        @if ($employee)
            @method('PUT')
        @endif

        <fieldset @disabled($readonly)>

        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">Identitas</h3></div>
            <div class="card-body row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="idk" class="form-label">IDK</label>
                        <input id="idk" class="form-control" value="{{ $employee?->idk }}" placeholder="Dibuat otomatis saat disimpan" disabled>
                        @if ($employee)
                            <div class="form-text">IDK tetap, walaupun jenis kelamin atau tanggal masuk diubah.</div>
                        @endif
                    </div>
                </div>
                <div class="col-md-4"><x-field name="nik" label="NIK (16 digit, atau -)" :value="$employee?->nik" maxlength="16" required /></div>
                <div class="col-md-4"><x-field name="nama" label="Nama" :value="$employee?->nama" maxlength="200" required /></div>
                <div class="col-md-4"><x-select name="jeniskelamin" label="Jenis kelamin" :options="$genders" :value="$employee?->jeniskelamin" required /></div>
                <div class="col-md-4"><x-field name="tempatlahir" label="Tempat lahir" :value="$employee?->tempatlahir" maxlength="100" /></div>
                <div class="col-md-4"><x-field name="tanggallahir" label="Tanggal lahir" type="date" :value="$date('tanggallahir')" required /></div>
                <div class="col-12"><x-field name="alamat" label="Alamat" :value="$employee?->alamat" maxlength="255" required /></div>
                <div class="col-md-4"><x-field name="nokk" label="No. KK (16 digit, atau -)" :value="$employee?->nokk" maxlength="16" required /></div>
                <div class="col-md-4"><x-select name="status" label="Status" :options="$maritalStatuses" :value="$employee?->status" /></div>
                <div class="col-md-4"><x-field name="jumlahanak" label="Jumlah anak" type="number" :value="$employee?->jumlahanak" min="0" max="50" /></div>
                <div class="col-md-4"><x-select name="agama" label="Agama" :options="$religions" :value="$employee?->agama" /></div>
                <div class="col-md-4"><x-select name="goldarah" label="Golongan darah" :options="$bloodTypes" :value="$employee?->goldarah" /></div>
                <div class="col-md-4"><x-field name="nohp" label="No. HP" type="tel" :value="$employee?->nohp" placeholder="081234567890" /></div>
                <div class="col-md-4"><x-field name="email" label="Email" type="email" :value="$employee?->email" maxlength="100" /></div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">Pendidikan dan NPWP</h3></div>
            <div class="card-body row">
                <div class="col-md-4"><x-field name="pendidikan" label="Pendidikan" :value="$employee?->pendidikan" maxlength="50" /></div>
                <div class="col-md-4"><x-field name="lulusandari" label="Lulusan dari" :value="$employee?->lulusandari" maxlength="200" /></div>
                <div class="col-md-4"><x-field name="tahunlulus" label="Tahun lulus" :value="$employee?->tahunlulus" maxlength="16" /></div>
                <div class="col-md-4"><x-field name="npwp" label="NPWP (20 digit)" :value="$employee?->npwp" maxlength="20" inputmode="numeric" /></div>
                <div class="col-md-4"><x-field name="namaberdasarnpwp" label="Nama sesuai NPWP" :value="$employee?->namaberdasarnpwp" maxlength="200" /></div>
                <div class="col-md-4"><x-field name="alamatberdasarnpwp" label="Alamat sesuai NPWP" :value="$employee?->alamatberdasarnpwp" maxlength="255" /></div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">Pekerjaan</h3></div>
            <div class="card-body row">
                <div class="col-md-4"><x-field name="tanggalmasuk" label="Tanggal masuk" type="date" :value="$date('tanggalmasuk')" required /></div>
                <div class="col-md-4"><x-field name="kodeposisi" label="Kode posisi" :value="$employee?->kodeposisi" maxlength="100" /></div>
                <div class="col-md-4"><x-select name="kodecabang" label="Cabang" :options="$branches" :value="$employee?->kodecabang" /></div>
                <div class="col-md-4"><x-select name="periodepenggajian" label="Periode penggajian" :options="\App\Models\Employee::PAYROLL_PERIODS" :value="$employee?->periodepenggajian" required /></div>
                <div class="col-md-4"><x-select name="statusbekerja" label="Status bekerja" :options="\App\Models\Employee::WORK_STATUSES" :value="$employee?->statusbekerja ?? 'AKTIF'" required /></div>
                <div class="col-md-4" data-show-if="resign"><x-field name="tanggalterakhirbekerja" label="Tanggal terakhir bekerja" type="date" :value="$date('tanggalterakhirbekerja')" /></div>
                <div class="col-md-4" data-show-if="resign">
                    <div class="mb-3">
                        <label for="tanggalberhentibekerja" class="form-label">Tanggal berhenti bekerja</label>
                        <input id="tanggalberhentibekerja" type="date" class="form-control" value="{{ $date('tanggalberhentibekerja') }}" disabled>
                        <div class="form-text">Otomatis: sehari setelah tanggal terakhir bekerja.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">BPJS</h3></div>
            <div class="card-body row">
                <div class="col-md-6">
                    <fieldset class="mb-3">
                        <legend class="form-label fs-6">BPJS Ketenagakerjaan</legend>
                        @foreach (\App\Models\Employee::BPJSTK_PROGRAMS as $program)
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="bpjstk[]" id="bpjstk-{{ $program }}" value="{{ $program }}" @checked(in_array($program, $programs, true))>
                                <label class="form-check-label" for="bpjstk-{{ $program }}">{{ $program }}</label>
                            </div>
                        @endforeach
                    </fieldset>
                    <x-field name="nobpjstk" label="No. BPJS Ketenagakerjaan" :value="$employee?->nobpjstk" maxlength="50" />
                </div>
                <div class="col-md-6">
                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="bpjskesehatan" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" name="bpjskesehatan" id="bpjskesehatan" value="1" @checked($hasBpjsHealth)>
                        <label class="form-check-label" for="bpjskesehatan">Peserta BPJS Kesehatan</label>
                    </div>
                    <div data-show-if="bpjs">
                        <x-field name="nobpjskesehatan" label="No. BPJS Kesehatan" :value="$employee?->nobpjskesehatan" maxlength="50" />
                    </div>
                </div>
            </div>
        </div>

        </fieldset>

        @unless ($readonly)
            <button type="submit" class="btn btn-primary mb-4">Simpan</button>
        @endunless
        <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary mb-4">{{ $readonly ? 'Kembali' : 'Batal' }}</a>
        @if ($employee)
            <a href="{{ route('employees.attachments.index', $employee) }}" class="btn btn-outline-secondary mb-4">Lampiran</a>
        @endif
    </form>
@endsection

@push('css')
    <style>
        #employee-form input:not([type="date"]):not(:placeholder-shown) { text-transform: uppercase; }
    </style>
@endpush

@push('js')
    <script>
        (() => {
            const form = document.getElementById('employee-form');
            const workStatus = form.elements.statusbekerja;
            const health = form.querySelector('#bpjskesehatan');
            const lastDay = form.elements.tanggalterakhirbekerja;
            const stopDay = form.querySelector('#tanggalberhentibekerja');

            const toggle = (key, visible) => form.querySelectorAll(`[data-show-if="${key}"]`)
                .forEach((element) => element.classList.toggle('d-none', !visible));

            const refresh = () => {
                toggle('resign', workStatus.value === 'RESIGN');
                toggle('bpjs', health.checked);
                form.elements.nobpjskesehatan.required = health.checked;

                // Hanya pratinjau; nilai yang disimpan dihitung di server.
                if (lastDay.value) {
                    const next = new Date(`${lastDay.value}T00:00:00Z`);
                    next.setUTCDate(next.getUTCDate() + 1);
                    stopDay.value = next.toISOString().slice(0, 10);
                } else {
                    stopDay.value = '';
                }
            };

            form.addEventListener('input', refresh);
            form.addEventListener('change', refresh);
            refresh();
        })();
    </script>
@endpush
