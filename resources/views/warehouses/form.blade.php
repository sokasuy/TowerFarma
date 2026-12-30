@php($readonly = $warehouse && ! auth()->user()->can('FormMasterGudang', 'memperbaharui'))
@extends('layouts.app', ['title' => $readonly ? 'Lihat gudang' : ($warehouse ? 'Ubah gudang' : 'Tambah gudang')])

@section('body')
    <form action="{{ $warehouse ? route('warehouses.update', $warehouse) : route('warehouses.store') }}" method="post">
        @csrf
        @if ($warehouse)
            @method('PUT')
        @endif

        <div class="card mb-4">
            <div class="card-body">
                <fieldset class="row" @disabled($readonly)>
                    <div class="col-md-4"><x-select name="kodecabang" label="Cabang" :options="$branches" :value="$warehouse?->kodecabang" :disabled="(bool) $warehouse" :required="! $warehouse" /></div>
                    <div class="col-md-3"><x-field name="kodegudang" label="Kode gudang" :value="$warehouse?->kodegudang" maxlength="50" class="text-uppercase" :disabled="(bool) $warehouse" :required="! $warehouse" /></div>
                    <div class="col-md-5"><x-field name="namagudang" label="Nama gudang" :value="$warehouse?->namagudang" maxlength="255" class="text-uppercase" required /></div>
                </fieldset>
            </div>
        </div>

        @unless ($readonly)
            <button type="submit" class="btn btn-primary mb-4">Simpan</button>
        @endunless
        <a href="{{ route('warehouses.index') }}" class="btn btn-outline-secondary mb-4">{{ $readonly ? 'Kembali' : 'Batal' }}</a>
    </form>
@endsection
