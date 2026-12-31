<dl class="row mb-0">
    <dt class="col-sm-4">Kode item</dt><dd class="col-sm-8">{{ $item->kodeitem }}</dd>
    <dt class="col-sm-4">Nama item</dt><dd class="col-sm-8">{{ $item->namaitem }}</dd>
    <dt class="col-sm-4">Tipe</dt><dd class="col-sm-8">{{ $type }}</dd>
    <dt class="col-sm-4">Kategori</dt><dd class="col-sm-8">{{ $category }}</dd>
    <dt class="col-sm-4">Jenis</dt><dd class="col-sm-8">{{ $kind }}</dd>
    <dt class="col-sm-4">Akun persediaan</dt><dd class="col-sm-8">{{ $account }}</dd>
    <dt class="col-sm-4">Status</dt><dd class="col-sm-8">{{ $item->discontinue ? 'Discontinue '.$item->tgldiscontinue?->format('d-m-Y') : 'Aktif' }}</dd>
</dl>

<table class="table table-bordered table-sm mt-3">
    <thead class="table-light"><tr><th>Satuan</th><th class="text-center">Utama</th></tr></thead>
    <tbody>
        @forelse ($units as $unit)
            <tr><td>{{ $unit->satuan }}</td><td class="text-center">{{ $unit->utama ? 'Ya' : '' }}</td></tr>
        @empty
            <tr><td colspan="2" class="text-center">-</td></tr>
        @endforelse
    </tbody>
</table>

<table class="table table-bordered table-sm mb-0">
    <thead class="table-light"><tr><th>Konversi satuan</th><th>Sama dengan</th></tr></thead>
    <tbody>
        @forelse ($conversions as $conversion)
            <tr><td>{{ (float) $conversion->qtyasal }} {{ $conversion->satuanasal }}</td><td>{{ (float) $conversion->qtytujuan }} {{ $conversion->satuantujuan }}</td></tr>
        @empty
            <tr><td colspan="2" class="text-center">-</td></tr>
        @endforelse
    </tbody>
</table>
