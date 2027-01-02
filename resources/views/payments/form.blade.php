@php
    $cancelled = (bool) $payment?->cancel;
    $money = fn ($value): string => number_format((float) $value, 2, ',', '.');
    // Isian yang ditolak server ditampilkan lagi; tanpa itu, baris yang tersimpan. Kunci = kunci baris.
    $submitted = old('lines') !== null ? collect((array) old('lines'))->filter(fn ($line): bool => isset($line['nofaktur'])) : null;
    $stored = $own->mapWithKeys(fn ($line): array => ["L{$line->rid}" => ['nominal' => $line->nominalfaktur, 'tglpelunasan' => substr((string) $line->tglpelunasanfaktur, 0, 10)]]);
    $chosen = $readonly ? $stored : ($submitted ?? $stored);
    $supplier = (string) old('kodesupplier', $payment?->kodesupplier);
@endphp
@extends('layouts.app', ['title' => $readonly ? 'Lihat pembayaran' : ($payment ? 'Ubah pembayaran' : 'Tambah pembayaran')])

@section('body')
    @if ($lockedBy)
        <div class="alert alert-danger" role="alert">{{ $lockedBy }}</div>
    @elseif ($lockToken)
        @include('partials.edit-lock', ['lockUrl' => route('payments.lock', $payment)])
    @endif

    @if ($hasCancelledLines && ! $cancelled)
        <div class="alert alert-info" role="alert">Ada potongan faktur yang sudah dibatalkan, jadi isian pembayaran ini tidak bisa diubah lagi (riwayat jurnalnya dipertahankan). Pakai <strong>Batalkan potongan</strong> dan <strong>Potong sisa</strong> di bawah.</div>
    @endif
    @if ($cancelled)
        <div class="alert alert-warning" role="alert">Pembayaran ini sudah dibatalkan{{ $payment->tglcancel ? ' pada '.$payment->tglcancel->format('d-m-Y') : '' }}.{{ $payment->keterangancancel ? ' Keterangan: '.$payment->keterangancancel : '' }}</div>
    @endif

    @if ($periodClosed && ! $cancelled)
        <div class="alert alert-warning" role="alert">Periode pembayaran ini sudah CLOSED, jadi tidak bisa diubah.{{ $leftover > 0 ? ' Sisanya masih bisa dipotongkan ke faktur lain di bawah.' : '' }}</div>
    @endif

    @if ($writtenOff && ! $cancelled)
        <div class="alert alert-warning" role="alert">Sisa {{ $money($payment->nominalkerugian) }} sudah dicatat sebagai kerugian pada {{ $payment->tglkerugian?->format('d-m-Y') }}. Pembayaran ini tidak bisa diubah; kalau salah, batalkan lalu input ulang.</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ $payment ? route('payments.update', $payment) : route('payments.store') }}" method="post" data-invoice-form>
        @csrf
        @if ($payment)
            @method('PUT')
            <input type="hidden" name="token_edit" value="{{ $lockToken }}">
        @endif

        <fieldset @disabled($readonly)>

        @unless ($readonly)
            @include('periods.closing-warning')
        @endunless

        <div class="card mb-4">
            <div class="card-body row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="nopembayaran" class="form-label">No pembayaran</label>
                        <input id="nopembayaran" class="form-control" value="{{ $payment?->nopembayaran }}" placeholder="Dibuat sistem" disabled>
                    </div>
                </div>
                <div class="col-md-4"><x-field name="tglpembayaran" label="Tanggal pembayaran" type="date" :value="$payment?->tglpembayaran->toDateString() ?? \App\Models\Branch::today()" :max="\App\Models\Branch::today()" :readonly="(bool) $payment" data-period-date required /></div>
                <div class="col-md-4">
                    @if ($payment)
                        <div class="mb-3">
                            <label for="bank" class="form-label">Bank / kas</label>
                            <input id="bank" class="form-control" value="{{ $banks[$payment->registryidbank] ?? $payment->registryidbank }}" readonly>
                            <input type="hidden" name="registryidbank" value="{{ $payment->registryidbank }}">
                        </div>
                    @else
                        <x-select name="registryidbank" label="Bank / kas" :options="$banks" required />
                    @endif
                </div>
                <div class="col-md-4">
                    @if ($payment)
                        <div class="mb-3">
                            <label for="supplier" class="form-label">Supplier</label>
                            <input id="supplier" class="form-control" value="{{ $suppliers[$payment->kodesupplier] ?? $payment->kodesupplier }}" readonly>
                            <input type="hidden" name="kodesupplier" value="{{ $payment->kodesupplier }}">
                        </div>
                    @else
                        <div class="mb-3">
                            <label for="kodesupplier" class="form-label">Supplier</label>
                            <select id="kodesupplier" name="kodesupplier" @class(['form-select', 'is-invalid' => $errors->has('kodesupplier')]) data-supplier-select required>
                                <option value="">(pilih)</option>
                                {{-- Hanya supplier yang punya faktur belum lunas; yang discontinue tetap boleh dibayar. --}}
                                @foreach ($suppliers->only($rows->pluck('invoice.kodesupplier')->unique()->all()) as $code => $name)
                                    <option value="{{ $code }}" @selected($supplier === (string) $code)>{{ $name }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback">{{ $errors->first('kodesupplier') }}</div>
                        </div>
                    @endif
                </div>
                <div class="col-md-4"><x-field name="nominalpembayaran" label="Nominal dibayar" type="number" step="0.01" min="0.01" class="text-end" :value="$payment?->nominalpembayaran" :readonly="(bool) $payment" required /></div>
                <div class="col-12 form-text mt-n2 mb-2">Satu pembayaran untuk satu supplier. Sesudah disimpan, tanggal, bank/kas, supplier, dan nominal tidak bisa diubah. Kelebihan dari total faktur masuk akun 1203 (kelebihan bayar supplier).</div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">Faktur yang dipotong</h3></div>
            <div class="card-body">
                @unless ($readonly)
                    <div class="row g-2 mb-2">
                        <div class="col-md-4"><input type="search" class="form-control form-control-sm" placeholder="Cari no faktur" aria-label="Cari no faktur" data-filter-number></div>
                    </div>
                @endunless
                @include('payments.invoice-table', ['rows' => $rows, 'editable' => ! $readonly])
                <div class="text-end mt-3">
                    <div>Total dipotong: <strong data-total>{{ $money($own->sum('nominalfaktur')) }}</strong></div>
                    @if ($writtenOff)
                        <div>Kerugian: <strong>{{ $money($payment->nominalkerugian) }}</strong></div>
                    @endif
                    <div class="fs-5">Sisa pembayaran: <strong data-leftover>{{ $money($leftover) }}</strong></div>
                </div>
            </div>
        </div>

        </fieldset>

        @unless ($readonly)
            <button type="submit" class="btn btn-primary mb-4">Simpan</button>
        @endunless
        <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary mb-4">{{ $readonly ? 'Kembali' : 'Batal' }}</a>
        @if ($payment)
            <a href="{{ route('payments.attachments.index', $payment) }}" class="btn btn-outline-secondary mb-4">Lampiran</a>
            @can('FormJurnal', 'melihat')
                <a href="{{ route('journals.show', ['no' => $payment->nopembayaran]) }}" class="btn btn-outline-secondary mb-4">Jurnal</a>
            @endcan
        @endif
    </form>

    @if ($canSettle && $readonly)
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">Potong sisa {{ $money($leftover) }} ke faktur lain</h3></div>
            <div class="card-body">
                <form action="{{ route('payments.allocate', $payment) }}" method="post" data-invoice-form data-budget="{{ $leftover }}" data-default-date="{{ \App\Models\Branch::today() }}">
                    @csrf
                    <input type="hidden" name="token_edit" value="{{ $lockToken }}">
                    @include('periods.closing-warning')
                    @include('payments.invoice-table', ['rows' => $candidates, 'editable' => true, 'chosen' => $submitted ?? collect()])
                    <div class="text-end mt-3 mb-2">Total dipotong: <strong data-total>0,00</strong></div>
                    <button type="submit" class="btn btn-primary">Potongkan</button>
                </form>
            </div>
        </div>
    @endif

    @if ($canSettle)
        <form action="{{ route('payments.writeoff', $payment) }}" method="post" class="card mb-4" onsubmit="return confirm('Sisa {{ $money($leftover) }} akan dicatat sebagai kerugian (akun 7203) dan pembayaran ini tidak bisa diubah lagi. Lanjutkan?')">
            @csrf
            <input type="hidden" name="token_edit" value="{{ $lockToken }}">
            <div class="card-header"><h3 class="card-title">Anggap sisa {{ $money($leftover) }} sebagai kerugian</h3></div>
            <div class="card-body">
                @include('periods.closing-warning')
                <div class="row">
                    <div class="col-md-4"><x-field name="tglkerugian" label="Tanggal kerugian" type="date" :value="\App\Models\Branch::today()" :min="$payment->tglpembayaran->toDateString()" :max="\App\Models\Branch::today()" data-period-date required /></div>
                </div>
                <button type="submit" class="btn btn-outline-danger">Catat kerugian</button>
            </div>
        </form>
    @endif

    @if ($cancellableLines->isNotEmpty())
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">Batalkan potongan per faktur</h3></div>
            <div class="card-body table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr><th>No faktur</th><th>Tgl pelunasan</th><th class="text-end">Nominal</th><th>Batalkan</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($cancellableLines as $line)
                            <tr>
                                <td>{{ $line->nofaktur }}</td>
                                <td>{{ \Carbon\CarbonImmutable::parse($line->settled)->format('d-m-Y') }}</td>
                                <td class="text-end">{{ $money($line->amount) }}</td>
                                <td>
                                    <form action="{{ route('payments.lines.destroy', [$payment, $line->rid]) }}" method="post" onsubmit="return confirm('{{ $line->closed ? 'PERINGATAN: periode pelunasan sudah CLOSED, jurnal balik masuk ke bulan tanggal batal. ' : '' }}Batalkan potongan faktur ini? Hutangnya muncul lagi dan uangnya kembali jadi sisa pembayaran.')">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="token_edit" value="{{ $lockToken }}">
                                        @include('periods.closing-warning')
                                        <div class="d-flex flex-wrap gap-2 align-items-center">
                                            <input type="date" name="tglbatal" class="form-control form-control-sm w-auto" aria-label="Tanggal batal {{ $line->nofaktur }}" value="{{ $line->closed ? '' : $line->settled }}" min="{{ $line->settled }}" max="{{ $line->latest }}" data-period-date required>
                                            <input type="text" name="keteranganbatal" class="form-control form-control-sm w-auto text-uppercase" maxlength="255" placeholder="Keterangan (opsional)" aria-label="Keterangan batal {{ $line->nofaktur }}">
                                            @if ($line->closed)
                                                <label class="form-check-label"><input type="checkbox" name="konfirmasi_batal" value="1" class="form-check-input" required> Periode sudah CLOSED, tetap batalkan</label>
                                            @endif
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Batalkan potongan</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($payment && ! $cancelled && ! $lockedBy)
        @can('FormPembayaran', 'menghapus')
            <form action="{{ route('payments.destroy', $payment) }}" method="post" class="mb-4" onsubmit="return confirm('{{ $periodClosed ? 'PERINGATAN: periode pembayaran sudah CLOSED, jurnal balik masuk ke bulan tanggal cancel. ' : '' }}Batalkan pembayaran ini? Semua jurnalnya dibalik pada tanggal cancel dan hutangnya muncul lagi.')">
                @csrf
                @method('DELETE')
                <input type="hidden" name="token_edit" value="{{ $lockToken }}">
                @if ($periodClosed)
                    <div class="alert alert-danger" role="alert">
                        <strong>Peringatan:</strong> periode pembayaran ini sudah CLOSED, jadi cancel dilakukan di bulan lain. Jurnal balik masuk ke bulan tanggal cancel.
                        <div class="form-check mt-2">
                            <input type="checkbox" name="konfirmasi" value="1" id="konfirmasi" class="form-check-input" required>
                            <label for="konfirmasi" class="form-check-label">Saya mengerti dan tetap membatalkan pembayaran ini.</label>
                        </div>
                    </div>
                @endif
                @include('periods.closing-warning')
                <div class="row">
                    <div class="col-md-4">
                        <x-field name="tglcancel" label="Tanggal cancel" type="date" :value="$periodClosed ? '' : $payment->lastActivityDate()" :min="$periodClosed ? max($payment->lastActivityDate(), $payment->tglpembayaran->startOfMonth()->addMonth()->toDateString()) : $payment->lastActivityDate()" :max="$periodClosed ? \App\Models\Branch::today() : min(\App\Models\Branch::today(), $payment->tglpembayaran->endOfMonth()->toDateString())" data-period-date required />
                        <div class="form-text mt-n2 mb-3">
                            @if (! $periodClosed)
                                Harus di bulan yang sama dengan pembayaran, paling lambat hari ini.
                            @else
                                {{ $openPeriods ? 'Isi tanggal di periode yang masih OPEN: '.implode(', ', $openPeriods).'.' : 'Isi tanggal di bulan sesudah bulan pembayaran, paling lambat hari ini.' }}
                            @endif
                        </div>
                    </div>
                    <div class="col-md-8"><x-field name="keterangancancel" label="Keterangan cancel (opsional)" maxlength="255" class="text-uppercase" /></div>
                </div>
                <button type="submit" class="btn btn-outline-danger">Batalkan pembayaran</button>
            </form>
        @endcan
    @endif
@endsection

@push('js')
    <script>
        (() => {
            const money = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            // Hanya pratinjau; server menghitung ulang semuanya.
            for (const form of document.querySelectorAll('[data-invoice-form]')) {
                if (! form.querySelector('[data-pick]')) {
                    continue;
                }
                const rows = [...form.querySelectorAll('[data-row]')];
                const paid = form.elements.nominalpembayaran;
                const date = form.elements.tglpembayaran;
                const supplier = form.querySelector('[data-supplier-select]');
                const search = form.querySelector('[data-filter-number]');
                const defaultDate = () => date?.value ?? form.dataset.defaultDate;
                const sum = () => Math.round(rows.reduce((total, row) => total + Number(row.querySelector('[data-amount]').value), 0) * 100) / 100;
                // Nominal yang sudah tersimpan tidak mengikuti total lagi.
                let manual = paid !== undefined && (paid.readOnly || (paid.value !== '' && Number(paid.value) !== sum()));
                let previousDate = defaultDate();

                const recalculate = () => {
                    const total = sum();
                    form.querySelector('[data-total]').textContent = money.format(total);
                    if (paid) {
                        if (! manual) {
                            paid.value = total > 0 ? total.toFixed(2) : '';
                        }
                        form.querySelector('[data-leftover]').textContent = money.format(Number(paid.value) - total);
                    }
                };

                // Faktur supplier lain disembunyikan dan dikeluarkan dari pembayaran.
                const filter = () => {
                    for (const row of rows) {
                        const pick = row.querySelector('[data-pick]');
                        const other = supplier !== null && row.dataset.supplier !== supplier.value;
                        if (other && pick.checked) {
                            pick.checked = false;
                            for (const input of row.querySelectorAll('[data-amount], [data-settle]')) {
                                input.value = '';
                                input.disabled = true;
                            }
                        }
                        row.hidden = other || (! pick.checked && ! row.dataset.number.includes((search?.value ?? '').toLowerCase()));
                    }
                };

                form.addEventListener('change', (event) => {
                    if (event.target.matches('[data-pick]')) {
                        const row = event.target.closest('[data-row]');
                        const amount = row.querySelector('[data-amount]');
                        const settle = row.querySelector('[data-settle]');
                        const on = event.target.checked;
                        const available = Number(amount.dataset.available);
                        const budget = form.dataset.budget ? Math.round((form.dataset.budget - sum()) * 100) / 100 : available;
                        amount.disabled = settle.disabled = ! on;
                        amount.value = on && budget > 0 ? Math.min(available, budget) : '';
                        settle.value = on ? defaultDate() : '';
                    } else if (event.target === date) {
                        for (const input of form.querySelectorAll('[data-settle]:enabled')) {
                            if (input.value === previousDate) {
                                input.value = date.value;
                            }
                        }
                        previousDate = date.value;
                    } else if (event.target === paid) {
                        manual = paid.value !== '';
                    }
                    if (event.target === supplier) {
                        filter();
                    }
                    recalculate();
                });
                form.addEventListener('input', (event) => {
                    // Jangan diisi otomatis selagi diketik; kalau ditinggalkan kosong, event change mengisinya lagi.
                    if (event.target === paid) {
                        manual = true;
                    }
                    recalculate();
                });
                search?.addEventListener('input', filter);
                // Enter di kotak cari tidak boleh menyimpan.
                search?.addEventListener('keydown', (event) => event.key === 'Enter' && event.preventDefault());
                filter();
                recalculate();
            }
        })();
    </script>
@endpush
