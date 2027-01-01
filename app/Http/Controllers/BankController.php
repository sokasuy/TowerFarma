<?php

namespace App\Http\Controllers;

use App\Http\Requests\BankRequest;
use App\Http\Requests\BranchRequest;
use App\Models\Bank;
use App\Models\Coa;
use App\Models\General;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BankController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $banks = Bank::query()
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.Str::lower($search).'%';

                $query->where(fn ($query) => $query
                    ->whereRaw('lower(registryidbank) like ?', [$term])
                    ->orWhereRaw('lower(bankname) like ?', [$term])
                    ->orWhereRaw('lower(norekening) like ?', [$term])
                    ->orWhereRaw('lower(namapemilik) like ?', [$term]));
            })
            ->orderBy('bankname')
            ->orderBy('norekening')
            ->paginate(15)
            ->withQueryString();

        return view('banks.index', [
            'banks' => $banks,
            'search' => $search,
            'accountNames' => Coa::query()
                ->whereIn('noakun', $banks->pluck('bankaccount')->merge($banks->pluck('bankcharge'))->filter()->unique()->all())
                ->pluck('namaakun', 'noakun'),
        ]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(BankRequest $request): RedirectResponse
    {
        Bank::create($request->bankData());

        return to_route('banks.index')->with('success', 'Bank ditambahkan.');
    }

    public function edit(Bank $bank): View
    {
        return $this->form($bank);
    }

    public function update(BankRequest $request, Bank $bank): RedirectResponse
    {
        $bank->fill([...$request->bankData(), 'updated_at' => DB::raw('CURRENT_TIMESTAMP')])->save();

        return to_route('banks.index')->with('success', 'Bank diperbarui.');
    }

    private function form(?Bank $bank): View
    {
        $oldNumber = old('norekening');
        $used = (bool) $bank?->isUsed();
        $accounts = Coa::bankChoices($bank?->bankaccount);

        return view('banks.form', [
            'bank' => $bank,
            // Registry ID baru bisa diketik setelah hitungan otomatisnya ternyata sudah dipakai.
            'registryIdTaken' => ! $bank && is_string($oldNumber) && Bank::registryIdTaken(Bank::registryId(Bank::accountDigits($oldNumber))),
            'bankNames' => BranchRequest::choices(General::BANK, $bank?->bankname),
            'bankAccounts' => $used ? array_intersect_key($accounts, [$bank->bankaccount => true]) : $accounts,
            'accountUsed' => $used,
            'chargeAccounts' => Coa::bankChargeChoices($bank?->bankcharge),
        ]);
    }
}
