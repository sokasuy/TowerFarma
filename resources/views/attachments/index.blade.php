@extends('layouts.app', ['title' => 'Lampiran '.$code])

@section('body')
    <a href="{{ route("{$route}.edit", $owner) }}" class="btn btn-sm btn-outline-secondary mb-3">Kembali ke data</a>

    @if ($locked)
        <div class="alert alert-info">Faktur sudah dibayar: lampiran hanya bisa ditambah, tidak bisa dihapus atau diganti namanya.</div>
    @endif

    <div class="card mb-4">
        <div class="card-body table-responsive p-0">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nama file</th>
                        <th>Keterangan</th>
                        <th>Terakhir diubah</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($attachments as $attachment)
                        @php($url = route("{$route}.attachments.show", [$owner, $attachment->rid]))
                        <tr>
                            <td class="text-break">{{ $attachment->namafile }}</td>
                            <td class="text-break">{{ $attachment->keterangan }}</td>
                            <td>{{ $attachment->userid }} {{ ($attachment->updated_at ? \Illuminate\Support\Carbon::parse($attachment->updated_at) : $attachment->created_at)?->format('d-m-Y H:i') }}</td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-view="{{ $url }}" data-download="{{ $url }}?download=1" data-name="{{ $attachment->namafile }}">Lihat</button>
                                <a href="{{ $url }}?download=1" class="btn btn-sm btn-outline-secondary">Buka dengan aplikasi</a>
                                @if (! $locked)
                                @can($form, 'memperbaharui')
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-rename="{{ $url }}" data-name="{{ pathinfo($attachment->namafile, PATHINFO_FILENAME) }}" data-extension=".{{ $attachment->extension() }}">Ganti nama</button>
                                @endcan
                                @can($form, 'menghapus')
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-delete="{{ $url }}" data-name="{{ $attachment->namafile }}">Hapus</button>
                                @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center">Belum ada lampiran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @can($form, 'memperbaharui')
        <form id="upload-form" class="card mb-4" action="{{ route("{$route}.attachments.upload", $owner) }}" method="post">
            @csrf
            <div class="card-body">
                <label for="files" class="form-label">Tambah lampiran</label>
                <input type="file" id="files" class="form-control" multiple accept=".{{ implode(',.', \App\Models\Attachment::EXTENSIONS) }}">
                <div class="form-text mb-3">Word, Excel, PowerPoint, PDF, gambar, GIF, dan video. Maksimal {{ \Illuminate\Support\Number::fileSize($maxBytes) }} per file.</div>
                <div id="upload-rows"></div>
                <button type="submit" class="btn btn-primary" disabled>Unggah</button>
            </div>
        </form>

        <template id="upload-row">
            <div class="row g-2 mb-3 align-items-start" data-row>
                <div class="col-md-4">
                    <div class="input-group">
                        <input class="form-control" data-field="name" maxlength="100" aria-label="Nama file" required>
                        <span class="input-group-text" data-extension></span>
                    </div>
                </div>
                <div class="col-md-5"><input class="form-control" data-field="keterangan" maxlength="255" placeholder="Keterangan" aria-label="Keterangan"></div>
                <div class="col-md-3 text-nowrap">
                    <button type="button" class="btn btn-outline-primary" data-preview>Lihat</button>
                    <button type="button" class="btn btn-outline-danger" data-cancel>Batal</button>
                </div>
                <div class="col-12 text-danger" data-error role="alert"></div>
            </div>
        </template>
    @endcan

    @can($form, 'memperbaharui')
        <div class="modal fade" id="renamer" tabindex="-1" aria-labelledby="renamer-title" aria-hidden="true">
            <div class="modal-dialog">
                <form class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="renamer-title">Ganti nama file</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="input-group">
                            <input class="form-control" name="name" maxlength="100" aria-label="Nama file" required>
                            <span class="input-group-text" data-extension></span>
                        </div>
                        <div class="text-danger mt-2" data-error role="alert"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan

    <div class="modal fade" id="viewer" tabindex="-1" aria-labelledby="viewer-title" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-break" id="viewer-title"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body text-center"></div>
                <div class="modal-footer"><a class="btn btn-primary" data-open>Buka dengan aplikasi</a></div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        (() => {
            const types = @js(\App\Models\Attachment::PREVIEWS);
            const viewer = document.getElementById('viewer');
            const body = viewer.querySelector('.modal-body');
            const open = viewer.querySelector('[data-open]');
            const extensionOf = (name) => name.includes('.') ? name.split('.').pop().toLowerCase() : '';

            // src: url lampiran tersimpan, atau blob: untuk file yang belum diunggah.
            const show = (name, src, download) => {
                const type = types[extensionOf(name)] ?? '';
                const tag = type.startsWith('image/') ? 'img' : type.startsWith('video/') ? 'video' : type ? 'iframe' : 'p';
                const element = document.createElement(tag);
                if (tag === 'p') {
                    element.textContent = 'Format ini tidak bisa ditampilkan di browser. Buka dengan aplikasi di perangkat.';
                } else {
                    element.src = src;
                    element.className = tag === 'iframe' ? 'w-100 border-0' : 'mw-100';
                    element.style[tag === 'iframe' ? 'height' : 'maxHeight'] = '70vh';
                    element.controls = true;
                    element.alt = element.title = name;
                }
                body.replaceChildren(element);
                viewer.querySelector('.modal-title').textContent = name;
                open.href = download;
                open.download = name;
                window.bootstrap.Modal.getOrCreateInstance(viewer).show();
            };
            const on = (attribute, handler) => document.addEventListener('click', (event) => {
                const button = event.target.closest(`[data-${attribute}]`);
                if (button) {
                    handler(button);
                }
            });

            viewer.addEventListener('hidden.bs.modal', () => body.replaceChildren());
            on('view', (button) => show(button.dataset.name, button.dataset.view, button.dataset.download));

            // Mengembalikan pesan error, atau null kalau berhasil.
            const send = async (url, method, data = null) => {
                try {
                    const response = await fetch(url, { method, body: data && JSON.stringify(data), headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) } });
                    if (response.ok) {
                        return null;
                    }
                    const result = await response.json().catch(() => ({}));
                    return response.status === 422 ? Object.values(result.errors).flat().join(' ') : `Gagal (${response.status}). Muat ulang halaman lalu coba lagi.`;
                } catch {
                    return 'Gagal. Periksa koneksi.';
                }
            };

            on('delete', async (button) => {
                if (! confirm(`Hapus lampiran "${button.dataset.name}"? File tidak bisa dikembalikan.`)) {
                    return;
                }
                button.disabled = true;
                const error = await send(button.dataset.delete, 'DELETE');
                if (error) {
                    button.disabled = false;
                    alert(error);
                } else {
                    location.reload();
                }
            });

            const renamer = document.getElementById('renamer');
            if (renamer) {
                const renameForm = renamer.querySelector('form');
                const renameError = renamer.querySelector('[data-error]');
                let target = '';

                on('rename', (button) => {
                    target = button.dataset.rename;
                    renameForm.elements.name.value = button.dataset.name;
                    renamer.querySelector('[data-extension]').textContent = button.dataset.extension;
                    renameError.textContent = '';
                    window.bootstrap.Modal.getOrCreateInstance(renamer).show();
                });
                renameForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const error = await send(target, 'PUT', { name: renameForm.elements.name.value });
                    if (error) {
                        renameError.textContent = error;
                    } else {
                        location.reload();
                    }
                });
            }

            const form = document.getElementById('upload-form');
            if (! form) {
                return;
            }

            const input = document.getElementById('files');
            const rows = document.getElementById('upload-rows');
            const submit = form.querySelector('[type=submit]');
            const maxBytes = {{ $maxBytes }};
            const refresh = () => submit.disabled = rows.children.length === 0;

            input.addEventListener('change', () => {
                for (const file of input.files) {
                    const row = document.getElementById('upload-row').content.firstElementChild.cloneNode(true);
                    const extension = extensionOf(file.name);
                    const url = URL.createObjectURL(file);
                    const name = row.querySelector('[data-field=name]');
                    name.value = file.name.slice(0, file.name.length - (extension ? extension.length + 1 : 0)).slice(0, 100);
                    row.querySelector('[data-extension]').textContent = `.${extension}`;
                    row.querySelector('[data-error]').textContent = file.size > maxBytes ? 'File melebihi batas ukuran.' : '';
                    row.file = file;
                    row.querySelector('[data-preview]').addEventListener('click', () => show(`${name.value}.${extension}`, url, url));
                    row.querySelector('[data-cancel]').addEventListener('click', () => {
                        URL.revokeObjectURL(url);
                        row.remove();
                        refresh();
                    });
                    rows.append(row);
                }
                input.value = '';
                refresh();
            });

            // Satu file per request: kegagalan satu file tidak membuang pilihan yang lain.
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                submit.disabled = true;

                let uploaded = 0;

                for (const row of [...rows.children]) {
                    const error = row.querySelector('[data-error]');
                    if (row.file.size > maxBytes) {
                        continue;
                    }
                    const data = new FormData(form);
                    data.append('file', row.file);
                    row.querySelectorAll('[data-field]').forEach((field) => data.append(field.dataset.field, field.value));
                    error.textContent = 'Mengunggah...';
                    try {
                        const response = await fetch(form.action, { method: 'post', body: data, headers: { Accept: 'application/json' } });
                        if (response.ok) {
                            row.remove();
                            uploaded++;
                            continue;
                        }
                        const result = await response.json().catch(() => ({}));
                        error.textContent = response.status === 422 ? Object.values(result.errors).flat().join(' ') : `Gagal mengunggah (${response.status}). Muat ulang halaman lalu coba lagi.`;
                    } catch {
                        error.textContent = 'Gagal mengunggah. Periksa koneksi.';
                    }
                }

                if (rows.children.length === 0) {
                    location.reload();
                } else if (uploaded > 0) {
                    // Ada yang gagal: tampilkan yang berhasil tanpa membuang baris yang masih perlu diperbaiki.
                    const page = await (await fetch(location.href)).text();
                    document.querySelector('tbody').replaceWith(new DOMParser().parseFromString(page, 'text/html').querySelector('tbody'));
                }
                refresh();
            });
        })();
    </script>
@endpush
