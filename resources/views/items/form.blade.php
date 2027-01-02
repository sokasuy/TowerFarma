@php
    $readonly = $item && ! auth()->user()->can('FormMasterItem', 'memperbaharui');
    $submitted = old('_token') !== null;
    $unitRows = $submitted ? (array) old('units', []) : $unitRows;
    $conversionRows = $submitted ? (array) old('conversions', []) : $conversionRows;
    $defaultKey = (string) ($submitted ? old('utama') : $defaultKey);
    $stockable = (bool) old('stockable', $item?->stockable ?? true);
    $discontinue = (bool) old('discontinue', $item?->discontinue);
    $today = \App\Models\Branch::today();
    $discontinuedOn = ($item?->discontinue ? $item->tgldiscontinue?->toDateString() : null) ?? $today;
@endphp
@extends('layouts.app', ['title' => $readonly ? 'Lihat item' : ($item ? 'Ubah item' : 'Tambah item')])

@section('body')
    @if ($errors->any())
        <div class="alert alert-danger">Ada isian yang belum benar. Periksa kolom bertanda merah.</div>
    @endif

    @if ($discontinuedAccount)
        <div class="alert alert-warning" role="alert">
            Akun persediaan item ini, <strong>{{ $discontinuedAccount->noakun }} - {{ $discontinuedAccount->namaakun }}</strong>,
            sudah discontinue {{ $discontinuedAccount->tgldiscontinue ? 'sejak '.$discontinuedAccount->tgldiscontinue->format('d-m-Y') : '(tanggalnya tidak tercatat)' }}.
        </div>
    @endif

    <form action="{{ $item ? route('items.update', $item) : route('items.store') }}" method="post" id="item-form">
        @csrf
        @if ($item)
            @method('PUT')
        @endif

        <fieldset @disabled($readonly)>

        <div class="card mb-4">
            <div class="card-body row">
                <div class="col-md-4">
                    @if ($item)
                        <div class="mb-3">
                            <label for="kodeitem" class="form-label">Kode item</label>
                            <input id="kodeitem" class="form-control" value="{{ $item->kodeitem }}" disabled>
                        </div>
                    @else
                        <x-field name="kodeitem" label="Kode item" maxlength="255" class="text-uppercase" placeholder="Otomatis dari nama, boleh diubah" />
                        <div id="code-warning" class="alert alert-warning py-2 d-none" role="alert">
                            Kode <strong data-code></strong> sudah dipakai
                            <a href="#" class="alert-link" data-bs-toggle="modal" data-bs-target="#item-info"></a>.
                            Ubah kode item.
                        </div>
                    @endif
                </div>
                <div class="col-md-8"><x-field name="namaitem" label="Nama item" :value="$item?->namaitem" maxlength="255" class="text-uppercase" required /></div>
                <div class="col-md-4"><x-select name="kodetipe" label="Tipe item" :options="$types" :value="$item?->kodetipe" required /></div>
                <div class="col-md-4"><x-select name="kodekategori" label="Kategori item" :options="$categories" :value="$item?->kodekategori" required /></div>
                <div class="col-md-4"><x-select name="kodejenis" label="Jenis item" :options="$kinds" :value="$item?->kodejenis" required /></div>
                <div class="col-md-4"><x-select name="noakunpersediaan" label="Akun persediaan" :options="$accounts" :value="$item?->noakunpersediaan" /></div>
                <div class="col-md-4">
                    <div class="form-check mb-3 mt-md-4">
                        <input type="hidden" name="stockable" value="0">
                        <input class="form-check-input" type="checkbox" name="stockable" id="stockable" value="1" @checked($stockable)>
                        <label class="form-check-label" for="stockable">Stockable (dicatat stoknya)</label>
                        @error('stockable') <div class="text-danger small">{{ $message }}</div> @enderror
                        @if ($hasStock && $item->stockable)
                            <div class="form-text">Stok masih ada, jadi tidak bisa dijadikan non-stockable.</div>
                        @endif
                    </div>
                    <div class="form-check mb-3">
                        <input type="hidden" name="discontinue" value="0">
                        <input class="form-check-input" type="checkbox" name="discontinue" id="discontinue" value="1" @checked($discontinue)>
                        <label class="form-check-label" for="discontinue">Discontinue</label>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="tgldiscontinue" class="form-label">Tanggal discontinue</label>
                        <input id="tgldiscontinue" type="date" class="form-control" value="{{ $discontinue ? $discontinuedOn : '' }}" data-date="{{ $discontinuedOn }}" disabled>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">Satuan</h3></div>
            <div class="card-body">
                @error('units') <div class="text-danger mb-2">{{ $message }}</div> @enderror
                @error('utama') <div class="text-danger mb-2">{{ $message }}</div> @enderror
                @if ($lockedUnit !== null)
                    <p class="form-text mt-0">Satuan utama {{ $lockedUnit }} terkunci karena item ini sudah punya transaksi. Satuan lain yang sudah dipakai transaksi juga tidak bisa diganti atau dihapus. Angka konversi masih bisa diubah dan hanya berlaku untuk transaksi berikutnya.</p>
                @endif
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Satuan</th>
                                <th class="text-center">Utama</th>
                                @unless ($readonly) <th class="text-center">Aksi</th> @endunless
                            </tr>
                        </thead>
                        <tbody id="unit-rows">
                            @foreach ($unitRows as $key => $row)
                                @include('items.unit-row')
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @unless ($readonly)
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-add="unit">Tambah satuan</button>
                @endunless
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">Konversi satuan</h3></div>
            <div class="card-body">
                <p class="form-text mt-0">Cukup isi satu arah, misalnya 1 BOX = 96 BOTOL. Kebalikannya dibuat dan disimpan otomatis (4 desimal).</p>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Qty asal</th>
                                <th>Satuan asal</th>
                                <th></th>
                                <th>Qty tujuan</th>
                                <th>Satuan tujuan</th>
                                <th>Kebalikan (otomatis)</th>
                                @unless ($readonly) <th class="text-center">Aksi</th> @endunless
                            </tr>
                        </thead>
                        <tbody id="conversion-rows">
                            @foreach ($conversionRows as $key => $row)
                                @include('items.conversion-row')
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @unless ($readonly)
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-add="conversion">Tambah konversi</button>
                @endunless
            </div>
        </div>

        </fieldset>

        @if ($expiries !== null)
            <div class="card mb-4">
                <div class="card-header"><h3 class="card-title">Tanggal expired</h3></div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead><tr><th class="ps-3">Tgl expired</th><th>No faktur</th></tr></thead>
                        <tbody>
                            @forelse ($expiries as $expiry)
                                <tr><td class="ps-3">{{ \Carbon\CarbonImmutable::parse($expiry->tglexpired)->format('d-m-Y') }}</td><td>{{ $expiry->nofaktur }}</td></tr>
                            @empty
                                <tr><td colspan="2" class="ps-3 text-body-secondary">Belum ada data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @unless ($readonly)
            <button type="submit" class="btn btn-primary mb-4">Simpan</button>
        @endunless
        <a href="{{ route('items.index') }}" class="btn btn-outline-secondary mb-4">{{ $readonly ? 'Kembali' : 'Batal' }}</a>
        @if ($item)
            <a href="{{ route('items.attachments.index', $item) }}" class="btn btn-outline-secondary mb-4">Lampiran</a>
        @endif
    </form>

    @unless ($item)
        <div class="modal fade" id="item-info" tabindex="-1" aria-labelledby="item-info-title" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="item-info-title">Informasi item</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body"></div>
                </div>
            </div>
        </div>
    @endunless

    <template id="unit-template">@include('items.unit-row', ['key' => '__KEY__', 'row' => []])</template>
    <template id="conversion-template">@include('items.conversion-row', ['key' => '__KEY__', 'row' => []])</template>
