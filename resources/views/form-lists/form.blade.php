@php($readonly = $form && ! auth()->user()->can('FormMasterFormList', 'memperbaharui'))
@extends('layouts.app', ['title' => $readonly ? 'Lihat form' : ($form ? 'Ubah form' : 'Tambah form')])

@section('body')
    <form action="{{ $form ? route('form-lists.update', $form) : route('form-lists.store') }}" method="post">
        @csrf
        @if ($form)
            @method('PUT')
        @endif

        <div class="card mb-4">
            <div class="card-body">
                <fieldset class="row" @disabled($readonly)>
                    <div class="col-md-6"><x-field name="formname" label="Nama form" :value="$form?->formname" maxlength="100" placeholder="FormMasterItem" :disabled="(bool) $form" :required="! $form" /></div>
                    <div class="col-md-6"><x-field name="displayname" label="Nama tampilan" :value="$form?->displayname" maxlength="100" class="text-uppercase" required /></div>
                    <div class="col-md-4"><x-field name="groupmenucode" label="Kode grup menu" :value="$form?->groupmenucode" maxlength="100" required /></div>
                    <div class="col-md-4"><x-field name="menucode" label="Kode menu" :value="$form?->menucode" maxlength="100" required /></div>
                    <div class="col-md-4"><x-field name="submenucode" label="Kode submenu" :value="$form?->submenucode" maxlength="100" /></div>
                </fieldset>
                <div class="form-text">Nama form baru bisa diatur di Master Role Right, tetapi baru membatasi akses setelah halaman web-nya memakai nama tersebut.</div>
            </div>
        </div>

        @unless ($readonly)
            <button type="submit" class="btn btn-primary mb-4">Simpan</button>
        @endunless
        <a href="{{ route('form-lists.index') }}" class="btn btn-outline-secondary mb-4">{{ $readonly ? 'Kembali' : 'Batal' }}</a>
    </form>
@endsection
