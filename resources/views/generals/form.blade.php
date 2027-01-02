@php($readonly = $locked || ($general && ! auth()->user()->can('FormMasterGeneral', 'memperbaharui')))
@extends('layouts.app', ['title' => $readonly ? 'Lihat data general' : ($general ? 'Ubah data general' : 'Tambah data general')])

@section('body')
    @if ($locked)
        <div class="alert alert-info">{{ $used ? 'Jatuh tempo ini sudah dipakai transaksi, jadi hanya bisa dibaca.' : 'Kategori ini terkunci, datanya hanya bisa dibaca.' }}</div>
    @endif

    <form action="{{ $general ? route('generals.update', $general) : route('generals.store') }}" method="post">
        @csrf
        @if ($general)
            @method('PUT')
        @endif

        <div class="card mb-4">
            <div class="card-body">
                <fieldset class="row" @disabled($readonly)>
                    <div class="col-md-4"><x-select name="kategori" label="Kategori" :options="$categories" :value="$general?->kategori" required /></div>
                    <div class="col-md-4"><x-field name="kode" label="Kode" :value="$general?->kode" maxlength="100" :class="$readonly ? '' : 'text-uppercase'" /></div>
                    <div class="col-md-4"><x-field name="keterangan" label="Keterangan" :value="$general?->keterangan" maxlength="255" :class="$readonly ? '' : 'text-uppercase'" required /></div>
                </fieldset>
            </div>
        </div>

        @unless ($readonly)
            <button type="submit" class="btn btn-primary mb-4">Simpan</button>
        @endunless
        <a href="{{ route('generals.index') }}" class="btn btn-outline-secondary mb-4">{{ $readonly ? 'Kembali' : 'Batal' }}</a>
    </form>
@endsection
