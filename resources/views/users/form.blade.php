@php($readonly = $user && ! auth()->user()->can('FormMasterUser', 'memperbaharui'))
@extends('layouts.app', ['title' => $readonly ? 'Lihat user' : ($user ? 'Ubah user' : 'Tambah user')])

@section('body')
    <div class="row">
        <div class="col-lg-6">
            <div class="card mb-4">
                <form action="{{ $user ? route('users.update', $user) : route('users.store') }}" method="post" class="card-body">
                    @csrf
                    @if ($user)
                        @method('PUT')
                    @endif

                    <fieldset @disabled($readonly)>
                    <x-field name="name" label="Nama" :value="$user?->name" required />
                    <x-field name="email" label="Email" type="email" :value="$user?->email" required autocomplete="off" />

                    <div class="mb-3">
                        <label for="role" class="form-label">Role</label>
                        <select id="role" name="role" @class(['form-select', 'is-invalid' => $errors->has('role')])>
                            <option value="">(tanpa role)</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role }}" @selected(old('role', $user?->role) === $role)>{{ $role }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback">{{ $errors->first('role') }}</div>
                    </div>

                    <x-field name="startdate" label="Tanggal mulai" type="date" :value="$user?->startdate?->format('Y-m-d') ?? \App\Models\User::today()" :min="$user ? null : \App\Models\User::today()" required />
                    <x-field name="enddate" label="Tanggal selesai (kosong = tanpa batas)" type="date" :value="$user?->enddate?->format('Y-m-d')" />

                    @unless ($user)
                        <x-field name="password" label="Password" type="password" required autocomplete="new-password" />
                        <x-field name="password_confirmation" label="Ulangi password" type="password" required autocomplete="new-password" />
                    @endunless

                    </fieldset>

                    @unless ($readonly)
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    @endunless
                    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">{{ $readonly ? 'Kembali' : 'Batal' }}</a>
                </form>
            </div>
        </div>

        @if ($user && ! $readonly)
            <div class="col-lg-6">
                <div class="card card-warning card-outline mb-4">
                    <div class="card-header"><h3 class="card-title">Ganti password</h3></div>
                    <form action="{{ route('users.password', $user) }}" method="post" class="card-body">
                        @csrf
                        @method('PUT')
                        <x-field name="password" label="Password baru" type="password" required autocomplete="new-password" />
                        <x-field name="password_confirmation" label="Ulangi password baru" type="password" required autocomplete="new-password" />
                        <button type="submit" class="btn btn-warning">Ganti password</button>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection
