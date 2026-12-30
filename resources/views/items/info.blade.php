<dl class="row mb-0">
    <dt class="col-sm-4">Kode item</dt><dd class="col-sm-8">{{ $item->kodeitem }}</dd>
    <dt class="col-sm-4">Nama item</dt><dd class="col-sm-8">{{ $item->namaitem }}</dd>
    <dt class="col-sm-4">Tipe</dt><dd class="col-sm-8">{{ $type }}</dd>
    <dt class="col-sm-4">Kategori</dt><dd class="col-sm-8">{{ $category }}</dd>
    <dt class="col-sm-4">Jenis</dt><dd class="col-sm-8">{{ $kind }}</dd>
    <dt class="col-sm-4">Akun persediaan</dt><dd class="col-sm-8">{{ $account }}</dd>
    <dt class="col-sm-4">Status</dt><dd class="col-sm-8">{{ $item->discontinue ? 'Discontinue '.$item->tgldiscontinue?->format('d-m-Y') : 'Aktif' }}</dd>
    <dt class="col-sm-4">Satuan</dt>
    <dd class="col-sm-8">{{ $units->map(fn ($unit) => $unit->satuan.($unit->utama ? ' (utama)' : ''))->implode(', ') ?: '-' }}</dd>
    <dt class="col-sm-4">Konversi</dt>
    <dd class="col-sm-8">
        @forelse ($conversions as $conversion)
            <div>{{ (float) $conversion->qtyasal }} {{ $conversion->satuanasal }} = {{ (float) $conversion->qtytujuan }} {{ $conversion->satuantujuan }}</div>
        @empty
            -
        @endforelse
    </dd>
</dl>
