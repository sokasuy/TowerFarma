@extends('layouts.app', ['title' => 'Jurnal'])

@section('body')
    <div class="card">
        <div class="card-header">
            <form method="get" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="sumber" class="form-label small mb-1">Sumber transaksi</label>
                    <select id="sumber" name="sumber" class="form-select">
                        <option value="">Semua sumber</option>
                        @foreach ($sources as $source => $label)
                            <option value="{{ $source }}" @selected(($filters['sumber'] ?? '') === $source)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="dari" class="form-label small mb-1">Dari tanggal</label>
                    <input type="date" id="dari" name="dari" value="{{ $filters['dari'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label for="sampai" class="form-label small mb-1">Sampai tanggal</label>
                    <input type="date" id="sampai" name="sampai" value="{{ $filters['sampai'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label for="search" class="form-label small mb-1">Cari</label>
                    <input type="search" id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="No jurnal, no transaksi, akun">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">Tampilkan</button>
                    <a href="{{ route('journals.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
        <div class="card-body p-0">
            @include('journals.table')
        </div>
        @if ($numbers->hasPages())
            <div class="card-footer">{{ $numbers->links() }}</div>
        @endif
    </div>
@endsection
