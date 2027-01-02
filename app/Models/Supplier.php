<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabel mssupplier dipakai bersama aplikasi desktop. rid dan created_at diisi database.
 *
 * @property string $kodesupplier
 * @property string $namasupplier
 * @property string|null $alamatsupplier
 * @property string|null $contactperson
 * @property string|null $telepon
 * @property string|null $email
 * @property bool $discontinue
 * @property int|null $jatuhtempo hari, kode msgeneral
 */
#[Fillable([
    'kodesupplier', 'namasupplier', 'alamatsupplier', 'contactperson', 'telepon', 'email',
    'discontinue', 'jatuhtempo', 'updated_at', 'userid',
])]
class Supplier extends Model
{
    protected $table = 'mssupplier';

    protected $primaryKey = 'kodesupplier';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['discontinue' => 'boolean', 'jatuhtempo' => 'integer'];
    }
}
