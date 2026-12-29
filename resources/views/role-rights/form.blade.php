@extends('layouts.app', ['title' => $readonly ? 'Lihat hak akses' : ($right ? 'Ubah hak akses' : 'Tambah hak akses')])

@section('body')
    <form action="{{ $right ? route('role-rights.update', $right) : route('role-rights.store') }}" method="post">
        @csrf
        @if ($right)
            @method('PUT')
        @endif

        <div class="card mb-4">
            <div class="card-body">
                <fieldset @disabled($readonly)>
                    <div class="row">
                        <div class="col-md-6"><x-select name="role" label="Role" :options="$roles" :value="$right?->role" :disabled="(bool) $right" :required="! $right" /></div>
                        <div class="col-md-6"><x-select name="formname" label="Form" :options="$forms" :value="$right?->formname" :disabled="(bool) $right" :required="! $right" /></div>
                    </div>
                    @foreach (\App\Models\RoleRight::RIGHTS as $column)
                        <div class="form-check form-check-inline">
                            <input type="checkbox" class="form-check-input" id="{{ $column }}" name="{{ $column }}" value="1" @checked(session()->hasOldInput() ? old($column) : $right?->{$column})>
                            <label class="form-check-label" for="{{ $column }}">{{ ucfirst($column) }}</label>
                        </div>
                    @endforeach
                </fieldset>
            </div>
        </div>

        @unless ($readonly)
            <button type="submit" class="btn btn-primary mb-4">Simpan</button>
        @endunless
        <a href="{{ route('role-rights.index') }}" class="btn btn-outline-secondary mb-4">{{ $readonly ? 'Kembali' : 'Batal' }}</a>
    </form>
@endsection
