@extends('adminlte::page')

@section('content_header')
    <h3 class="mb-0">{{ $title }}</h3>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    @yield('body')
@endsection
