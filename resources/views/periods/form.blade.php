@php($readonly = ! auth()->user()->can('FormPeriodStatus', 'memperbaharui'))
@extends('layouts.app', ['title' => $readonly ? 'Lihat period status' : 'Ubah period status'])

@section('body')
    <form action="{{ route('periods.update', $period) }}" method="post">
        @csrf
        @method('PUT')

        <fieldset @disabled($readonly)>
            <div class="card mb-4">
                <div class="card-body row">
                    @foreach (['Periode' => $period->periodname, 'Transaksi' => $form, 'Mulai' => $period->perioddatestart->format('d-m-Y'), 'Selesai' => $period->perioddateend->format('d-m-Y')] as $label => $value)
                        <div class="col-md-3 mb-3">
                            <label class="form-label" for="info-{{ $loop->index }}">{{ $label }}</label>
                            <input id="info-{{ $loop->index }}" class="form-control" value="{{ $value }}" disabled>
                        </div>
                    @endforeach
                    <div class="col-md-3"><x-select name="periodstatus" label="Status" :options="\App\Models\PeriodStatus::STATUSES" :value="$period->periodstatus" required /></div>
                </div>
            </div>
        </fieldset>

        @unless ($readonly)
            <button type="submit" class="btn btn-primary mb-4">Simpan</button>
        @endunless
        <a href="{{ route('periods.index') }}" class="btn btn-outline-secondary mb-4">{{ $readonly ? 'Kembali' : 'Batal' }}</a>
    </form>
@endsection
