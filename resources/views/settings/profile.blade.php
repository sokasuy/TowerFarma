@extends('layouts.app', ['title' => 'Profil'])

@section('body')
    <div class="row">
        <div class="col-lg-6">
            <div class="card mb-4">
                <form action="{{ route('profile.update') }}" method="post" class="card-body">
                    @csrf
                    @method('PATCH')
                    <x-field name="name" label="Nama" :value="$user->name" required autocomplete="name" />
                    <x-field name="email" label="Email" type="email" :value="$user->email" required autocomplete="username" />
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </form>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card card-danger card-outline mb-4">
                <div class="card-header"><h3 class="card-title">Hapus akun</h3></div>
                <form action="{{ route('profile.destroy') }}" method="post" class="card-body"
                      onsubmit="return confirm('Hapus akun Anda secara permanen?')">
                    @csrf
                    @method('DELETE')
                    <p>Akun yang dihapus tidak bisa dikembalikan. Masukkan password untuk melanjutkan.</p>
                    <x-field name="password" label="Password" type="password" required autocomplete="current-password" />
                    <button type="submit" class="btn btn-danger">Hapus akun</button>
                </form>
            </div>
        </div>
    </div>
@endsection
