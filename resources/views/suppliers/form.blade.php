@php($readonly = $supplier && ! auth()->user()->can('FormMasterSupplier', 'memperbaharui'))
@extends('layouts.app', ['title' => $readonly ? 'Lihat supplier' : ($supplier ? 'Ubah supplier' : 'Tambah supplier')])

@section('body')
    <form action="{{ $supplier ? route('suppliers.update', $supplier) : route('suppliers.store') }}" method="post" id="supplier-form">
        @csrf
        @if ($supplier)
            @method('PUT')
        @endif

        <div class="card mb-4">
            <div class="card-body">
                <fieldset class="row" @disabled($readonly)>
                    <div class="col-md-4">
                        @if ($supplier)
                            <div class="mb-3">
                                <label for="kodesupplier" class="form-label">Kode supplier</label>
                                <input id="kodesupplier" class="form-control" value="{{ $supplier->kodesupplier }}" disabled>
                            </div>
                        @else
                            <x-field name="kodesupplier" label="Kode supplier" maxlength="255" class="text-uppercase" placeholder="Otomatis dari nama, boleh diubah" />
                        @endif
                    </div>
                    <div class="col-md-8"><x-field name="namasupplier" label="Nama supplier" :value="$supplier?->namasupplier" maxlength="255" class="text-uppercase" required /></div>
                    <div class="col-12"><x-field name="alamatsupplier" label="Alamat" :value="$supplier?->alamatsupplier" maxlength="255" class="text-uppercase" /></div>
                    <div class="col-md-4"><x-field name="contactperson" label="Contact person" :value="$supplier?->contactperson" maxlength="100" class="text-uppercase" /></div>
                    <div class="col-md-4"><x-field name="telepon" label="Telepon" type="tel" :value="$supplier?->telepon" maxlength="100" /></div>
                    <div class="col-md-4"><x-field name="email" label="Email" type="email" :value="$supplier?->email" maxlength="100" /></div>
                    <div class="col-md-4"><x-select name="jatuhtempo" label="Jatuh tempo" :options="$dueTerms" keyed :value="$supplier?->jatuhtempo" required /></div>
                    <div class="col-12">
                        <div class="form-check">
                            <input type="hidden" name="discontinue" value="0">
                            <input class="form-check-input" type="checkbox" name="discontinue" id="discontinue" value="1" @checked(old('discontinue', $supplier?->discontinue))>
                            <label class="form-check-label" for="discontinue">Discontinue</label>
                        </div>
                    </div>
                </fieldset>
            </div>
        </div>

        @unless ($readonly)
            <button type="submit" class="btn btn-primary mb-4">Simpan</button>
        @endunless
        <a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary mb-4">{{ $readonly ? 'Kembali' : 'Batal' }}</a>
        @if ($supplier)
            <a href="{{ route('suppliers.attachments.index', $supplier) }}" class="btn btn-outline-secondary mb-4">Lampiran</a>
        @endif
    </form>
@endsection

@unless ($supplier)
    @push('js')
        <script>
            (() => {
                const form = document.getElementById('supplier-form');
                const name = form.elements.namasupplier;
                const code = form.elements.kodesupplier;
                // Sama dengan Item::codeFrom().
                const generate = () => name.value.toUpperCase().replace(/[^B-DF-HJ-NP-TV-Z0-9]/g, '');
                // Kode yang diketik user tidak ditimpa, termasuk sesudah gagal simpan.
                let manual = code.value !== '' && code.value.toUpperCase() !== generate();

                name.addEventListener('input', () => {
                    if (! manual) {
                        code.value = generate();
                    }
                });
                code.addEventListener('input', () => manual = code.value.trim() !== '');
            })();
        </script>
    @endpush
@endunless
