@php($readonly = $coa && ! auth()->user()->can('FormMasterCOA', 'memperbaharui'))
@extends('layouts.app', ['title' => $readonly ? 'Lihat akun' : ($coa ? 'Ubah akun' : 'Tambah akun')])

@section('body')
    <form action="{{ $coa ? route('coa.update', $coa) : route('coa.store') }}" method="post">
        @csrf
        @if ($coa)
            @method('PUT')
        @endif

        <div class="card mb-4">
            <div class="card-body">
                <fieldset class="row" @disabled($readonly)>
                    <div class="col-md-3"><x-field name="noakun" label="No akun (4 digit)" :value="$coa?->noakun" maxlength="4" inputmode="numeric" pattern="[0-9]{4}" oninput="if (this.value.length === 4) this.form.tipe.value = this.value.endsWith('00') ? 'HEADER' : 'DETAIL'" :disabled="(bool) $coa" :required="! $coa" /></div>
                    <div class="col-md-9"><x-field name="namaakun" label="Nama akun" :value="$coa?->namaakun" maxlength="255" class="text-uppercase" required /></div>
                    <div class="col-md-4"><x-select name="kelompok" label="Kelompok" :options="$groups" :value="$coa?->kelompok" required /></div>
                    <div class="col-md-4"><x-select name="tipe" label="Tipe" :options="\App\Models\Coa::TYPES" :value="$coa?->tipe" required /></div>
                    <div class="col-md-4"><x-select name="saldo" label="Saldo normal" :options="\App\Models\Coa::BALANCES" :value="$coa?->debit ? 'DEBIT' : ($coa?->kredit ? 'KREDIT' : null)" required /></div>
                    <div class="col-12"><x-field name="keterangan" label="Keterangan" :value="$coa?->keterangan" maxlength="255" /></div>
                    <div class="col-12 d-flex flex-wrap gap-4">
                        @foreach (['neraca' => 'Neraca', 'labarugi' => 'Laba rugi', 'discontinue' => 'Discontinue'] as $flag => $label)
                            <div class="form-check">
                                <input type="hidden" name="{{ $flag }}" value="0">
                                <input type="checkbox" class="form-check-input" id="{{ $flag }}" name="{{ $flag }}" value="1" @checked(old($flag, $coa?->{$flag}))>
                                <label class="form-check-label" for="{{ $flag }}">{{ $label }}</label>
                            </div>
                        @endforeach
                        @if ($coa?->tgldiscontinue)
                            <span class="text-body-secondary">Discontinue sejak {{ $coa->tgldiscontinue->format('d-m-Y') }}</span>
                        @endif
                    </div>
                </fieldset>
            </div>
        </div>

        @error('konfirmasi_discontinue')
            <div class="alert alert-warning" role="alert"><i class="bi bi-exclamation-triangle me-1"></i> {{ $message }}</div>
        @enderror

        @unless ($readonly)
            @if ($errors->has('konfirmasi_discontinue'))
                <button type="submit" name="konfirmasi_discontinue" value="1" class="btn btn-warning mb-4">Tetap simpan</button>
            @else
                <button type="submit" class="btn btn-primary mb-4">Simpan</button>
            @endif
        @endunless
        <a href="{{ route('coa.index') }}" class="btn btn-outline-secondary mb-4">{{ $readonly ? 'Kembali' : 'Batal' }}</a>
    </form>
@endsection
