<?php

namespace App\Http\Requests;

use App\Models\Branch;
use App\Models\Coa;
use App\Models\General;
use App\Models\Item;
use App\Models\ItemUnit;
use App\Models\Manufacturer;
use App\Models\Purchasing;
use App\Models\PurchasingDetail;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Rules\UniqueIgnoringCase;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PurchasingRequest extends FormRequest
{
    /** Batas baris per faktur, supaya tidak terpotong diam-diam oleh max_input_vars PHP. */
    public const MAX_LINES = 100;

    /** nofaktur baris stok awal di msitemexpirydate; faktur tidak boleh memakainya supaya baris itu tidak tertimpa. */
    public const OPENING_STOCK = 'STOK AWAL';

    /**
     * Hanya isian bebas yang dijadikan huruf besar; pilihan mengikuti sumbernya.
     */
    protected function prepareForValidation(): void
    {
        // Kolom potongan tidak boleh kosong di database.
        $this->merge(['potongan' => $this->input('potongan') ?? '0']);

        foreach (['nofaktur', 'keterangan'] as $field) {
            if (is_string($value = $this->input($field))) {
                $this->merge([$field => Str::upper(Str::squish($value))]);
            }
        }

        // Kalau tidak diisi, ikut master supplier.
        if (blank($this->input('jatuhtempo')) && is_string($code = $this->input('kodesupplier'))) {
            $this->merge(['jatuhtempo' => Supplier::query()->find($code)?->jatuhtempo]);
        }

        if (is_array($lines = $this->input('lines'))) {
            $this->merge(['lines' => array_map(function (mixed $line): mixed {
                if (is_array($line) && is_string($line['keterangan'] ?? null)) {
                    $line['keterangan'] = Str::upper(Str::squish($line['keterangan']));
                }

                return $line;
            }, $lines)]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $purchasing = $this->purchasing();
        $stored = $this->storedLines();
        $branch = $this->string('kodecabang')->toString();

        return [
            // Detail dan hutang terhubung lewat nofaktur, jadi tidak bisa diubah. Kolom detail hanya 50 karakter.
            ...($purchasing ? [] : ['nofaktur' => ['bail', 'nullable', 'string', 'max:50', Rule::notIn([self::OPENING_STOCK]), 'not_regex:/^PAY\d{10}$/i', new UniqueIgnoringCase(Purchasing::class, 'nofaktur')]]),
            'tglfaktur' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.Branch::today()],
            'kodesupplier' => ['required', 'string', Rule::in(array_keys(self::suppliers($purchasing?->kodesupplier)))],
            'jatuhtempo' => ['bail', 'required', 'integer', 'between:0,32767', Rule::in(array_keys(General::dueTerms($purchasing?->jatuhtempo)))],
            'kodecabang' => ['required', 'string', 'max:25', Rule::in(array_keys(Branch::choices($purchasing?->kodecabang)))],
            'kodegudang' => ['required', 'string', 'max:25', Rule::exists(Warehouse::class, 'kodegudang')->where('kodecabang', $branch)],
            'noakun' => ['required', 'string', Rule::in(array_keys(Coa::liabilityChoices($purchasing?->noakun)))],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'potongan' => ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999999'],
            'lines' => ['required', 'array', 'max:'.self::MAX_LINES],
            'lines.*.rid' => ['nullable', 'integer', 'distinct', Rule::in($stored->modelKeys())],
            'lines.*.kodeitem' => ['required', 'string', Rule::in(self::items($stored->pluck('kodeitem')->all())->modelKeys())],
            'lines.*.qty' => ['bail', 'required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999'],
            'lines.*.satuan' => ['required', 'string', 'max:25'],
            'lines.*.harga' => ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999'],
            'lines.*.namapabrik' => ['nullable', 'string', Rule::in(self::manufacturers($stored->pluck('namapabrik')->filter()->all()))],
            'lines.*.noakundistribusi' => ['required', 'string', Rule::in(array_keys(Coa::distributionChoices($stored->pluck('noakundistribusi')->all())))],
            'lines.*.keterangan' => ['nullable', 'string', 'max:255'],
            'lines.*.tglexpired' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2099-12-31'],
        ];
    }

    /**
     * @return array<int, Closure>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $stored = $this->storedLines()->keyBy('rid');
            $items = Item::query()->whereIn('kodeitem', array_column((array) $this->input('lines'), 'kodeitem'))->get()->keyBy('kodeitem');
            $units = ItemUnit::query()->whereIn('kodeitem', array_column((array) $this->input('lines'), 'kodeitem'))->get()->groupBy('kodeitem');

            foreach ((array) $this->input('lines') as $key => $line) {
                $detail = $stored->get((int) ($line['rid'] ?? 0));
                // Satuan yang sudah tersimpan tetap sah walaupun dihapus dari master item.
                $keepsUnit = $detail?->kodeitem === $line['kodeitem'] && $detail->satuan === $line['satuan'];

                if (! $keepsUnit && ! $units->get($line['kodeitem'])?->contains('satuan', $line['satuan'])) {
                    $validator->errors()->add("lines.{$key}.satuan", 'Satuan ini bukan satuan item tersebut.');
                }

                // Baris lama memakai status stok yang tersalin saat dibuat.
                $stockable = $detail?->kodeitem === $line['kodeitem'] ? $detail->stockable : $items[$line['kodeitem']]->stockable;

                if ($stockable && blank($line['tglexpired'] ?? null)) {
                    $validator->errors()->add("lines.{$key}.tglexpired", 'Tgl expired wajib diisi untuk barang stok.');
                }
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nofaktur' => 'no faktur',
            'tglfaktur' => 'tanggal faktur',
            'kodesupplier' => 'supplier',
            'jatuhtempo' => 'jatuh tempo',
            'kodecabang' => 'cabang',
            'kodegudang' => 'gudang',
            'noakun' => 'akun hutang',
            'potongan' => 'potongan',
            'lines.*.kodeitem' => 'item',
            'lines.*.qty' => 'qty',
            'lines.*.satuan' => 'satuan',
            'lines.*.harga' => 'harga',
            'lines.*.namapabrik' => 'pabrik',
            'lines.*.noakundistribusi' => 'akun distribusi',
            'lines.*.keterangan' => 'keterangan',
            'lines.*.tglexpired' => 'tgl expired',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lines.required' => 'Isi minimal satu baris barang.',
            'nofaktur.not_in' => 'No faktur ini dipakai untuk data stok awal.',
            'nofaktur.not_regex' => 'No faktur tidak boleh berpola no pembayaran (PAY diikuti 10 angka).',
            'tglfaktur.before_or_equal' => 'Tanggal faktur tidak boleh melebihi hari ini.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function headerData(): array
    {
        return [
            ...$this->safe()->except('lines'),
            'tgljatuhtempo' => Purchasing::dueDate($this->validated('tglfaktur'), $this->validated('jatuhtempo')),
            'userid' => $this->user()->auditName(),
        ];
    }

    /**
     * Pilihan di bawah: yang discontinue disembunyikan, kecuali yang sudah tersimpan di faktur ini.
     *
     * @return array<string, string> kodesupplier => namasupplier
     */
    public static function suppliers(?string $current): array
    {
        return Supplier::query()
            ->where(fn ($query) => $query->where('discontinue', false)->orWhere('kodesupplier', $current))
            ->orderBy('namasupplier')
            ->pluck('namasupplier', 'kodesupplier')
            ->all();
    }

    /**
     * @param  array<mixed>  $current
     * @return Collection<int, Item>
     */
    public static function items(array $current): Collection
    {
        return Item::query()
            ->where(fn ($query) => $query->where('discontinue', false)->orWhereIn('kodeitem', $current))
            ->orderBy('namaitem')
            ->get();
    }

    /**
     * @param  array<mixed>  $current
     * @return list<string>
     */
    public static function manufacturers(array $current): array
    {
        $active = Manufacturer::query()->where('discontinue', false)->whereNotNull('namapabrik')->pluck('namapabrik')->all();
        $choices = array_values(array_unique([...$active, ...$current]));
        sort($choices);

        return $choices;
    }

    /**
     * @return Collection<int, PurchasingDetail>
     */
    private function storedLines(): Collection
    {
        return $this->purchasing()?->details()->get() ?? new Collection;
    }

    private function purchasing(): ?Purchasing
    {
        $purchasing = $this->route('purchasing');

        return $purchasing instanceof Purchasing ? $purchasing : null;
    }
}
