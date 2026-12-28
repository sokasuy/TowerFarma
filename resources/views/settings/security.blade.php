@extends('layouts.app', ['title' => 'Keamanan'])

@section('body')
    <div class="row">
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-header"><h3 class="card-title">Ganti password</h3></div>
                <form action="{{ route('user-password.update') }}" method="post" class="card-body">
                    @csrf
                    @method('PUT')
                    <x-field name="current_password" label="Password saat ini" type="password" required autocomplete="current-password" />
                    <x-field name="password" label="Password baru" type="password" required autocomplete="new-password" />
                    <x-field name="password_confirmation" label="Ulangi password baru" type="password" required autocomplete="new-password" />
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </form>
            </div>
        </div>

        @if ($canManageTwoFactor)
            <div class="col-lg-6">
                <div class="card mb-4">
                    <div class="card-header"><h3 class="card-title">Autentikasi dua langkah (2FA)</h3></div>
                    <div class="card-body">
                        @if (! $user->two_factor_secret)
                            <p>Saat login, Anda akan diminta kode dari aplikasi autentikator di ponsel.</p>
                            <form action="{{ route('two-factor.enable') }}" method="post">
                                @csrf
                                <button type="submit" class="btn btn-primary">Aktifkan 2FA</button>
                            </form>
                        @else
                            @if (! $user->two_factor_confirmed_at)
                                <p>Pindai QR code ini dengan aplikasi autentikator, lalu masukkan kodenya.</p>
                                <div class="bg-white d-inline-block p-2 mb-3">{!! $user->twoFactorQrCodeSvg() !!}</div>
                                <p class="small">Kunci manual: <code>{{ decrypt($user->two_factor_secret) }}</code></p>
                                <form action="{{ route('two-factor.confirm') }}" method="post" class="mb-3">
                                    @csrf
                                    <x-field name="code" label="Kode" bag="confirmTwoFactorAuthentication" inputmode="numeric" autocomplete="one-time-code" required />
                                    <button type="submit" class="btn btn-primary">Konfirmasi</button>
                                </form>
                            @else
                                <p><span class="badge text-bg-success">Aktif</span></p>
                                <p>Simpan kode pemulihan ini di tempat aman. Tiap kode hanya bisa dipakai sekali.</p>
                                <pre class="bg-body-secondary p-3 rounded">{{ implode("\n", $user->recoveryCodes()) }}</pre>
                                <form action="{{ route('two-factor.regenerate-recovery-codes') }}" method="post" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-secondary">Buat kode baru</button>
                                </form>
                            @endif
                            <form action="{{ route('two-factor.disable') }}" method="post" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger">Matikan 2FA</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
