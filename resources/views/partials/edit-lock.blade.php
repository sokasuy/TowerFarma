{{-- Menjaga kunci edit selama halaman terbuka. Butuh $lockUrl dan $lockToken. --}}
<div class="alert alert-danger d-none" role="alert" data-edit-lock="{{ $lockUrl }}" data-token="{{ $lockToken }}" data-csrf="{{ csrf_token() }}"></div>

@push('js')
    <script>
        (() => {
            const box = document.querySelector('[data-edit-lock]');
            const url = box.dataset.editLock;
            const base = url.replace(/\/kunci$/, '');
            let submitting = false;

            const body = () => {
                const data = new FormData();
                data.set('_token', box.dataset.csrf);
                data.set('token', box.dataset.token);

                return data;
            };

            setInterval(async () => {
                const response = await fetch(url, { method: 'POST', body: body(), headers: { Accept: 'application/json' } });
                if (! response.ok) {
                    return;
                }
                const { pesan } = await response.json();
                box.textContent = pesan ?? '';
                box.classList.toggle('d-none', ! pesan);
                for (const button of document.querySelectorAll(`form[action^="${base}"] [type="submit"]`)) {
                    button.disabled = Boolean(pesan);
                }
            }, 30000);

            // Saat menyimpan, server yang melepas kunci; kalau dilepas di sini bisa mendahului penyimpanannya.
            document.addEventListener('submit', (event) => {
                submitting = submitting || ! event.defaultPrevented;
            });
            window.addEventListener('pagehide', () => {
                if (! submitting) {
                    const data = body();
                    data.set('lepas', '1');
                    navigator.sendBeacon(url, data);
                }
            });
            window.addEventListener('pageshow', (event) => event.persisted && window.location.reload());
        })();
    </script>
@endpush
