<?php

namespace App\Actions\Items;

use App\Models\Item;
use App\Models\UnitConversion;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveItem
{
    /**
     * Simpan item, satuan, dan konversinya. Baris anak yang tidak berubah dibiarkan apa adanya.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int|string, array<string, string>>  $units
     * @param  array<int|string, array<string, string>>  $conversions
     */
    public function handle(?Item $item, array $data, array $units, string $defaultKey, array $conversions): Item
    {
        // Antrean yang sama dengan transaksi: pembelian tidak bisa masuk di antara pemeriksaan dan penyimpanan.
        return Cache::lock('save-transaction', 60)->block(15, fn (): Item => DB::transaction(function () use ($item, $data, $units, $defaultKey, $conversions): Item {
            if ($item) {
                // Diperiksa lagi: transaksi bisa masuk sesudah validasi.
                $errors = $item->lockedChanges($units, $defaultKey, (bool) $data['stockable']);

                if ($errors !== []) {
                    throw ValidationException::withMessages($errors);
                }

                $item->fill([...$data, 'updated_at' => DB::raw('CURRENT_TIMESTAMP')])->save();
            } else {
                $item = Item::create($data);
            }

            $this->saveUnits($item, $units, $defaultKey, $data['userid']);
            $this->saveConversions($item, $conversions, $data['userid']);

            return $item;
        }));
    }

    /**
     * @param  array<int|string, array<string, string>>  $units
     */
    private function saveUnits(Item $item, array $units, string $defaultKey, string $userid): void
    {
        $existing = $item->units()->get()->keyBy('satuan');
        $kept = [];

        foreach ($units as $key => $row) {
            $unit = $existing->get($row['satuan']) ?? $item->units()->make(['satuan' => $row['satuan']]);
            $unit->utama = (string) $key === $defaultKey;

            if (! $unit->exists || $unit->isDirty()) {
                $unit->fill(['userid' => $userid, ...($unit->exists ? ['updated_at' => DB::raw('CURRENT_TIMESTAMP')] : [])])->save();
            }

            $kept[] = $unit->rid;
        }

        $item->units()->whereKeyNot($kept)->delete();
    }

    /**
     * Setiap pasangan ditulis dua arah: baris pertama sesuai ketikan, baris kedua 1 satuan tujuan = sekian satuan asal.
     *
     * @param  array<int|string, array<string, string>>  $conversions
     */
    private function saveConversions(Item $item, array $conversions, string $userid): void
    {
        $existing = $item->conversions()->get();
        $kept = [];

        foreach ($conversions as $row) {
            ['satuanasal' => $from, 'satuantujuan' => $to] = $row;
            $quantityFrom = $this->decimal((float) $row['qtyasal']);
            $quantityTo = $this->decimal((float) $row['qtytujuan']);

            $pair = $existing->filter(fn (UnitConversion $conversion): bool => [$conversion->satuanasal, $conversion->satuantujuan] === [$from, $to]
                || [$conversion->satuanasal, $conversion->satuantujuan] === [$to, $from])->values();

            $unchanged = $pair->count() === 2 && $pair->contains(fn (UnitConversion $conversion): bool => $conversion->satuanasal === $from
                && $conversion->qtyasal === $quantityFrom && $conversion->qtytujuan === $quantityTo);

            if ($unchanged) {
                array_push($kept, ...$pair->modelKeys());

                continue;
            }

            $values = [
                ['qtyasal' => $quantityFrom, 'satuanasal' => $from, 'qtytujuan' => $quantityTo, 'satuantujuan' => $to],
                ['qtyasal' => $this->decimal(1), 'satuanasal' => $to, 'qtytujuan' => $this->decimal((float) $quantityFrom / (float) $quantityTo), 'satuantujuan' => $from],
            ];

            foreach ($values as $index => $value) {
                $conversion = $pair->get($index) ?? $item->conversions()->make();
                $conversion->fill([...$value, 'userid' => $userid, ...($conversion->exists ? ['updated_at' => DB::raw('CURRENT_TIMESTAMP')] : [])])->save();
                $kept[] = $conversion->rid;
            }
        }

        $item->conversions()->whereKeyNot($kept)->delete();
    }

    private function decimal(float $value): string
    {
        return number_format($value, 4, '.', '');
    }
}
