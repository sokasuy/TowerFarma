<?php

namespace App\Actions\Locking;

use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Satu transaksi hanya boleh diubah satu user pada satu waktu. Kunci di cache, diperpanjang oleh
 * halaman edit yang terbuka, dan lepas saat halaman ditutup atau disimpan.
 */
class EditLock
{
    /** Detik. Halaman memperpanjang tiap 30 detik; tab di belakang bisa diperlambat browser. */
    private const TTL = 180;

    /**
     * Token halaman "versi-acak": versi naik tiap simpan, jadi halaman lama dikenali. Isian yang ditolak
     * validasi tampil lagi dengan token lamanya, supaya isian basi tidak mendapat versi baru.
     */
    public function token(Model $record): string
    {
        $submitted = old('token_edit');

        if (is_string($submitted) && $submitted !== '') {
            return $submitted;
        }

        return $this->version($record).'-'.Str::random(20);
    }

    /** Pesan kenapa halaman ini tidak boleh mengubah data; null = boleh. */
    public function refusal(Model $record, User $user, mixed $token = null): ?string
    {
        $lock = Cache::get($this->key($record));

        if ($lock && $lock['user'] !== $user->getKey()) {
            return "Data ini sedang dibuka untuk diubah oleh {$lock['name']}, jadi hanya bisa dilihat. Muat ulang halaman ini sesudah selesai.";
        }

        if (is_string($token) && $token !== '' && (int) $token !== $this->version($record)) {
            return 'Data ini sudah diubah sesudah halaman dibuka. Muat ulang halaman.';
        }

        return null;
    }

    /** Ambil atau perpanjang kunci; mengembalikan pesan penolakan kalau tidak bisa. */
    public function acquire(Model $record, User $user, string $token): ?string
    {
        return $this->exclusive($record, function () use ($record, $user, $token): ?string {
            if ($reason = $this->refusal($record, $user, $token)) {
                return $reason;
            }

            Cache::put($this->key($record), ['user' => $user->getKey(), 'name' => $user->name, 'token' => $token], self::TTL);

            return null;
        });
    }

    /** Perubahan data: ditolak selagi user lain memegang kunci atau halamannya sudah lama. */
    public function guard(Model $record, User $user, mixed $token, Closure $work): void
    {
        $this->exclusive($record, function () use ($record, $user, $token, $work): void {
            if ($reason = $this->refusal($record, $user, $token)) {
                // Tanpa withInput(): isian basi tidak boleh tampil lagi dan disimpan dengan token baru.
                throw new HttpResponseException(back()->withErrors(['cancel' => $reason]));
            }

            $work();

            Cache::forever($this->key($record).':version', $this->version($record) + 1);
            Cache::forget($this->key($record));
        });
    }

    /** Permintaan dari halaman edit: perpanjang, atau lepas saat ditutup (hanya token miliknya). */
    public function ping(Request $request, Model $record): Response|array
    {
        $token = (string) $request->input('token');

        if (! $request->boolean('lepas')) {
            return ['pesan' => $this->acquire($record, $request->user(), $token)];
        }

        $this->exclusive($record, function () use ($record, $token): void {
            if ((Cache::get($this->key($record))['token'] ?? null) === $token) {
                Cache::forget($this->key($record));
            }
        });

        return response()->noContent();
    }

    private function version(Model $record): int
    {
        return (int) Cache::get($this->key($record).':version', 0);
    }

    private function key(Model $record): string
    {
        return "edit-lock:{$record->getTable()}:{$record->getKey()}";
    }

    private function exclusive(Model $record, Closure $work): mixed
    {
        return Cache::lock($this->key($record).':guard', 60)->block(15, $work);
    }
}
