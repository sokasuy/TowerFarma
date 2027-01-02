@php
    $cancelled = (bool) $purchasing?->cancel;
    $readonly = $purchasing && ($cancelled || $paid || $periodClosed || $lockedBy || ! auth()->user()->can('FormPembelian', 'memperbaharui'));
    $lineRows = ! $readonly && old('_token') !== null && old('_method') !== 'DELETE' ? (array) old('lines', []) : $lineRows;
    $warehouse = (string) old('kodegudang', $purchasing?->kodegudang);
@endphp
@extends('layouts.app', ['title' => $readonly ? 'Lihat pembelian' : ($purchasing ? 'Ubah pembelian' : 'Tambah pembelian')])

@section('body')
    @if ($lockedBy)
        <div class="alert alert-danger" role="alert">{{ $lockedBy }}</div>
    @elseif ($lockToken)
        @include('partials.edit-lock', ['lockUrl' => route('purchasings.lock', $purchasing)])
    @endif
    @if ($cancelled)
        <div class="alert alert-warning" role="alert">Faktur ini sudah dibatalkan{{ $purchasing->tglcancel ? ' pada '.$purchasing->tglcancel->format('d-m-Y') : '' }}.{{ $purchasing->keterangancancel ? ' Keterangan: '.$purchasing->keterangancancel : '' }}</div>
    @endif

    @if ($periodClosed && ! $cancelled)
        <div class="alert alert-warning" role="alert">Periode faktur ini sudah CLOSED, jadi tidak bisa diubah.</div>
    @endif

    @if ($paid && ! $cancelled)
        <div class="alert alert-warning" role="alert">Faktur ini sudah dibayar, jadi tidak bisa diubah atau dibatalkan. Batalkan pembayarannya dulu.</div>
    @endif

    @error('cancel')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    @if ($errors->any() && ! $errors->hasAny(['cancel', 'tglcancel', 'keterangancancel', 'konfirmasi']))
        <div class="alert alert-danger">Ada isian yang belum benar. Periksa kolom bertanda merah.</div>
    @endif

    <form action="{{ $purchasing ? route('purchasings.update', $purchasing) : route('purchasings.store') }}" method="post" id="purchasing-form">
        @if ($purchasing)
            <input type="hidden" name="token_edit" value="{{ $lockToken }}">
        @endif
        @csrf
        @if ($purchasing)
            @method('PUT')
        @endif

        <fieldset @disabled($readonly)>

        <div class="card mb-4">
            <div class="card-body row">
                <div class="col-md-4">
                    @if ($purchasing)
                        <div class="mb-3">
                            <label for="nofaktur" class="form-label">No faktur</label>
                            <input id="nofaktur" class="form-control" value="{{ $purchasing->nofaktur }}" disabled>
                            @error('nofaktur') <div class="text-danger small">{{ $message }}</div> @enderror
                        </div>
                    @else
                        <x-field name="nofaktur" label="No faktur" maxlength="50" class="text-uppercase" placeholder="Kosongkan untuk dibuat sistem" />
                    @endif
                </div>
                <div class="col-12">@include('periods.closing-warning')</div>
                <div class="col-md-4"><x-field name="tglfaktur" label="Tanggal faktur" type="date" :value="$purchasing?->tglfaktur->toDateString() ?? \App\Models\Branch::today()" :max="\App\Models\Branch::today()" :readonly="$paymentHistory" data-period-date required /></div>
                <div class="col-md-4"><x-select name="kodesupplier" label="Supplier" :options="$suppliers" :value="$purchasing?->kodesupplier" required />
                    @if ($paymentHistory)
                        <div class="form-text mt-n2 mb-3">Punya riwayat pembayaran: tanggal faktur dan supplier tidak bisa diubah.</div>
                    @endif
                </div>
                <div class="col-md-4"><x-select name="jatuhtempo" label="Jatuh tempo" :options="$dueTerms" keyed :value="$purchasing?->jatuhtempo" required /></div>
                <div class="col-md-4"><x-field name="tgljatuhtempo" label="Tanggal jatuh tempo" type="date" :value="$purchasing?->tgljatuhtempo?->toDateString()" readonly tabindex="-1" /></div>
                @if ($purchasing?->tgllunas)
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="tgllunas" class="form-label">Tanggal lunas</label>
                            <input id="tgllunas" type="date" class="form-control" value="{{ $purchasing->tgllunas->toDateString() }}" disabled>
                        </div>
                    </div>
                @endif
                <div class="col-md-4"><x-select name="kodecabang" label="Cabang" :options="$branches" :value="$purchasing?->kodecabang" required /></div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="kodegudang" class="form-label">Gudang</label>
                        <select id="kodegudang" name="kodegudang" @class(['form-select', 'is-invalid' => $errors->has('kodegudang')]) required>
                            <option value="">(pilih)</option>
                            @foreach ($warehouses as $choice)
                                <option value="{{ $choice->kodegudang }}" data-branch="{{ $choice->kodecabang }}" @selected($warehouse === $choice->kodegudang && old('kodecabang', $purchasing?->kodecabang) === $choice->kodecabang)>{{ $choice->namagudang }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback">{{ $errors->first('kodegudang') }}</div>
                    </div>
                </div>
                <div class="col-md-4"><x-select name="noakun" label="Akun hutang" :options="$liabilityAccounts" :value="$purchasing?->noakun" required /></div>
                <div class="col-12"><x-field name="keterangan" label="Keterangan" :value="$purchasing?->keterangan" maxlength="255" class="text-uppercase" /></div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">Barang</h3></div>
            <div class="card-body">
                @error('lines') <div class="text-danger mb-2">{{ $message }}</div> @enderror
                <div class="table-responsive mb-2">
                    <table class="table table-sm table-bordered align-top small mb-0">
                        <thead>
                            <tr>
                                <th class="position-sticky start-0 bg-body z-1">Item</th><th>Qty</th><th>Satuan</th><th>Harga</th><th>Total</th><th>Tgl expired</th><th>Pabrik</th><th>Akun distribusi</th><th>Keterangan</th>
                                @unless ($readonly)
                                    <th><span class="visually-hidden">Hapus</span></th>
                                @endunless
                            </tr>
                        </thead>
                        <tbody id="line-rows">
                            @foreach ($lineRows as $key => $row)
                                @include('purchasings.line-row')
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @unless ($readonly)
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-add>Tambah barang</button>
                @endunless
                <div class="row justify-content-end mt-3">
                    <div class="col-md-4 text-end">
                        <div>Subtotal barang: <strong id="subtotal">0,00</strong></div>
                        <div class="text-start mt-2"><x-field name="potongan" label="Potongan: retur & diskon (akun 5202)" type="number" step="0.01" min="0" class="text-end" :value="$purchasing?->potongan ?? 0" /></div>
                        <div class="fs-5">Nominal faktur: <strong id="nominal">0,00</strong></div>
                    </div>
                </div>
            </div>
        </div>

        </fieldset>

        @unless ($readonly)
            <button type="submit" class="btn btn-primary mb-4">Simpan</button>
        @endunless
        <a href="{{ route('purchasings.index') }}" class="btn btn-outline-secondary mb-4">{{ $readonly ? 'Kembali' : 'Batal' }}</a>
        @if ($purchasing)
            <a href="{{ route('purchasings.attachments.index', $purchasing) }}" class="btn btn-outline-secondary mb-4">Lampiran</a>
            @can('FormJurnal', 'melihat')
                <a href="{{ route('journals.show', ['no' => $purchasing->nofaktur]) }}" class="btn btn-outline-secondary mb-4">Jurnal</a>
            @endcan
        @endif
    </form>

    @if ($purchasing && ! $cancelled && ! $paid && ! $lockedBy)
        @can('FormPembelian', 'menghapus')
            <form action="{{ route('purchasings.destroy', $purchasing) }}" method="post" class="mb-4" onsubmit="return confirm('{{ $periodClosed ? 'PERINGATAN: periode faktur sudah CLOSED, cancel akan mengubah stok dan HPP di bulan tanggal cancel. ' : '' }}Batalkan faktur ini? Jurnal balik dibuat pada tanggal cancel dan hutangnya dihapus.')">
                @csrf
                @method('DELETE')
                <input type="hidden" name="token_edit" value="{{ $lockToken }}">
                @if ($periodClosed)
                    <div class="alert alert-danger" role="alert">
                        <strong>Peringatan:</strong> periode faktur ini sudah CLOSED, jadi cancel dilakukan di bulan lain. Stok dikeluarkan dan HPP berubah di bulan tanggal cancel, bulan faktur tidak diubah. Untuk barang stok, periode bulan faktur tidak bisa dibuka lagi sesudahnya.
                        <div class="form-check mt-2">
                            <input type="checkbox" name="konfirmasi" value="1" id="konfirmasi" @class(['form-check-input', 'is-invalid' => $errors->has('konfirmasi')]) required>
                            <label for="konfirmasi" class="form-check-label">Saya mengerti dan tetap membatalkan faktur ini.</label>
                            <div class="invalid-feedback">{{ $errors->first('konfirmasi') }}</div>
                        </div>
                    </div>
                @endif
                <div class="row">
                    <div class="col-md-4">
                        <x-field name="tglcancel" label="Tanggal cancel" type="date" :value="$periodClosed ? '' : $purchasing->tglfaktur->toDateString()" :min="$periodClosed ? $purchasing->tglfaktur->startOfMonth()->addMonth()->toDateString() : $purchasing->tglfaktur->toDateString()" :max="$periodClosed ? \App\Models\Branch::today() : min(\App\Models\Branch::today(), $purchasing->tglfaktur->endOfMonth()->toDateString())" data-period-date required />
                        @if ($periodClosed)
                            <div class="form-text mt-n2 mb-3">{{ $openPeriods ? 'Isi tanggal di periode yang masih OPEN: '.implode(', ', $openPeriods).'.' : 'Isi tanggal di bulan sesudah bulan faktur.' }}</div>
                        @else
                            <div class="form-text mt-n2 mb-3">Harus di bulan yang sama dengan faktur.</div>
                        @endif
                    </div>
                    <div class="col-md-8"><x-field name="keterangancancel" label="Keterangan cancel (opsional)" maxlength="255" class="text-uppercase" /></div>
                </div>
                @include('periods.closing-warning')
                <button type="submit" class="btn btn-outline-danger">Batalkan faktur</button>
            </form>
        @endcan
    @endif

    {{-- Di luar form faktur, supaya Enter di kotak cari tidak menyimpan faktur. --}}
    <dialog id="picker" class="border-0 rounded shadow p-0" style="width: min(36rem, 95vw)" aria-labelledby="picker-title">
        <div class="d-flex justify-content-between align-items-center border-bottom p-3">
            <strong id="picker-title"></strong>
            <button type="button" class="btn-close" aria-label="Tutup" data-close></button>
        </div>
        <div class="p-3">
            <input type="search" class="form-control mb-2" placeholder="Ketik untuk mencari" aria-label="Cari pilihan" autocomplete="off">
            <div class="list-group overflow-auto" style="max-height: 50vh"></div>
            <div class="form-text" data-more></div>
        </div>
    </dialog>

    <template id="line-template">@include('purchasings.line-row', ['key' => '__KEY__', 'row' => []])</template>
@endsection

@push('js')
    <script>
        (() => {
            const form = document.getElementById('purchasing-form');
            const items = @json($itemChoices);
            const rows = document.getElementById('line-rows');
            const branch = form.elements.kodecabang;
            const warehouse = form.elements.kodegudang;
            const money = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            let nextKey = Date.now();

            const filterWarehouses = () => {
                for (const option of warehouse.options) {
                    const hidden = option.value !== '' && option.dataset.branch !== branch.value;
                    option.hidden = option.disabled = hidden;
                    if (hidden && option.selected) {
                        warehouse.value = '';
                    }
                }
            };

            const supplierTerms = @json($supplierTerms);
            const term = form.elements.jatuhtempo;

            // Hanya pratinjau; tanggal yang disimpan dihitung di server. Dihitung dalam UTC supaya tanggal tidak bergeser.
            const showDueDate = () => {
                const date = new Date(`${form.elements.tglfaktur.value}T00:00:00Z`);
                date.setUTCDate(date.getUTCDate() + Number(term.value));
                form.elements.tgljatuhtempo.value = term.value === '' || Number.isNaN(date.getTime()) ? '' : date.toISOString().slice(0, 10);
            };
            const useSupplierTerm = () => {
                term.value = supplierTerms[form.elements.kodesupplier.value] ?? '';
                showDueDate();
            };

            form.elements.kodesupplier.addEventListener('change', useSupplierTerm);
            term.addEventListener('change', showDueDate);
            form.elements.tglfaktur.addEventListener('input', showDueDate);

            // Hanya pratinjau; total yang disimpan dihitung di server.
            const recalculate = () => {
                let nominal = 0;
                for (const row of rows.querySelectorAll('[data-row]')) {
                    const total = Math.round(row.querySelector('[data-qty]').value * row.querySelector('[data-price]').value * 100) / 100;
                    row.querySelector('[data-total]').value = money.format(total);
                    nominal += total;
                }
                document.getElementById('subtotal').textContent = money.format(nominal);
                document.getElementById('nominal').textContent = money.format(nominal - form.elements.potongan.value);
            };

            form.elements.potongan.addEventListener('input', recalculate);

            branch.addEventListener('change', filterWarehouses);
            rows.addEventListener('input', recalculate);
            rows.addEventListener('change', (event) => {
                if (! event.target.matches('[data-item]')) {
                    return;
                }
                const row = event.target.closest('[data-row]');
                const item = items[event.target.value];
                const unit = row.querySelector('[data-unit]');
                unit.replaceChildren(...(item?.units ?? []).map((name) => new Option(name, name)));
                row.querySelector('[data-expired]').required = Boolean(item?.stockable);
                // Usulan akun distribusi: akun persediaan item.
                if (item?.account) {
                    row.querySelector('[data-account]').value = item.account;
                }
            });
            form.addEventListener('click', (event) => {
                if (event.target.closest('[data-add]')) {
                    rows.insertAdjacentHTML('beforeend', document.getElementById('line-template').innerHTML.replaceAll('__KEY__', nextKey++));
                }
                event.target.closest('[data-remove]')?.closest('[data-row]').remove();
                recalculate();
            });

            // Pilihan item, pabrik, dan akun dicari lewat dialog; nilainya tetap disimpan di select baris.
            // shortcut: semua item dikirim ke halaman; kalau sudah puluhan ribu, ganti dengan pencarian di server.
            const picker = document.getElementById('picker');
            const query = picker.querySelector('input');
            const list = picker.querySelector('.list-group');
            const LIMIT = 50;
            let target;
            let choices = [];

            const choose = (choice) => {
                if (! [...target.options].some((option) => option.value === choice.value)) {
                    target.add(new Option(choice.label, choice.value));
                }
                target.value = choice.value;
                picker.close();
                target.dispatchEvent(new Event('change', { bubbles: true }));
                target.closest('td').querySelector('[data-pick]').focus();
            };

            const show = () => {
                const words = query.value.toLowerCase().split(' ').filter(Boolean);
                const found = choices.filter((choice) => words.every((word) => choice.text.includes(word)));
                list.replaceChildren(...found.slice(0, LIMIT).map((choice) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'list-group-item list-group-item-action';
                    button.textContent = choice.note ? `${choice.label} (${choice.note})` : choice.label;
                    button.addEventListener('click', () => choose(choice));
                    return button;
                }));
                picker.querySelector('[data-more]').textContent = found.length === 0 ? 'Tidak ditemukan.'
                    : found.length > LIMIT ? `Menampilkan ${LIMIT} dari ${found.length}. Ketik untuk mempersempit.` : '';
            };

            const open = (select) => {
                target = select;
                choices = (select.matches('[data-item]')
                    ? Object.entries(items).map(([code, item]) => ({ value: code, label: item.name, note: code })).sort((a, b) => a.label.localeCompare(b.label))
                    : [...select.options].map((option) => ({ value: option.value, label: option.textContent.trim() }))
                ).map((choice) => ({ ...choice, text: `${choice.label} ${choice.note ?? ''}`.toLowerCase() }));
                picker.querySelector('#picker-title').textContent = select.getAttribute('aria-label');
                query.value = '';
                show();
                picker.showModal();
                query.focus();
            };

            rows.addEventListener('click', (event) => {
                const button = event.target.closest('[data-pick]');
                if (button) {
                    open(button.parentElement.querySelector('select'));
                }
            });
            query.addEventListener('input', show);
            query.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    list.querySelector('button')?.click();
                }
            });
            picker.querySelector('[data-close]').addEventListener('click', () => picker.close());

            filterWarehouses();
            recalculate();
            @unless ($readonly)
                // Nilai tersimpan atau isian sebelumnya tidak ditimpa.
                term.value === '' ? useSupplierTerm() : showDueDate();
            @endunless
        })();
    </script>
@endpush
