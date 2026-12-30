<?php

namespace App\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Masa aktif lewat kolom startdate dan enddate (inklusif). enddate kosong berarti aktif tanpa batas.
 */
trait HasActivePeriod
{
    /** Tanggal hari ini menurut WIB; zona waktu aplikasi tetap UTC. */
    public static function today(): string
    {
        return now('Asia/Jakarta')->toDateString();
    }

    public function isWithinPeriod(): bool
    {
        $today = static::today();

        return ($this->startdate === null || $this->startdate->toDateString() <= $today)
            && ($this->enddate === null || $this->enddate->toDateString() >= $today);
    }

    /**
     * startdate minimal hari ini, kecuali nilainya tidak diubah dari yang sudah tersimpan.
     *
     * @return array<string, list<string>>
     */
    public static function periodRules(?self $current, mixed $startdate): array
    {
        $unchanged = $current !== null && $current->startdate?->toDateString() === $startdate;

        return [
            'startdate' => ['bail', 'required', 'date_format:Y-m-d', ...($unchanged ? [] : ['after_or_equal:'.static::today()])],
            'enddate' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:startdate'],
        ];
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function withinPeriod(Builder $query): void
    {
        $today = static::today();

        $query
            ->where(fn (Builder $query) => $query->whereNull('startdate')->orWhereDate('startdate', '<=', $today))
            ->where(fn (Builder $query) => $query->whereNull('enddate')->orWhereDate('enddate', '>=', $today));
    }
}
