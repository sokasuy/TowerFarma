@extends('layouts.app', ['title' => 'Dashboard'])

@section('body')
    @if ($stats)
        <div class="row">
            @foreach ([
                ['Total pengguna', $stats['users'], 'primary', 'bi-people', route('users.index'), 'FormMasterUser'],
                ['Pengguna aktif', $stats['activeUsers'], 'success', 'bi-person-check', route('users.index'), 'FormMasterUser'],
                ['Role', $stats['roles'], 'warning', 'bi-shield-lock', route('roles.index'), 'FormMasterRole'],
            ] as [$label, $value, $color, $icon, $url, $form])
                <div class="col-sm-6 col-lg-4">
                    <div class="small-box text-bg-{{ $color }}">
                        <div class="inner">
                            <h3>{{ $value }}</h3>
                            <p>{{ $label }}</p>
                        </div>
                        <i class="small-box-icon bi {{ $icon }}"></i>
                        @can($form)
                            <a href="{{ $url }}" class="small-box-footer">Lihat <i class="bi bi-arrow-right-circle"></i></a>
                        @endcan
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="card">
        <div class="card-body">Selamat datang, <strong>{{ auth()->user()->name }}</strong>.</div>
    </div>
@endsection
