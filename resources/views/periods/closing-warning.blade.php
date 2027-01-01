{{-- Taruh di dalam form, dan beri data-period-date pada isian tanggal transaksinya. Butuh $openStarts (OpenPeriod::openStarts). --}}
<div class="alert alert-warning d-none" role="alert" data-closing-warning='@json((object) $openStarts)'></div>

@once
    @push('js')
        <script>
            (() => {
                const update = () => {
                    for (const alert of document.querySelectorAll('[data-closing-warning]')) {
                        const dates = [...alert.closest('form').querySelectorAll('[data-period-date]')]
                            .filter((input) => ! input.matches(':disabled') && input.value);
                        const month = dates.map((input) => input.value.slice(0, 7)).sort().pop();
                        const closing = Object.entries(JSON.parse(alert.dataset.closingWarning))
                            .filter(([start]) => month && start.slice(0, 7) < month)
                            .map(([, name]) => name);
                        alert.textContent = `Peringatan: menyimpan dengan tanggal ini akan menutup (CLOSED) periode ${closing.join(', ')}.`;
                        alert.classList.toggle('d-none', closing.length === 0);
                    }
                };
                document.addEventListener('input', update);
                document.addEventListener('change', update);
                update();
            })();
        </script>
    @endpush
@endonce