@endsection

@push('js')
    <script>
        (() => {
            const form = document.getElementById('item-form');
            const discontinue = form.querySelector('#discontinue');
            const date = form.querySelector('#tgldiscontinue');
            // Kunci baris baru tidak boleh menimpa kunci lama.
            let nextKey = Date.now();

            // Hanya pratinjau; tanggal yang disimpan dihitung di server.
            discontinue.addEventListener('change', () => date.value = discontinue.checked ? date.dataset.date : '');

            // Pratinjau kebalikan; yang disimpan dihitung di server.
            form.addEventListener('input', (event) => {
                const row = event.target.closest('#conversion-rows [data-row]');
                if (! row) {
                    return;
                }
                const field = (name) => row.querySelector(`[name$="[${name}]"]`).value;
                const [from, to] = [Number(field('qtyasal')), Number(field('qtytujuan'))];
                const [unit, target] = [field('satuanasal'), field('satuantujuan')];
                row.querySelector('[data-reverse]').textContent = from > 0 && to > 0 && unit && target
                    ? `1 ${target} = ${(from / to).toLocaleString('id-ID', { maximumFractionDigits: 4 })} ${unit}`
                    : '-';
            });

            form.addEventListener('click', (event) => {
                const add = event.target.closest('[data-add]');
                if (add) {
                    const html = document.getElementById(`${add.dataset.add}-template`).innerHTML.replaceAll('__KEY__', nextKey++);
                    document.getElementById(`${add.dataset.add}-rows`).insertAdjacentHTML('beforeend', html);
                }
                event.target.closest('[data-remove]')?.closest('[data-row]').remove();
            });
        })();

        (() => {
            const warning = document.getElementById('code-warning');
            if (! warning) {
                return;
            }

            const form = document.getElementById('item-form');
            const name = form.elements.namaitem;
            const code = form.elements.kodeitem;
            const link = warning.querySelector('a');
            const body = document.querySelector('#item-info .modal-body');
            const getJson = { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } };
            // Kode yang diketik user tidak ditimpa. Sesudah gagal simpan, dibandingkan dulu dengan usulan server.
            let manual = code.value !== '';
            let latest = 0;

            const check = async (first = false) => {
                const request = ++latest;
                const query = new URLSearchParams({ namaitem: name.value, kodeitem: manual || first ? code.value : '' });
                const response = await fetch(`{{ route('items.code.create') }}?${query}`, getJson);
                if (! response.ok || request !== latest) {
                    return;
                }
                const result = await response.json();
                if (first) {
                    manual = code.value !== '' && code.value.toUpperCase() !== result.generated;
                } else if (! manual) {
                    code.value = result.generated;
                }
                warning.classList.toggle('d-none', ! result.duplicate);
                if (result.duplicate) {
                    warning.querySelector('[data-code]').textContent = result.code;
                    link.textContent = result.duplicate.name;
                    link.href = result.duplicate.url;
                }
            };

            name.addEventListener('change', () => check());
            code.addEventListener('change', () => {
                manual = code.value.trim() !== '';
                check();
            });
            // Kode otomatis selalu dibuat ulang di server, supaya tidak memakai usulan yang sudah basi.
            form.addEventListener('submit', () => {
                if (! manual) {
                    code.value = '';
                }
            });

            link.addEventListener('click', async () => {
                body.textContent = 'Memuat...';
                const response = await fetch(link.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (response.ok) {
                    body.innerHTML = await response.text();
                } else {
                    body.textContent = 'Informasi item tidak bisa dimuat.';
                }
            });

            if (name.value !== '') {
                check(true);
            }
        })();
    </script>
@endpush
