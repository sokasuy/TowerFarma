@extends('adminlte::auth.auth-master', ['authType' => 'login'])

@section('auth_body')
    <p class="login-box-msg">Masukkan kode dari aplikasi autentikator, atau salah satu kode pemulihan.</p>

    <form action="{{ route('two-factor.login.store') }}" method="post">
        @csrf
        <x-field name="code" label="Kode autentikator" inputmode="numeric" autocomplete="one-time-code" autofocus />
        <x-field name="recovery_code" label="Atau kode pemulihan" autocomplete="off" />
        <button type="submit" class="btn btn-primary w-100">Lanjutkan</button>
    </form>
@endsection
