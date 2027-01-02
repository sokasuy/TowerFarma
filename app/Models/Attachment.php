<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Tabel attachmentmaster (form master) dan attachmentdokumen (form transaksi) dipakai bersama aplikasi desktop.
 * rid dan created_at diisi database. File disimpan di disk "attachment": {tabel}/{form}/{folder pemilik}/{nama file}.
 *
 * @property int $rid
 * @property string|null $kode
 * @property string|null $nodokumen
 * @property string|null $jenisdokumen
 * @property string|null $keterangan
 * @property string $pathtofile
 * @property string $namafile
 * @property string $userid
 * @property CarbonInterface|null $created_at
 * @property string|null $updated_at
 */
#[Fillable(['kode', 'nodokumen', 'jenisdokumen', 'groupdata', 'keterangan', 'pathtofile', 'namafile', 'userid'])]
class Attachment extends Model
{
    /**
     * Pemilik lampiran, per parameter route: model, url, nama route, form, kolom kode (atau nama).
     * Elemen ke-6 (jenisdokumen) menandai pemilik yang lampirannya di attachmentdokumen.
     */
    public const OWNERS = [
        'bank' => [Bank::class, 'master-bank', 'banks', 'FormMasterBank', 'registryidbank'],
        'employee' => [Employee::class, 'employees', 'employees', 'FormMasterKaryawan', 'idk'],
        'item' => [Item::class, 'master-item', 'items', 'FormMasterItem', 'kodeitem'],
        'supplier' => [Supplier::class, 'master-supplier', 'suppliers', 'FormMasterSupplier', 'kodesupplier'],
        'manufacturer' => [Manufacturer::class, 'master-pabrik', 'manufacturers', 'FormMasterPabrik', 'namapabrik'],
        'purchasing' => [Purchasing::class, 'pembelian', 'purchasings', 'FormPembelian', 'nofaktur', 'PEMBELIAN'],
        'payment' => [Payment::class, 'pembayaran', 'payments', 'FormPembayaran', 'nopembayaran', 'PEMBAYARAN'],
    ];

    public const EXTENSIONS = [
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'rtf', 'txt', 'csv',
        'jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'tif', 'tiff', 'heic',
        'mp4', 'm4v', 'mov', 'avi', 'mkv', 'webm', 'wmv', '3gp', 'mpg', 'mpeg',
    ];

    /**
     * Yang bisa ditampilkan browser di pop-up: ekstensi => content type. Lainnya diunduh.
     */
    public const PREVIEWS = [
        'pdf' => 'application/pdf', 'txt' => 'text/plain; charset=utf-8',
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif',
        'bmp' => 'image/bmp', 'webp' => 'image/webp',
        'mp4' => 'video/mp4', 'm4v' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime',
    ];

    public const MAX_BYTES = 20 * 1024 * 1024;

    protected $table = 'attachmentmaster';

    protected $primaryKey = 'rid';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    /**
     * Batas per file: 20 MB, atau lebih kecil kalau php.ini server membatasinya.
     */
    public static function maxBytes(): int
    {
        return (int) min(self::MAX_BYTES, UploadedFile::getMaxFilesize());
    }

    /**
     * Lampiran milik satu baris data saja.
     *
     * @return Builder<self>
     */
    public static function ownedBy(Model $owner): Builder
    {
        [$form, $column, $type] = self::definition($owner);

        return (new self)->setTable(self::tableOf($type))->newQuery()
            ->where('groupdata', $form)
            ->where($type === null ? 'kode' : 'nodokumen', (string) $owner->getAttribute($column));
    }

    /**
     * Baris lampiran baru di tabel milik pemiliknya.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function createFor(Model $owner, array $attributes): self
    {
        [$form, $column, $type] = self::definition($owner);
        $code = (string) $owner->getAttribute($column);

        $attachment = (new self)->setTable(self::tableOf($type))->fill([
            ...$attributes,
            ...($type === null ? ['kode' => $code] : ['nodokumen' => $code, 'jenisdokumen' => $type]),
            'groupdata' => $form,
        ]);
        $attachment->save();

        return $attachment;
    }

    public static function directoryFor(Model $owner): string
    {
        [$form, $column, $type] = self::definition($owner);

        return self::tableOf($type)."/{$form}/".self::folderName((string) $owner->getAttribute($column));
    }

    /**
     * Nilai pathtofile: dimulai dari root project. Folder di luar project tetap path lengkap.
     */
    public static function storedPath(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        $root = str_replace('\\', '/', base_path()).'/';

        // Huruf besar kecil diabaikan karena path Windows di .env bisa berbeda penulisannya.
        return Str::startsWith(Str::lower($path), Str::lower($root)) ? substr($path, strlen($root)) : $path;
    }

    /**
     * Path di dalam disk. Bagian sebelum "{tabel}/" diabaikan, sehingga folder induk bisa dipindah
     * lewat .env dan file di luar folder lampiran tidak pernah disajikan.
     */
    public function diskPath(): ?string
    {
        $path = str_replace('\\', '/', $this->pathtofile);
        $position = strrpos($path, '/'.$this->getTable().'/');

        return $position === false || str_contains($path, '/../') ? null : substr($path, $position + 1);
    }

    public function extension(): string
    {
        return Str::lower(pathinfo($this->namafile, PATHINFO_EXTENSION));
    }

    /**
     * Pemilik yang kuncinya berupa nama (pabrik) diganti namanya: pindahkan baris dan foldernya.
     */
    public static function moveOwner(Model $owner, string $oldCode): void
    {
        [$form, $column] = self::definition($owner);
        $code = (string) $owner->getAttribute($column);

        if ($oldCode === '' || $code === $oldCode) {
            return;
        }

        $disk = Storage::disk('attachment');
        $from = "attachmentmaster/{$form}/".self::folderName($oldCode);
        $to = self::directoryFor($owner);

        foreach (self::query()->where('groupdata', $form)->where('kode', $oldCode)->get() as $attachment) {
            $attachment->forceFill([
                'kode' => $code,
                'pathtofile' => str_replace("/{$from}/", "/{$to}/", str_replace('\\', '/', $attachment->pathtofile)),
            ])->save();
        }

        // Terakhir, supaya kegagalan memindahkan folder membatalkan transaksi.
        if ($from !== $to && $disk->exists($from) && ! $disk->move($from, $to)) {
            throw new RuntimeException("Folder lampiran tidak bisa dipindahkan: {$from}");
        }
    }

    /**
     * Kode yang tidak aman untuk nama folder Windows dibersihkan dan diberi hash supaya tetap unik.
     */
    private static function folderName(string $code): string
    {
        $safe = trim(mb_substr((string) preg_replace('/[<>:"\/\\\\|?*\x00-\x1F]/', '_', $code), 0, 60), ' .');

        return $safe === $code && ! preg_match('/^(CON|PRN|AUX|NUL|COM\d|LPT\d)(\.|$)/i', $code)
            ? $safe
            : $safe.'~'.substr(md5(Str::lower($code)), 0, 8);
    }

    private static function tableOf(?string $documentType): string
    {
        return $documentType === null ? 'attachmentmaster' : 'attachmentdokumen';
    }

    /**
     * @return array{string, string, string|null} nama form, kolom kode, jenisdokumen
     */
    private static function definition(Model $owner): array
    {
        foreach (self::OWNERS as $definition) {
            if ($owner instanceof $definition[0]) {
                return [$definition[3], $definition[4], $definition[5] ?? null];
            }
        }

        throw new RuntimeException($owner::class.' tidak punya lampiran.');
    }
}
