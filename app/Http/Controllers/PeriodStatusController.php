<?php

namespace App\Http\Controllers;

use App\Actions\Hpp\MonthlyHpp;
use App\Actions\Payment\SavePayment;
use App\Actions\Period\OpenPeriod;
use App\Models\FormList;
use App\Models\PeriodStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PeriodStatusController extends Controller
{
    public function index(): View
    {
        return view('periods.index', [
            'periods' => PeriodStatus::query()->orderByDesc('perioddatestart')->orderBy('trxsource')->paginate(15),
            'forms' => FormList::query()->pluck('displayname', 'formname'),
        ]);
    }

    public function edit(PeriodStatus $period): View
    {
        return view('periods.form', [
            'period' => $period,
            'form' => FormList::query()->where('formname', $period->trxsource)->value('displayname') ?? $period->trxsource,
        ]);
    }

    /** Hanya status yang bisa diubah. CLOSED dibuka lagi hanya kalau bulan sesudahnya tidak punya transaksi. */
    public function update(Request $request, PeriodStatus $period, OpenPeriod $openPeriod, MonthlyHpp $monthlyHpp): RedirectResponse
    {
        $data = $request->validate(
            ['periodstatus' => ['required', 'string', Rule::in(PeriodStatus::STATUSES)]],
            attributes: ['periodstatus' => 'status'],
        );

        // Antrean yang sama dengan transaksi, supaya status tidak berubah di tengah penyimpanan.
        Cache::lock('save-transaction', 60)->block(15, function () use ($request, $period, $openPeriod, $monthlyHpp, $data): void {
            $period->refresh();

            if ($data['periodstatus'] === 'OPEN' && $period->periodstatus !== 'OPEN') {
                $blockers = $openPeriod->laterActivity($period->perioddateend->toDateString(), $period->trxsource);

                if ($blockers !== []) {
                    $list = implode(', ', $blockers);

                    throw ValidationException::withMessages(['periodstatus' => $period->trxsource === SavePayment::SOURCE
                        ? "Tidak bisa dibuka: ada pembayaran, pelunasan, atau cancel pembayaran sesudah periode ini ({$list})."
                        : "Tidak bisa dibuka: periode sesudahnya masih punya transaksi ({$list}). Batalkan dulu di bulan yang sama."]);
                }
            }

            DB::transaction(function () use ($request, $period, $monthlyHpp, $data): void {
                $userid = $request->user()->auditName();
                $period->fill([...$data, 'userid' => $userid, 'updated_at' => DB::raw('CURRENT_TIMESTAMP')])->save();
                // Periode yang ditutup membentuk HPP bulan berikutnya.
                $monthlyHpp->update([], $userid);
            });
        });

        return to_route('periods.index')->with('success', "Periode {$period->periodname} sekarang {$data['periodstatus']}.");
    }
}
