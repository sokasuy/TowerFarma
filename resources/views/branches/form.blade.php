@php($readonly = $branch && ! auth()->user()->can('FormMasterCabang', 'memperbaharui'))
@extends('layouts.app', ['title' => $readonly ? 'Lihat cabang' : ($branch ? 'Ubah cabang' : 'Tambah cabang')])

@section('body')
    <form action="{{ $branch ? route('branches.update', $branch) : route('branches.store') }}" method="post">
        @csrf
        @if ($branch)
            @method('PUT')
        @endif

        <div class="card mb-4">
            <div class="card-body">
                <fieldset class="row" @disabled($readonly)>
                    <div class="col-md-4"><x-field name="kodecabang" label="Kode cabang" :value="$branch?->kodecabang" maxlength="50" class="text-uppercase" :disabled="(bool) $branch" :required="! $branch" /></div>
                    <div class="col-md-8"><x-field name="namacabang" label="Nama cabang" :value="$branch?->namacabang" maxlength="255" class="text-uppercase" required /></div>
                    <div class="col-12"><x-field name="alamat" label="Alamat" :value="$branch?->alamat" maxlength="255" class="text-uppercase" /></div>
                    <div class="col-md-6"><x-select name="kota" label="Kota" :options="$cities" :value="$branch?->kota" /></div>
                    <div class="col-md-6"><x-select name="provinsi" label="Provinsi" :options="$provinces" :value="$branch?->provinsi" /></div>
                    <div class="col-md-4"><x-field name="contactperson" label="Contact person" :value="$branch?->contactperson" maxlength="150" class="text-uppercase" /></div>
                    <div class="col-md-4"><x-field name="telepon" label="Telepon" type="tel" :value="$branch?->telepon" maxlength="15" /></div>
                    <div class="col-md-4"><x-field name="email" label="Email" type="email" :value="$branch?->email" maxlength="150" /></div>
                    <div class="col-md-6"><x-field name="startdate" label="Tanggal mulai" type="date" :value="$branch?->startdate?->format('Y-m-d') ?? \App\Models\Branch::today()" :min="$branch ? null : \App\Models\Branch::today()" required /></div>
                    <div class="col-md-6"><x-field name="enddate" label="Tanggal selesai (kosong = tanpa batas)" type="date" :value="$branch?->enddate?->format('Y-m-d')" /></div>
                </fieldset>
            </div>
        </div>

        @unless ($readonly)
            <button type="submit" class="btn btn-primary mb-4">Simpan</button>
        @endunless
        <a href="{{ route('branches.index') }}" class="btn btn-outline-secondary mb-4">{{ $readonly ? 'Kembali' : 'Batal' }}</a>
    </form>
@endsection
