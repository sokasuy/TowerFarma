<?php

namespace App\Http\Controllers;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Hanya baca: jurnal (trjournaldetail) yang dibuat transaksi. */
class JournalController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'sumber' => ['nullable', 'string'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));

        // Dipaginasi per jurnal, bukan per baris, supaya tiap jurnal tampil utuh dan seimbang.
        $numbers = DB::table('trjournaldetail')
            ->select('journalno')
            ->when($filters['sumber'] ?? null, fn (Builder $query, string $source) => $query->where('trxsource', $source))
            ->when($filters['dari'] ?? null, fn (Builder $query, string $date) => $query->whereDate('journaldate', '>=', $date))
            ->when($filters['sampai'] ?? null, fn (Builder $query, string $date) => $query->whereDate('journaldate', '<=', $date))
            ->when($search !== '', function (Builder $query) use ($search) {
                $term = '%'.Str::lower($search).'%';

                $query->whereIn('journalno', DB::table('trjournaldetail')->select('journalno')->where(fn (Builder $query) => $query
                    ->whereRaw('lower(journalno) like ?', [$term])
                    ->orWhereRaw('lower(notransaksi) like ?', [$term])
                    ->orWhereRaw('lower(deskripsitransaksi) like ?', [$term])
                    ->orWhereRaw('lower(noakun) like ?', [$term])
                    ->orWhereIn('noakun', DB::table('mscoa')->select('noakun')->whereRaw('lower(namaakun) like ?', [$term]))));
            })
            ->groupBy('journalno')
            ->orderByRaw('max(journaldate) desc')
            ->orderByDesc('journalno')
            ->paginate(20)
            ->withQueryString();

        $rows = $this->rows()->whereIn('journalno', array_column($numbers->items(), 'journalno'))
            ->orderByDesc('journaldate')->orderByDesc('journalno')->orderBy('rid')->get();

        return view('journals.index', [
            'numbers' => $numbers,
            'journals' => $rows->groupBy('journalno'),
            'filters' => $filters,
            'sources' => $this->sources(),
            'accounts' => $this->accounts($rows),
        ]);
    }

    /** Semua jurnal satu nomor transaksi, dari yang pertama, plus saldo per akun. */
    public function show(Request $request): View
    {
        $number = $request->string('no')->toString();
        $rows = $this->rows()->where('notransaksi', $number)
            ->orderBy('journaldate')->orderBy('journalno')->orderBy('rid')->get();

        abort_if($rows->isEmpty(), 404, 'Belum ada jurnal untuk transaksi ini.');

        return view('journals.show', [
            'number' => $number,
            'journals' => $rows->groupBy('journalno'),
            'balances' => $rows->groupBy('noakun')->sortKeys()->map(fn (Collection $lines): array => [
                'debit' => $lines->sum(fn (object $line): float => (float) $line->debit),
                'kredit' => $lines->sum(fn (object $line): float => (float) $line->kredit),
            ]),
            'sources' => $this->sources(),
            'accounts' => $this->accounts($rows),
        ]);
    }

    private function rows(): Builder
    {
        return DB::table('trjournaldetail')
            ->select('rid', 'journalno', 'journaldate', 'notransaksi', 'noakun', 'deskripsitransaksi', 'debit', 'kredit', 'trxsource');
    }

    /**
     * @param  Collection<int, \stdClass>  $rows
     * @return Collection<string, string>
     */
    private function accounts(Collection $rows): Collection
    {
        return DB::table('mscoa')->whereIn('noakun', $rows->pluck('noakun')->filter()->unique()->all())->pluck('namaakun', 'noakun');
    }

    /**
     * Sumber yang punya jurnal, dengan nama form dari msformlist.
     *
     * @return Collection<string, string>
     */
    private function sources(): Collection
    {
        $names = DB::table('msformlist')->pluck('displayname', 'formname');

        return DB::table('trjournaldetail')->distinct()->orderBy('trxsource')->pluck('trxsource')
            ->mapWithKeys(fn (string $source): array => [$source => Str::title(Str::after($names[$source] ?? $source, 'FORM '))]);
    }
}
