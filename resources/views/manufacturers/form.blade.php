@php
    $readonly = $manufacturer && ! auth()->user()->can('FormMasterPabrik', 'memperbaharui');
    $discontinue = (bool) old('discontinue', $manufacturer?->discontinue);
    $discontinuedOn = ($manufacturer?->discontinue ? $manufacturer->tgldiscontinue?->toDateString() : null) ?? \App\Models\Branch::today();
@endphp
@extends('layouts.app', ['title' => $readonly ? 'Lihat pabrik' : ($manufacturer ? 'Ubah pabrik' : 'Tambah pabrik')])

@section('body')
    <form action="{{ $manufacturer ? route('manufacturers.update', $manufacturer) : route('manufacturers.store') }}" method="post">
        @csrf
        @if ($manufacturer)
            @method('PUT')
        @endif

        <div class="card mb-4">
            <div class="card-body">
                <fieldset class="row" @disabled($readonly)>
                    <div class="col-md-8"><x-field name="namapabrik" label="Nama pabrik" :value="$manufacturer?->namapabrik" maxlength="255" class="text-uppercase" required /></div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="tgldiscontinue" class="form-label">Tanggal discontinue</label>
                            <input id="tgldiscontinue" type="date" class="form-control" value="{{ $discontinue ? $discontinuedOn : '' }}" data-date="{{ $discontinuedOn }}" disabled>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input type="hidden" name="discontinue" value="0">
                            <input class="form-check-input" type="checkbox" name="discontinue" id="discontinue" value="1" @checked($discontinue)>
                            <label class="form-check-label" for="discontinue">Discontinue</label>
                        </div>
                    </div>
                </fieldset>
            </div>
        </div>

        @unless ($readonly)
            <button type="submit" class="btn btn-primary mb-4">Simpan</button>
        @endunless
        <a href="{{ route('manufacturers.index') }}" class="btn btn-outline-secondary mb-4">{{ $readonly ? 'Kembali' : 'Batal' }}</a>
        @if ($manufacturer)
            <a href="{{ route('manufacturers.attachments.index', $manufacturer) }}" class="btn btn-outline-secondary mb-4">Lampiran</a>
        @endif
    </form>
@endsection

@push('js')
    <script>
        (() => {
            const discontinue = document.getElementById('discontinue');
            const date = document.getElementById('tgldiscontinue');

            // Hanya pratinjau; tanggal yang disimpan dihitung di server.
            discontinue.addEventListener('change', () => date.value = discontinue.checked ? date.dataset.date : '');
        })();
    </script>
@endpush
