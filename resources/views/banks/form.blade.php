@php($readonly = $bank && ! auth()->user()->can('FormMasterBank', 'memperbaharui'))
@extends('layouts.app', ['title' => $readonly ? 'Lihat bank' : ($bank ? 'Ubah bank' : 'Tambah bank')])

@section('body')
    <form action="{{ $bank ? route('banks.update', $bank) : route('banks.store') }}" method="post" id="bank-form">
        @csrf
        @if ($bank)
            @method('PUT')
        @endif

        <div class="card mb-4">
            <div class="card-body">
                <fieldset class="row" @disabled($readonly)>
                    <div class="col-md-4"><x-select name="bankname" label="Nama bank" :options="$bankNames" :value="$bank?->bankname" required /></div>
                    <div class="col-md-4"><x-field name="norekening" label="No rekening" :value="$bank?->norekening" maxlength="100" inputmode="numeric" required /></div>
                    <div class="col-md-4">
                        <x-field name="registryidbank" :label="$bank ? 'Registry ID' : 'Registry ID (otomatis)'" :value="$bank?->registryidbank" maxlength="100" :readonly="! $registryIdTaken" />
                        @if ($registryIdTaken)
                            <div id="registry-warning" class="alert alert-warning py-2" role="alert">Registry ID otomatis sudah dipakai bank lain. Ketik ID yang berbeda.</div>
                        @endif
                    </div>
                    <div class="col-md-12"><x-field name="namapemilik" label="Nama pemilik" :value="$bank?->namapemilik" maxlength="200" class="text-uppercase" /></div>
                    <div class="col-md-6"><x-select name="bankaccount" label="Akun bank" :options="$bankAccounts" :value="$bank?->bankaccount" required />
                        @if ($accountUsed)
                            <div class="form-text mt-n2 mb-3">Sudah dipakai transaksi, jadi akun bank tidak bisa diganti.</div>
                        @endif
                    </div>
                    <div class="col-md-6"><x-select name="bankcharge" label="Akun bank charge" :options="$chargeAccounts" :value="$bank?->bankcharge" /></div>
                </fieldset>
            </div>
        </div>

        @unless ($readonly)
            <button type="submit" class="btn btn-primary mb-4">Simpan</button>
        @endunless
        <a href="{{ route('banks.index') }}" class="btn btn-outline-secondary mb-4">{{ $readonly ? 'Kembali' : 'Batal' }}</a>
        @if ($bank)
            <a href="{{ route('banks.attachments.index', $bank) }}" class="btn btn-outline-secondary mb-4">Lampiran</a>
        @endif
    </form>
@endsection

@push('js')
    @unless ($bank)
    <script>
        (() => {
            const form = document.getElementById('bank-form');
            const number = form.elements.norekening;
            const registryId = form.elements.registryidbank;
            const preview = () => {
                const digits = number.value.replace(/[\s.\-]/g, '');
                return digits.length < 6 ? '' : digits.slice(0, 3) + digits.slice(-3);
            };
            // ID otomatis yang bentrok; selama rekening menghasilkan ID ini, isian manual dipertahankan.
            const taken = registryId.readOnly ? null : preview();
            let typed = registryId.value;

            // Hanya pratinjau; sama dengan Bank::registryId(), nilai yang disimpan ditentukan server.
            number.addEventListener('input', () => {
                const automatic = preview();
                if (!registryId.readOnly) {
                    typed = registryId.value;
                }
                registryId.value = automatic === taken ? typed : automatic;
                registryId.readOnly = automatic !== taken;
                document.getElementById('registry-warning')?.classList.toggle('d-none', automatic !== taken);
            });
        })();
    </script>
    @endunless
@endpush
